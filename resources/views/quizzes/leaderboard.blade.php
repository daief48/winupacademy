@extends('layouts.app')
@section('title', 'Leaderboard: '.$quiz->title)

@section('content')
<div class="container-page max-w-3xl py-8 sm:py-12">
    <a href="{{ route('quizzes.show', $quiz) }}" class="text-sm font-semibold text-brand-700 hover:underline">&larr; Back to quiz</a>
    <x-page-header class="mt-4" title="Leaderboard" :subtitle="$quiz->title" />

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
                        <td class="px-4 py-3 font-bold text-navy-900">{{ $i + 1 }}</td>
                        <td class="px-4 py-3">{{ $row['name'] }} @if ($row['mine'])<x-badge variant="primary">You</x-badge>@endif</td>
                        <td class="px-4 py-3 text-right">{{ rtrim(rtrim((string) $row['score'], '0'), '.') ?: '0' }}/{{ rtrim(rtrim((string) $row['max_score'], '0'), '.') }}</td>
                        <td class="px-4 py-3 text-right font-semibold">{{ number_format((float) $row['percentage'], 0) }}%</td>
                    </tr>
                @endforeach
            </x-table>
        <p class="mt-3 text-xs text-slate-500">Shows each student's best attempt. Names are shortened for privacy; guests are not listed.</p>
    @endif
</div>
@endsection
