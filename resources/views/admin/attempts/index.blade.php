@extends('layouts.admin')
@section('title', 'Quiz attempts')
@section('heading', 'Quiz attempts')
@section('actions')<x-button :href="route('admin.attempts.export', request()->query())" variant="outline" size="sm">Export CSV</x-button>@endsection

@section('content')
    <x-admin.search placeholder="Student name or email" :filters="[
        ['name' => 'quiz', 'label' => 'Quiz', 'options' => $quizzes],
        ['name' => 'status', 'label' => 'Status', 'options' => ['in_progress' => 'In progress', 'submitted' => 'Submitted', 'expired' => 'Expired']],
        ['name' => 'result', 'label' => 'Result', 'options' => ['passed' => 'Passed', 'failed' => 'Failed']],
        ['name' => 'who', 'label' => 'Who', 'options' => ['guest' => 'Guests only']],
    ]" />
    @if ($attempts->isEmpty())
        <x-empty-state title="No attempts found" icon="clock" />
    @else
        <x-admin.table>
            <x-slot:head><th>Quiz</th><th>Taker</th><th>Started</th><th>Score</th><th>Result</th><th>Status</th><th></th></x-slot:head>
            @foreach ($attempts as $a)
                <tr>
                    <td class="font-medium text-navy-900">{{ $a->quiz?->title }}</td>
                    <td>{{ $a->user?->name ?? $a->guest_name ?? 'Guest' }}<p class="text-xs text-slate-500">{{ $a->user?->email ?? $a->guest_phone }}</p></td>
                    <td class="whitespace-nowrap text-slate-600">{{ $a->started_at?->format('d M Y H:i') }}</td>
                    <td>@if ($a->percentage !== null){{ $a->score }} / {{ $a->max_score }} ({{ $a->percentage }}%)@else - @endif</td>
                    <td>@if ($a->passed === null)-@else<x-badge :variant="$a->passed ? 'success' : 'danger'">{{ $a->passed ? 'Passed' : 'Failed' }}</x-badge>@endif</td>
                    <td><x-admin.status :value="$a->status" /></td>
                    <td class="text-right"><a href="{{ route('admin.attempts.show', $a) }}" class="rounded-lg px-2.5 py-1 text-sm font-semibold text-brand-700 hover:bg-brand-50">Review</a></td>
                </tr>
            @endforeach
        </x-admin.table>
        {{ $attempts->links() }}
    @endif
@endsection
