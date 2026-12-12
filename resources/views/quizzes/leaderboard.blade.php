@extends('layouts.app')
@section('title', 'Leaderboard: '.$quiz->title)

@section('content')
<div class="container-page max-w-3xl py-8 sm:py-12">
    <a href="{{ route('quizzes.show', $quiz) }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-brand-700 hover:underline">&larr; Back to quiz</a>
    <x-page-header class="mt-2" title="Leaderboard" :subtitle="$quiz->title" eyebrow="Top scores" />

    @if ($rows->isEmpty())
        <x-empty-state title="No scores yet" description="Be the first signed-in student to finish this quiz." icon="star" />
    @else
        <x-table>
            <x-slot:head>
                <th scope="col" class="px-4 py-3 text-left">#</th>
                <th scope="col" class="px-4 py-3 text-left">Student</th>
                <th scope="col" class="px-4 py-3 text-right">Score</th>
                <th scope="col" class="px-4 py-3 text-right">Percentage</th>
            </x-slot:head>
            @foreach ($rows as $i => $row)
                <tr @class(['bg-brand-50' => $row['mine']])>
                    <td class="px-4 py-3"><span class="inline-grid size-8 place-items-center rounded-full text-sm font-extrabold {{ $i === 0 ? 'bg-gradient-to-br from-gold-400 to-gold-500 text-navy-950 shadow-glow-amber' : ($i < 3 ? 'bg-brand-50 text-brand-700 ring-1 ring-brand-100' : 'text-navy-900') }}"><span class="sr-only">Rank </span>{{ $i + 1 }}</span></td>
                    <td class="px-4 py-3">{{ $row['name'] }} @if ($row['mine'])<x-badge variant="primary">You</x-badge>@endif</td>
                    <td class="px-4 py-3 text-right">{{ rtrim(rtrim((string) $row['score'], '0'), '.') ?: '0' }}/{{ rtrim(rtrim((string) $row['max_score'], '0'), '.') }}</td>
                    <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $row['percentage'], 0) }}%</td>
                </tr>
            @endforeach
        </x-table>
        <p class="mt-3 text-xs text-slate-600">Shows each student's best attempt. Names are shortened for privacy; guests are not listed.</p>
    @endif
</div>
@endsection
