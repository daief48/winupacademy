<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactMessageController extends AdminController
{
    public function index(Request $request)
    {
        $messages = ContactMessage::query()
            ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', $this->like($t))
                ->orWhere('email', 'like', $this->like($t))->orWhere('subject', 'like', $this->like($t))->orWhere('message', 'like', $this->like($t))))
            ->when($request->query('status') === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($request->query('status') === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.messages.index', compact('messages'));
    }

    /** Toggle read/unread. */
    public function toggleRead(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->forceFill(['read_at' => $contactMessage->read_at ? null : now()])->save();

        return back()->with('success', $contactMessage->read_at ? 'Marked as read.' : 'Marked as unread.');
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();
        $this->log('contact_message.deleted', null, 'Deleted contact message');

        return redirect()->route('admin.messages.index')->with('success', 'Message deleted.');
    }
}
