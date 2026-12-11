<?php

namespace Tests\Feature\Student;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->patch(route('profile.update'), [])->assertRedirect(route('login'));
        $this->put(route('profile.password.update'), [])->assertRedirect(route('login'));
    }

    public function test_page_renders_even_when_unverified(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get(route('profile.edit'))->assertOk()->assertSee('Change password');
    }

    public function test_name_and_phone_update_keeps_verification(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);
        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'New Name', 'email' => 'a@example.com', 'phone' => '019 1234 5678'])
            ->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('01912345678', $user->phone);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_changing_email_requires_reverification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => 'New@Example.com', 'phone' => ''])
            ->assertRedirect(route('verification.notice'));

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_profile_validation(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), ['name' => '', 'email' => $other->email, 'phone' => 'abc'])
            ->assertSessionHasErrors(['name', 'email', 'phone']);
    }

    public function test_role_cannot_be_changed_through_profile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'X', 'email' => $user->email, 'role' => 'admin', 'is_active' => 0]);
        $this->assertSame('student', $user->fresh()->role->value);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->put(route('profile.password.update'), [
            'current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_password_change_enforces_rules(): void
    {
        $this->actingAs(User::factory()->create())->put(route('profile.password.update'), [
            'current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');
    }
}
