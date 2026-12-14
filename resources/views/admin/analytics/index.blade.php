@extends('layouts.admin')
@section('title', 'Analytics')
@section('heading', 'Quiz analytics')
@section('actions')<x-button :href="route('admin.attempts.export')" variant="outline" size="sm">Export attempts CSV</x-button>@endsection

@section('content')
    <div class="grid gap-4 sm:grid-cols-3">
        <x-admin.stat label="Submitted attempts" :value="$overall['attempts']" icon="clipboard" />
        <x-admin.stat label="Average score" :value="$overall['average'].'%'" icon="chart" />
        <x-admin.stat label="Pass rate" :value="$overall['pass_rate'].'%'" :hint="$overall['passed'].' passed'" icon="check" />
    </div>

    <x-card title="Per quiz" :padding="false">
        <x-admin.table>
            <x-slot:head><th>Quiz</th><th>Attempts</th><th>Average</th><th>Pass rate</th><th></th></x-slot:head>
            @forelse ($perQuiz as $row)
                <tr>
                    <td class="font-medium text-navy-900">{{ $row->title }}</td><td>{{ $row->attempts }}</td><td>{{ $row->average }}%</td><td>{{ $row->pass_rate }}%</td>
                    <td class="text-right"><a href="{{ route('admin.analytics', ['quiz' => $row->id]) }}#focus" class="font-semibold text-brand-700 hover:underline">Details</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-slate-500">No quizzes yet.</td></tr>
            @endforelse
        </x-admin.table>
    </x-card>

    <x-card id="focus" title="Focus on one quiz" class="scroll-mt-24">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="min-w-64"><x-select name="quiz" label="Quiz" :options="$quizzes" :value="$quiz?->id" placeholder="All quizzes (topics only)" /></div>
            <x-button type="submit" variant="navy">Show</x-button>
        </form>
    </x-card>

    @if ($quiz)
        <div class="grid gap-4 sm:grid-cols-3">
            <x-admin.stat :label="$quiz->title.': attempts'" :value="$quizSummary['attempts']" />
            <x-admin.stat label="Average score" :value="$quizSummary['average'].'%'" />
            <x-admin.stat label="Pass rate" :value="$quizSummary['pass_rate'].'%'" />
        </div>
        <x-card title="Hardest questions (share answered wrong)">
            <x-admin.bars title="Wrong-answer rate" color="bg-red-500" empty="No answered questions yet."
                :items="$hardest->map(fn ($h) => ['label' => \Illuminate\Support\Str::limit($h->text, 40), 'value' => $h->wrong_rate, 'display' => $h->wrong_rate.'% ('.$h->wrong.'/'.$h->answered.')'])" />
        </x-card>
    @endif

    <x-card :title="'Accuracy by topic'.($quiz ? ' ('.$quiz->title.')' : '')">
        <x-admin.bars title="Correct-answer rate by topic" color="bg-emerald-600" empty="No answered questions yet."
            :items="$topics->map(fn ($t) => ['label' => $t->topic, 'value' => $t->accuracy, 'display' => $t->accuracy.'% ('.$t->answered.')'])" />
    </x-card>
@endsection
