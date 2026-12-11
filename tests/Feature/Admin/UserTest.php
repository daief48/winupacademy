<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Support\Facades\DB;

class UserTest extends AdminTestCase
{
    public function test_search_and_filters(): void
    {
        $premium = $this->premiumUser();
        $premium->forceFill(['name' => 'Paid Person'])->save();
        User::factory()->create(['name' => 'Free Person']);

        $this->asAdmin()->get(route('admin.users.index', ['q' => 'Person', 'premium' => 'yes']))->assertOk()->assertSee('Paid Person')->assertDontSee('Free Person');
        $this->asAdmin()->get(route('admin.users.index', ['premium' => 'no']))->assertOk()->assertSee('Free Person')->assertDontSee('Paid Person');
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $this->asAdmin()->put(route('admin.users.update', $this->admin), ['name' => 'Me', 'email' => $this->admin->email, 'role' => 'student'])->assertSessionHas('error');
        $this->assertSame(UserRole::Admin, $this->admin->fresh()->role);

        $this->asAdmin()->patch(route('admin.users.active', $this->admin))->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_one_admin_can_demote_another_but_not_the_last_active_one(): void
    {
        $other = User::factory()->admin()->create();
        $this->actingAs($other)->put(route('admin.users.update', $this->admin), ['name' => 'A', 'email' => $this->admin->email, 'role' => 'student'])->assertRedirect();
        $this->assertSame(UserRole::Student, $this->admin->fresh()->role);

        // $other is now the only active admin and cannot lock themselves out.
        $this->actingAs($other)->patch(route('admin.users.active', $other))->assertSessionHas('error');
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_last_active_admin_guard_ignores_inactive_admins(): void
    {
        $inactiveAdmin = User::factory()->admin()->inactive()->create();
        $this->asAdmin()->patch(route('admin.users.active', $this->admin))->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active);
        $this->assertSame(UserRole::Admin, $inactiveAdmin->fresh()->role);
    }

    public function test_deactivate_activate_and_reset_to_student(): void
    {
        $user = User::factory()->create();
        $this->asAdmin()->patch(route('admin.users.active', $user))->assertSessionHas('success');
        $this->assertFalse($user->fresh()->is_active);
        $this->asAdmin()->patch(route('admin.users.active', $user));
        $this->assertTrue($user->fresh()->is_active);

        $promoted = User::factory()->admin()->create();
        $this->asAdmin()->put(route('admin.users.update', $promoted), ['name' => 'Ex Admin', 'email' => $promoted->email, 'role' => 'student'])->assertRedirect();
        $this->assertSame(UserRole::Student, $promoted->fresh()->role);
    }

    public function test_deactivated_user_is_locked_out(): void
    {
        $user = User::factory()->create();
        $this->asAdmin()->patch(route('admin.users.active', $user));
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertRedirect();
    }

    public function test_update_validates_and_does_not_allow_mass_assigning_flags(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->asAdmin()->put(route('admin.users.update', $user), ['name' => 'X', 'email' => $other->email, 'role' => 'student'])->assertSessionHasErrors('email');
        $this->asAdmin()->put(route('admin.users.update', $user), ['name' => 'Renamed', 'email' => 'new@example.com', 'role' => 'student', 'is_active' => '0', 'password' => 'hacked123'])->assertRedirect();
        $fresh = $user->fresh();
        $this->assertSame('Renamed', $fresh->name);
        $this->assertTrue($fresh->is_active);
        $this->assertTrue(password_verify('password', $fresh->password));
    }

    public function test_manual_grant_and_revoke_require_a_note_and_use_the_service(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $access = app(AccessService::class);

        $this->asAdmin()->post(route('admin.users.enrollments.store', $user), ['course_id' => $course->id])->assertSessionHasErrors('note');
        $this->assertFalse($access->hasPremium($user, $course));

        $this->asAdmin()->post(route('admin.users.enrollments.store', $user), ['course_id' => $course->id, 'note' => 'Scholarship'])->assertSessionHas('success');
        $this->assertTrue($access->hasPremium($user->fresh(), $course));
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'enrollment.granted']);
        $this->assertStringContainsString('Scholarship', (string) DB::table('admin_activity_logs')->where('action', 'enrollment.granted')->value('meta'));

        $enrollment = $user->enrollments()->firstOrFail();
        $this->asAdmin()->delete(route('admin.enrollments.destroy', $enrollment), [])->assertSessionHasErrors('note');
        $this->asAdmin()->delete(route('admin.enrollments.destroy', $enrollment), ['note' => 'Chargeback'])->assertSessionHas('success');
        $this->assertFalse($access->hasPremium($user->fresh(), $course));

        $this->asAdmin()->get(route('admin.users.show', $user))->assertOk()->assertSee('Revoked');
    }
}
