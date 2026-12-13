@extends('layouts.admin')
@section('title', 'Attempt review')
@section('heading', 'Attempt: '.($attempt->quiz?->title))
@section('actions')<x-button :href="route('admin.attempts.index')" variant="outline" size="sm">All attempts</x-button>@endsection

@section('content')
    <x-card>
        <dl class="grid gap-3 text-sm sm:grid-cols-4">
            <div>
                <dt class="text-slate-500">Taker</dt>
                <dd class="font-medium">{{ $attempt->user?->name ?? $attempt->guest_name ?? 'Guest' }}</dd>
                @if ($attempt->user)
                    <dd class="text-xs text-slate-500">{{ $attempt->user->email }}</dd>
                @else
                    <dd class="text-xs text-slate-500">{{ $attempt->guest_phone }}@if ($attempt->guest_email) · {{ $attempt->guest_email }}@endif</dd>
                @endif
            </div>
            <div><dt class="text-slate-500">Status</dt><dd><x-admin.status :value="$attempt->status" /></dd></div>
            <div><dt class="text-slate-500">Score</dt><dd>@if ($attempt->percentage !== null){{ $attempt->score }} / {{ $attempt->max_score }} ({{ $attempt->percentage }}%)@else - @endif</dd></div>
            <div><dt class="text-slate-500">Result</dt><dd>@if ($attempt->passed === null)-@else{{ $attempt->passed ? 'Passed' : 'Failed' }}@endif</dd></div>
            <div><dt class="text-slate-500">Correct / wrong / skipped</dt><dd>{{ $attempt->correct_count }} / {{ $attempt->wrong_count }} / {{ $attempt->skipped_count }}</dd></div>
            <div><dt class="text-slate-500">Started</dt><dd>{{ $attempt->started_at?->format('d M Y H:i') }}</dd></div>
            <div><dt class="text-slate-500">Submitted</dt><dd>{{ $attempt->submitted_at?->format('d M Y H:i') ?? '-' }}</dd></div>
        </dl>
    </x-card>

    @foreach ($rows as $i => $row)
        @php $q = $row['question']; $r = $row['response']; @endphp
        <x-card>
            <div class="flex flex-wrap items-start justify-between gap-2">
                <p class="font-semibold text-navy-900">{{ $i + 1 }}. {{ $q->text }}</p>
                @if ($r === null || $r->is_correct === null)<x-badge>Unanswered</x-badge>@else<x-badge :variant="$r->is_correct ? 'success' : 'danger'">{{ $r->is_correct ? 'Correct' : 'Wrong' }}</x-badge>@endif
            </div>
            <ul class="mt-3 space-y-1.5 text-sm">
                @foreach ($q->options as $o)
                    @php $picked = in_array($o->id, $row['selected'], true); @endphp
                    <li class="flex items-center gap-2 rounded-lg px-3 py-1.5 {{ $o->is_correct ? 'bg-emerald-50' : 'bg-slate-50' }}">
                        <span class="font-semibold">{{ $picked ? '[x]' : '[ ]' }}</span>
                        <span>{{ $o->text }}</span>
                        @if ($o->is_correct)<span class="text-xs font-semibold text-emerald-700">(correct)</span>@endif
                        @if ($picked && ! $o->is_correct)<span class="text-xs font-semibold text-red-700">(chosen, wrong)</span>@endif
                        @if ($o->trashed())<span class="text-xs text-slate-500">(option since removed)</span>@endif
                    </li>
                @endforeach
            </ul>
            @if ($q->explanation)<p class="mt-3 text-sm text-slate-600"><strong>Explanation:</strong> {{ $q->explanation }}</p>@endif
        </x-card>
    @endforeach
@endsection
