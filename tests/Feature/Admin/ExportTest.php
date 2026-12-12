<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\Admin\CsvExport;

class ExportTest extends AdminTestCase
{
    public function test_safe_neutralises_formula_characters(): void
    {
        foreach (['=1+1', '+1', '-1+2', '@SUM(A1)', "\t=1", "\r=1"] as $bad) {
            $this->assertSame("'".$bad, CsvExport::safe($bad));
        }
        $this->assertSame('hello', CsvExport::safe('hello'));
        $this->assertSame(-5, CsvExport::safe(-5));
        $this->assertSame('', CsvExport::safe(null));
    }

    public function test_orders_export_escapes_malicious_names_and_respects_filters(): void
    {
        $evil = User::factory()->create(['name' => '=HYPERLINK("http://evil.test","x")', 'email' => 'evil@example.com']);
        $paid = Order::factory()->paid()->create(['user_id' => $evil->id]);
        $pending = Order::factory()->create();

        $response = $this->asAdmin()->get(route('admin.orders.export', ['status' => 'paid']));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $csv = $response->getContent();
        $this->assertStringContainsString($paid->order_number, $csv);
        $this->assertStringNotContainsString($pending->order_number, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringNotContainsString('"=HYPERLINK', $csv);
    }

    public function test_attempts_export(): void
    {
        $user = User::factory()->create(['name' => '@cmd|calc']);
        $attempt = QuizAttempt::factory()->submitted(75)->create(['user_id' => $user->id]);
        $csv = $this->asAdmin()->get(route('admin.attempts.export'))->assertOk()->getContent();
        $this->assertStringContainsString($attempt->uuid, $csv);
        $this->assertStringContainsString("'@cmd|calc", $csv);
        $this->assertStringContainsString('75', $csv);
    }

    public function test_exports_are_admin_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.orders.export'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.attempts.export'))->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('admin.orders.export'))->assertRedirect(route('admin.login'));
    }
}
