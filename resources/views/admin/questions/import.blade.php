@extends('layouts.admin')
@section('title', 'Import questions')
@section('heading', 'Import questions: '.$quiz->title)
@section('actions')<x-button :href="route('admin.quizzes.questions.index', $quiz)" variant="outline" size="sm">Back to questions</x-button>@endsection

@section('content')
    <x-card title="Upload a CSV file">
        <form method="POST" action="{{ route('admin.quizzes.questions.import.store', $quiz) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-input name="file" label="CSV file" type="file" accept=".csv,text/csv,text/plain" required hint="UTF-8 CSV, up to 1 MB and 1000 rows." />
            <x-button type="submit">Import</x-button>
        </form>
    </x-card>

    @if ($importErrors = session('import_errors'))
        @if (count($importErrors))
            <x-card title="Rows that were skipped" :padding="false">
                <x-admin.table>
                    <x-slot:head><th class="w-24">CSV line</th><th>Problem</th></x-slot:head>
                    @foreach ($importErrors as $e)
                        <tr><td>{{ $e['line'] ?: '-' }}</td><td>{{ $e['message'] }}</td></tr>
                    @endforeach
                </x-admin.table>
            </x-card>
        @endif
    @endif

    <x-card title="File format">
        <p class="text-sm text-slate-600">The first row must be a header. <a class="font-semibold text-brand-700 underline" href="{{ route('admin.questions.template') }}">Download the template</a>.</p>
        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-700">
            <li><strong>Columns:</strong> <code>{{ implode(', ', $headers) }}</code>. Required: <code>type</code>, <code>text</code>, <code>correct</code>.</li>
            <li><code>type</code>: <code>single</code>, <code>multiple</code> or <code>true_false</code>.</li>
            <li><code>option_1</code> to <code>option_6</code>: answer texts (leave unused ones empty). Ignored for <code>true_false</code>.</li>
            <li><code>correct</code>: the number(s) of the correct option(s), separated by <code>;</code> (for example <code>2</code> or <code>1;3</code>). For <code>true_false</code> write <code>true</code> or <code>false</code>.</li>
            <li><code>single</code> needs exactly one correct option; <code>multiple</code> needs at least two correct options and at least one wrong option.</li>
            <li><code>marks</code> defaults to 1, <code>explanation</code> and <code>topic</code> are optional.</li>
            <li>Valid rows are imported; invalid rows are skipped and listed above with their CSV line number.</li>
        </ul>
    </x-card>
@endsection
