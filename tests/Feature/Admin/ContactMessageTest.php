<?php

namespace Tests\Feature\Admin;

use App\Models\ContactMessage;
use App\Models\User;

class ContactMessageTest extends AdminTestCase
{
    private function message(array $attrs = []): ContactMessage
    {
        return ContactMessage::create($attrs + ['name' => 'Rafi', 'email' => 'rafi@example.com', 'subject' => 'Hello', 'message' => 'Body text']);
    }

    public function test_admin_sees_messages_escaped_and_paginated(): void
    {
        $this->message(['message' => '<script>alert(1)</script>', 'subject' => '<b>x</b>']);
        foreach (range(1, 21) as $i) {
            $this->message(['name' => "Person{$i}"]);
        }

        $page = $this->asAdmin()->get(route('admin.messages.index'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $page->assertSee('Person21');
        $this->asAdmin()->get(route('admin.messages.index', ['page' => 2]))->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_mark_read_unread_and_delete(): void
    {
        $m = $this->message();

        $this->asAdmin()->patch(route('admin.messages.read', $m))->assertRedirect();
        $this->assertNotNull($m->fresh()->read_at);
        $this->asAdmin()->patch(route('admin.messages.read', $m))->assertRedirect();
        $this->assertNull($m->fresh()->read_at);

        $this->asAdmin()->delete(route('admin.messages.destroy', $m))->assertRedirect(route('admin.messages.index'));
        $this->assertDatabaseMissing('contact_messages', ['id' => $m->id]);
    }

    public function test_non_admins_are_blocked(): void
    {
        $m = $this->message();
        $this->get(route('admin.messages.index'))->assertRedirect(route('admin.login'));
        $student = User::factory()->create();
        $this->actingAs($student)->get(route('admin.messages.index'))->assertForbidden();
        $this->actingAs($student)->patch(route('admin.messages.read', $m))->assertForbidden();
        $this->actingAs($student)->delete(route('admin.messages.destroy', $m))->assertForbidden();
        $this->assertDatabaseHas('contact_messages', ['id' => $m->id]);
    }
}
