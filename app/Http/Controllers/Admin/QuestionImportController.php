<?php

namespace App\Http\Controllers\Admin;

use App\Models\Quiz;
use App\Services\Admin\QuestionCsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuestionImportController extends AdminController
{
    public function create(Quiz $quiz)
    {
        return view('admin.questions.import', ['quiz' => $quiz, 'headers' => QuestionCsvImporter::HEADERS]);
    }

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']]);

        $result = QuestionCsvImporter::import($quiz, $request->file('file')->getRealPath());
        $this->log('question.imported', $quiz, "Imported {$result['imported']} questions into {$quiz->title}", ['errors' => count($result['errors'])]);

        $redirect = redirect()->route('admin.quizzes.questions.import', $quiz)
            ->with('import_errors', array_slice($result['errors'], 0, 200));

        return $result['errors']
            ? $redirect->with($result['imported'] ? 'warning' : 'error', "Imported {$result['imported']} question(s); ".count($result['errors']).' row(s) were skipped (see the report below).')
            : $redirect->with('success', "Imported {$result['imported']} question(s).");
    }

    public function template()
    {
        return response(QuestionCsvImporter::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="question-import-template.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
