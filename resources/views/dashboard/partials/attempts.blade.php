<x-table>
    <x-slot:head>
        <th scope="col" class="px-3 py-2 text-left">Quiz</th>
        <th scope="col" class="px-3 py-2 text-left">Date</th>
        <th scope="col" class="px-3 py-2 text-left">Score</th>
        <th scope="col" class="px-3 py-2 text-left">Result</th>
        <th scope="col" class="px-3 py-2 text-right"><span class="sr-only">Open</span></th>
    </x-slot:head>
    @foreach ($attempts as $attempt)
        <tr>
            <td class="px-3 py-2 font-medium text-navy-900">{{ $attempt->quiz?->title ?? 'Quiz' }}</td>
            <td class="px-3 py-2 whitespace-nowrap">{{ ($attempt->submitted_at ?? $attempt->started_at)?->format('d M Y') }}</td>
            <td class="px-3 py-2 whitespace-nowrap">
                @if ($attempt->status === \App\Enums\AttemptStatus::Submitted){{ rtrim(rtrim((string) $attempt->score, '0'), '.') }} / {{ rtrim(rtrim((string) $attempt->max_score, '0'), '.') }} ({{ round((float) $attempt->percentage) }}%)@else<span class="text-slate-500">-</span>@endif
            </td>
            <td class="px-3 py-2">
                @if ($attempt->status === \App\Enums\AttemptStatus::Submitted)
                    <x-badge :variant="$attempt->passed ? 'success' : 'danger'"><x-icon :name="$attempt->passed ? 'check' : 'x'" class="size-3.5" />{{ $attempt->passed ? 'Passed' : 'Not passed' }}</x-badge>
                @elseif ($attempt->status === \App\Enums\AttemptStatus::InProgress)
                    <x-badge variant="warning">In progress</x-badge>
                @else
                    <x-badge variant="neutral">{{ $attempt->status->label() }}</x-badge>
                @endif
            </td>
            <td class="px-3 py-2 text-right">
                <a class="font-medium text-brand-700 hover:underline" href="{{ route($attempt->status === \App\Enums\AttemptStatus::InProgress ? 'attempts.show' : 'attempts.result', $attempt) }}">{{ $attempt->status === \App\Enums\AttemptStatus::InProgress ? 'Resume' : 'View' }}<span class="sr-only"> {{ $attempt->quiz?->title }}</span></a>
            </td>
        </tr>
    @endforeach
</x-table>
