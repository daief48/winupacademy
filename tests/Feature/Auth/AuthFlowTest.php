<?php

namespace Tests\Feature\Auth;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\GuestToken;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function registerPayload(array $over = []): array
    {
        return array_merge([
            'name' => 'Rafi Ahmed', 'email' => 'Rafi@Example.com', 'phone' => '+880 1712-345678',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ], $over);
    }

    public function test_pages_render_for_guests(): void
    {
        foreach (['login', 'register', 'password.request'] as $name) {
            $this->get(route($name))->assertOk();
        }
        $this->get(route('password.reset', 'tok'))->assertOk();
    }

    public function test_register_creates_student_logs_in_and_sends_verification(): void
    {
        Notification::fake();

        $this->post(route('register.store'), $this->registerPayload())->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'rafi@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('01712345678', $user->phone);
        $this->assertSame('student', $user->role->value);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_register_cannot_mass_assign_role(): void
    {
        $this->post(route('register.store'), $this->registerPayload(['role' => 'admin', 'is_active' => 0]));
        $user = User::where('email', 'rafi@example.com')->firstOrFail();
        $this->assertSame('student', $user->role->value);
        $this->assertTrue($user->is_active);
    }

    public function test_register_validation(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register.store'), $this->registerPayload(['email' => 'taken@example.com']))->assertSessionHasErrors('email');
        $this->post(route('register.store'), $this->registerPayload(['phone' => '12345']))->assertSessionHasErrors('phone');
        $this->post(route('register.store'), $this->registerPayload(['password' => 'short1', 'password_confirmation' => 'short1']))->assertSessionHasErrors('password');
        $this->post(route('register.store'), $this->registerPayload(['password' => 'onlyletters', 'password_confirmation' => 'onlyletters']))->assertSessionHasErrors('password');
        $this->post(route('register.store'), $this->registerPayload(['password_confirmation' => 'different1']))->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_phone_is_optional(): void
    {
        $this->post(route('register.store'), $this->registerPayload(['phone' => '']))->assertSessionHasNoErrors();
        $this->assertNull(User::where('email', 'rafi@example.com')->first()->phone);
    }

    public function test_login_logout_and_remember(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
            ->assertRedirect(route('dashboard'))
            ->assertCookie(\Auth::getRecallerName());
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_admin_lands_on_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_session_id_is_regenerated(): void
    {
        $user = User::factory()->create();
        $this->get(route('login'));
        $before = session()->getId();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_login_errors_are_generic(): void
    {
        $user = User::factory()->create();
        $disabled = User::factory()->inactive()->create();

        $wrongPassword = $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'nope']);
        $unknown = $this->from(route('login'))->post(route('login.store'), ['email' => 'ghost@example.com', 'password' => 'nope']);
        $inactive = $this->from(route('login'))->post(route('login.store'), ['email' => $disabled->email, 'password' => 'password']);

        foreach ([$wrongPassword, $unknown, $inactive] as $response) {
            $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }
        $this->assertGuest();
    }

    public function test_login_is_throttled(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'bad'])->assertSessionHasErrors('email');
        }
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_register_is_throttled(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('register.store'), ['name' => ''])->assertSessionHasErrors();
        }
        $this->post(route('register.store'), $this->registerPayload())->assertStatus(429);
    }

    public function test_intended_redirect_after_login(): void
    {
        $user = User::factory()->create();
        $this->get('/profile')->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(url('/profile'));
    }

    public function test_redirect_param_blocks_open_redirects(): void
    {
        foreach (['https://evil.example/x', '//evil.example', '/\\evil.example', 'javascript:alert(1)', 'http://evil.example'] as $bad) {
            $user = User::factory()->create();
            $this->flushSession();
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'redirect' => $bad])
                ->assertRedirect(route('dashboard'));
            $this->post(route('logout'));
        }

        $this->flushSession();
        $user = User::factory()->create();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'redirect' => '/courses'])
            ->assertRedirect(url('/courses'));
    }

    public function test_login_and_registration_claim_guest_attempts(): void
    {
        $token = str_repeat('a', 40);
        $quiz = Quiz::factory()->free()->create();
        $mine = QuizAttempt::factory()->guest($token)->submitted()->create(['quiz_id' => $quiz->id]);

        $user = User::factory()->create();
        $this->withCookie(GuestToken::COOKIE, $token)
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->assertSame($user->id, $mine->fresh()->user_id);
        $this->assertSame($token, $mine->fresh()->guest_token);

        $this->post(route('logout'));
        $second = QuizAttempt::factory()->guest($token)->submitted()->create(['quiz_id' => $quiz->id]);
        $this->withCookie(GuestToken::COOKIE, $token)
            ->post(route('register.store'), $this->registerPayload());
        $this->assertSame(User::where('email', 'rafi@example.com')->value('id'), $second->fresh()->user_id);
    }

    public function test_forgot_password_is_generic_and_sends_mail_only_for_real_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post(route('password.email'), ['email' => $user->email]);
        $unknown = $this->post(route('password.email'), ['email' => 'ghost@example.com']);

        $this->assertSame(session('status'), 'If an account exists for that email address, we have sent a password reset link.');
        $known->assertSessionHas('status');
        $unknown->assertSessionHas('status', session('status'));
        $known->assertSessionHasNoErrors();
        $unknown->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_forgot_password_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.email'), ['email' => 'x@example.com'])->assertSessionHasNoErrors();
        }
        $this->post(route('password.email'), ['email' => 'x@example.com'])->assertStatus(429);
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token, 'email' => $user->email, 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
        // token is single use
        $this->post(route('password.store'), [
            'token' => $token, 'email' => $user->email, 'password' => 'another123', 'password_confirmation' => 'another123',
        ])->assertSessionHasErrors('email');
    }

    public function test_reset_with_bad_token_or_weak_password_fails(): void
    {
        $user = User::factory()->create();
        $this->post(route('password.store'), ['token' => 'bad', 'email' => $user->email, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrors('email');
        $this->post(route('password.store'), ['token' => Password::createToken($user), 'email' => $user->email, 'password' => 'weak', 'password_confirmation' => 'weak'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_guests_only_pages_redirect_logged_in_users(): void
    {
        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_verification_flow(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);

        $this->get(route('verification.notice'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));

        $this->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentTo($user, VerifyEmail::class);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_verification_link_rejects_wrong_hash_unsigned_and_other_users(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $this->actingAs($user);

        $bad = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => 'wrong']);
        $this->get($bad)->assertForbidden();
        $this->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))->assertForbidden();
        $theirs = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $other->id, 'hash' => sha1($other->email)]);
        $this->get($theirs)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($other->fresh()->email_verified_at);
    }

    public function test_verification_resend_is_throttled(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->unverified()->create());
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('verification.send'))->assertSessionHas('status');
        }
        $this->post(route('verification.send'))->assertStatus(429);
    }

    public function test_logout_requires_post_and_auth(): void
    {
        $this->get('/logout')->assertStatus(405);
        $this->post(route('logout'))->assertRedirect(route('login'));
    }
}
