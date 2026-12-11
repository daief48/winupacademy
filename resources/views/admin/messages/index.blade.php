@extends('layouts.admin')
@section('title', 'Messages')
@section('heading', 'Contact messages')

@section('content')
    <x-admin.search placeholder="Search name, email, subject or message" :filters="[['name' => 'status', 'label' => 'Status', 'options' => ['unread' => 'Unread', 'read' => 'Read']]]" />
    @if ($messages->isEmpty())
        <x-empty-state title="No messages" icon="chat" />
    @else
        <div class="space-y-3">
            @foreach ($messages as $m)
                <details class="rounded-xl bg-white shadow-card ring-1 ring-slate-200" @if (! $m->read_at) open @endif>
                    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 px-4 py-3">
                        <span class="min-w-0">
                            <span class="font-semibold text-navy-900">{{ $m->subject ?: '(no subject)' }}</span>
                            <span class="block text-xs text-slate-600">{{ $m->name }} &lt;{{ $m->email }}&gt; · {{ $m->created_at->format('d M Y, g:i A') }}</span>
                        </span>
                        <x-badge :variant="$m->read_at ? 'neutral' : 'success'">{{ $m->read_at ? 'Read' : 'Unread' }}</x-badge>
                    </summary>
                    <div class="space-y-3 border-t border-slate-100 px-4 py-3">
                        <p class="text-sm whitespace-pre-line text-slate-800">{{ $m->message }}</p>
                        <p class="text-xs text-slate-600">
                            @if ($m->phone)Phone: {{ $m->phone }} · @endif
                            @if ($m->ip_address)IP: {{ $m->ip_address }} · @endif
                            @if ($m->user_id)User #{{ $m->user_id }} · @endif
                            <a class="font-semibold text-brand-700 hover:underline" href="mailto:{{ $m->email }}">Reply by email</a>
                        </p>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('admin.messages.read', $m) }}" class="inline">@csrf @method('PATCH')
                                <button type="submit" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">{{ $m->read_at ? 'Mark unread' : 'Mark read' }}</button>
                            </form>
                            <x-admin.delete :action="route('admin.messages.destroy', $m)" message="Delete this message?" />
                        </div>
                    </div>
                </details>
            @endforeach
        </div>
        <div class="mt-4">{{ $messages->links() }}</div>
    @endif
@endsection
