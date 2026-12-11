<?php

namespace Tests\Feature\Hardening;

use App\Enums\OrderStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Exceptions\FulfilmentException;
use App\Http\Middleware\SecurityHeaders;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\Payments\Gateways\SandboxGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Payment\Concerns\PaymentHelpers;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use PaymentHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBuyer();
    }

    private function asProduction(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
    }

    private function mailBodies(): string
    {
        $out = '';
        foreach ($this->app['mail.manager']->mailer()->getSymfonyTransport()->messages() as $m) {
            $out .= $m->getOriginalMessage()->toString();
        }

        return str_replace(["=\r\n", "=\n", '=3D'], ['', '', '='], $out);
    }

    // 1 sandbox
    public function test_sandbox_unavailable_in_production_or_without_flag(): void
    {
        $this->assertTrue(SandboxGateway::permitted());
        config(['payment.sandbox.enabled' => false]);
        $this->assertFalse(SandboxGateway::permitted());
        config(['payment.sandbox.enabled' => true]);
        $this->asProduction();
        $this->assertFalse(SandboxGateway::permitted());
        $this->assertFalse((new SandboxGateway)->isAvailable());
    }

    public function test_sandbox_controller_404s_when_not_permitted(): void
    {
        $order = $this->order();
        $payment = $this->payment($order, PaymentGateway::Sandbox, ['status' => PaymentStatus::Pending]);
        $this->actingAs($this->buyer);
        $this->get(route('payment.sandbox.show', $payment))->assertOk();
        config(['payment.sandbox.enabled' => false]);
        $this->get(route('payment.sandbox.show', $payment))->assertNotFound();
        $this->post(route('payment.sandbox.complete', $payment), ['outcome' => 'success'])->assertNotFound();
    }

    // 2 host poisoning
    public function test_forged_host_never_appears_in_reset_or_verification_mail(): void
    {
        config(['app.url' => 'https://winup.example']);
        $user = User::factory()->create();

        $this->post('http://evil.test/forgot-password', ['email' => $user->email]);
        $this->post('http://evil.test/register', [
            'name' => 'Rafi', 'email' => 'new@example.com', 'phone' => '01712345678',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ]);

        $body = $this->mailBodies();
        $this->assertStringContainsString('https://winup.example/reset-password/', $body);
        $this->assertStringContainsString('https://winup.example/email/verify/', $body);
        $this->assertStringNotContainsString('evil.test', $body);
    }

    public function test_only_app_url_host_is_trusted(): void
    {
        config(['app.url' => 'https://winup.example']);
        TrustHosts::at(fn () => ['^winup\.example$'], false);
        $this->assertSame(['^winup\.example$'], array_values(app(TrustHosts::class)->hosts()));
        TrustHosts::flushState();
    }

    public function test_hsts_only_for_secure_production_requests(): void
    {
        $mw = new SecurityHeaders;
        $next = fn () => response('ok');
        $secure = \Illuminate\Http\Request::create('https://winup.example/');

        $this->assertFalse($mw->handle($secure, $next)->headers->has('Strict-Transport-Security'));
        $this->asProduction();
        $this->assertTrue($mw->handle($secure, $next)->headers->has('Strict-Transport-Security'));
        $this->assertFalse($mw->handle(\Illuminate\Http\Request::create('http://winup.example/'), $next)->headers->has('Strict-Transport-Security'));
    }

    // 3 coupon race
    public function test_limit_one_coupon_redeems_once_second_payment_goes_to_review(): void
    {
        $coupon = Coupon::factory()->create(['usage_limit' => 1]);
        $other = User::factory()->create();
        $o1 = $this->order(['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);
        $o2 = $this->order(['user_id' => $other->id, 'coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);
        $p1 = $this->payment($o1, PaymentGateway::Sandbox);
        $p2 = $this->payment($o2, PaymentGateway::Sandbox);

        $svc = app(EnrollmentService::class);
        $svc->fulfilOrder($o1, $p1);
        try {
            $svc->fulfilOrder($o2, $p2);
            $this->fail('expected FulfilmentException');
        } catch (FulfilmentException) {
        }

        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(OrderStatus::Paid, $o1->fresh()->status);
        $this->assertSame(OrderStatus::Review, $o2->fresh()->status);
        $this->assertSame(PaymentStatus::Review, $p2->fresh()->status);
        $this->assertStringContainsString('limit', $p2->fresh()->failure_reason);

        // An admin decision overrides the limit.
        $svc->fulfilOrder($o2->fresh(), $p2->fresh(), User::factory()->create());
        $this->assertSame(OrderStatus::Paid, $o2->fresh()->status);
        $this->assertSame(2, $coupon->fresh()->used_count);
    }

    public function test_per_user_limit_is_rechecked_at_settlement(): void
    {
        $coupon = Coupon::factory()->create(['per_user_limit' => 1]);
        $o1 = $this->order(['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);
        $o2 = $this->order(['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code]);
        $svc = app(EnrollmentService::class);
        $svc->fulfilOrder($o1, $this->payment($o1, PaymentGateway::Sandbox));
        $this->expectException(FulfilmentException::class);
        try {
            $svc->fulfilOrder($o2, $this->payment($o2, PaymentGateway::Sandbox));
        } finally {
            $this->assertSame(1, $coupon->fresh()->used_count);
            $this->assertSame(OrderStatus::Review, $o2->fresh()->status);
        }
    }

    // 6 admin approve
    public function test_admin_cannot_approve_online_payments_except_in_review(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->order();
        $failed = $this->payment($order, PaymentGateway::Bkash, ['status' => PaymentStatus::Failed]);
        $this->actingAs($admin)->post(route('admin.payments.approve', $failed))->assertSessionHas('error');
        $this->assertSame(PaymentStatus::Failed, $failed->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $review = $this->payment($order, PaymentGateway::Bkash, ['status' => PaymentStatus::Review]);
        $this->actingAs($admin)->post(route('admin.payments.approve', $review));
        $this->assertSame(PaymentStatus::Success, $review->fresh()->status);
    }

    // 6/7 manual
    public function test_sender_number_validation_and_normalisation(): void
    {
        $this->manualNumbers();
        $this->actingAs($this->buyer);
        $order = $this->order();
        foreach (['12345', '01212345678', '0171234567'] as $bad) {
            $this->post(route('orders.manual.store', [$order, 'bkash']), ['sender_number' => $bad, 'trx_id' => 'AAAAAAAA11'])
                ->assertSessionHasErrors('trx_id');
        }
        $this->assertSame(0, Payment::count());

        $this->post(route('orders.manual.store', [$order, 'bkash']), ['sender_number' => '+880 1712-345678', 'trx_id' => 'aaaaaaaa11'])
            ->assertSessionHasNoErrors();
        $this->assertSame('01712345678', Payment::first()->sender_number);
        $this->assertTrue(Cache::lock('manual-trx:AAAAAAAA11', 5)->get(), 'lock must be released after submit');
    }

    public function test_stale_pending_order_cannot_be_paid(): void
    {
        $order = $this->order(['created_at' => now()->subDays(8)]);
        $this->actingAs($this->buyer)->post(route('orders.pay', $order), ['gateway' => 'sandbox'])
            ->assertRedirect(route('orders.show', $order))->assertSessionHas('error');
        $this->assertSame(0, Payment::count());
        $this->actingAs($this->buyer)->get(route('orders.show', $order))->assertSee('expired');

        $fresh = $this->order(['created_at' => now()->subDays(2)]);
        $this->post(route('orders.pay', $fresh), ['gateway' => 'sandbox'])->assertRedirect()->assertSessionMissing('error');
        $this->assertSame(1, Payment::count());
    }

    // 6 sessions
    public function test_password_change_ends_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['password' => 'oldpass123']);
        $rows = fn ($id) => ['id' => $id, 'user_id' => $user->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()];
        DB::table('sessions')->insert([$rows('other-1'), $rows('other-2')]);

        $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'oldpass123', 'password' => 'newpass456', 'password_confirmation' => 'newpass456',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->whereIn('id', ['other-1', 'other-2'])->count());
    }

    // 8 seeders
    public function test_production_seeding_adds_no_demo_data(): void
    {
        $this->asProduction();
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->run();
        $this->assertSame(0, Coupon::where('code', 'WINUP10')->count());
        $this->assertSame(0, User::where('email', 'admin@winupacademy.test')->count());
        $this->assertSame(0, \App\Models\Course::where('slug', 'cbta-level-4')->count());
    }
}
