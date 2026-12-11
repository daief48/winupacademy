<?php

namespace Tests\Feature\Admin;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\UploadedFile;

class QuestionTest extends AdminTestCase
{
    private function payload(array $override = []): array
    {
        return array_merge([
            'type' => 'single', 'text' => 'What is 2+2?', 'marks' => 1, 'topic' => 'Maths', 'explanation' => 'Basic.', 'is_active' => '1',
            'options' => [['text' => '3'], ['text' => '4'], ['text' => '5'], ['text' => '']], 'correct' => [1],
        ], $override);
    }

    public function test_single_question_needs_exactly_one_correct_option(): void
    {
        $quiz = Quiz::factory()->create();
        $url = route('admin.quizzes.questions.store', $quiz);

        $this->asAdmin()->post($url, $this->payload(['correct' => []]))->assertSessionHasErrors('options');
        $this->asAdmin()->post($url, $this->payload(['correct' => [0, 1]]))->assertSessionHasErrors('options');
        $this->assertSame(0, Question::count());

        $this->asAdmin()->post($url, $this->payload())->assertRedirect(route('admin.quizzes.questions.index', $quiz));
        $question = Question::with('options')->firstOrFail();
        $this->assertCount(3, $question->options); // blank option ignored
        $this->assertSame(['4'], $question->options->where('is_correct', true)->pluck('text')->all());
    }

    public function test_multiple_question_needs_two_or_more_correct_and_one_wrong(): void
    {
        $quiz = Quiz::factory()->create();
        $url = route('admin.quizzes.questions.store', $quiz);
        $multi = ['type' => 'multiple', 'options' => [['text' => 'A'], ['text' => 'B'], ['text' => 'C']]];

        $this->asAdmin()->post($url, $this->payload($multi + ['correct' => [0]]))->assertSessionHasErrors('options');
        $this->asAdmin()->post($url, $this->payload($multi + ['correct' => [0, 1, 2]]))->assertSessionHasErrors('options');
        $this->asAdmin()->post($url, $this->payload($multi + ['correct' => [0, 2]]))->assertRedirect();
        $this->assertSame(2, Question::firstOrFail()->options()->where('is_correct', true)->count());
    }

    public function test_true_false_creates_two_options_with_chosen_answer(): void
    {
        $quiz = Quiz::factory()->create();
        $this->asAdmin()->post(route('admin.quizzes.questions.store', $quiz), $this->payload(['type' => 'true_false', 'options' => [], 'correct' => [], 'tf_correct' => 'false']))->assertRedirect();
        $q = Question::with('options')->firstOrFail();
        $this->assertSame(QuestionType::TrueFalse, $q->type);
        $this->assertSame(['True', 'False'], $q->options->pluck('text')->all());
        $this->assertSame(['False'], $q->options->where('is_correct', true)->pluck('text')->all());

        $this->asAdmin()->post(route('admin.quizzes.questions.store', $quiz), $this->payload(['type' => 'true_false', 'options' => [], 'correct' => []]))->assertSessionHasErrors('options');
    }

    public function test_update_edits_options_in_place_and_soft_deletes_removed_ones(): void
    {
        $quiz = Quiz::factory()->create();
        $question = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        [$a, $b, $c, $d] = $question->options->all();

        $this->asAdmin()->put(route('admin.questions.update', $question), $this->payload([
            'options' => [['id' => $a->id, 'text' => 'A edited'], ['id' => $b->id, 'text' => 'B'], ['id' => $c->id, 'text' => 'C']], 'correct' => [1],
        ]))->assertRedirect();

        $this->assertSame('A edited', $a->fresh()->text);
        $this->assertFalse($a->fresh()->is_correct);
        $this->assertTrue($b->fresh()->is_correct);
        $this->assertSoftDeleted($d);
        $this->assertSame(3, $question->options()->count());
    }

    public function test_option_ids_from_other_questions_are_not_hijacked(): void
    {
        $quiz = Quiz::factory()->create();
        $mine = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $other = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $foreign = $other->options->first();

        $this->asAdmin()->put(route('admin.questions.update', $mine), $this->payload(['options' => [['id' => $foreign->id, 'text' => 'hijack'], ['text' => 'x']], 'correct' => [0]]))->assertRedirect();
        $this->assertNotSame('hijack', $foreign->fresh()->text);
        $this->assertSame($other->id, $foreign->fresh()->question_id);
    }

    public function test_delete_soft_deletes_question(): void
    {
        $question = Question::factory()->withOptions()->create();
        $this->asAdmin()->delete(route('admin.questions.destroy', $question))->assertRedirect();
        $this->assertSoftDeleted($question);
    }

    public function test_csv_import_imports_valid_rows_and_reports_bad_ones(): void
    {
        $quiz = Quiz::factory()->create();
        $csv = implode("\n", [
            'type,text,option_1,option_2,option_3,option_4,option_5,option_6,correct,explanation,topic,marks',
            'single,"Capital of Bangladesh?",Dhaka,Khulna,Sylhet,,,,1,Because,Geo,2',
            'multiple,"Pick primes",2,3,4,,,,1;2,,Maths,',
            'true_false,"Water is wet",,,,,,,true,,Misc,1',
            'single,"Two correct",A,B,,,,,1;2,,,',
            'weird,"Bad type",A,B,,,,,1,,,',
            'single,"Missing option",A,B,,,,,5,,,',
            'multiple,"One correct",A,B,C,,,,1,,,',
            'true_false,"Bad tf",,,,,,,maybe,,,',
            ',,,,,,,,,,,',
        ]);
        $file = UploadedFile::fake()->createWithContent('questions.csv', $csv);

        $this->asAdmin()->post(route('admin.quizzes.questions.import.store', $quiz), ['file' => $file])
            ->assertRedirect(route('admin.quizzes.questions.import', $quiz))
            ->assertSessionHas('import_errors', fn ($errors) => collect($errors)->pluck('line')->all() === [5, 6, 7, 8, 9]);

        $this->assertSame(3, $quiz->questions()->count());
        $first = $quiz->questions()->first();
        $this->assertSame('2.00', $first->marks);
        $this->assertSame(['Dhaka'], $first->options()->where('is_correct', true)->pluck('text')->all());
        $this->asAdmin()->get(route('admin.quizzes.questions.import', $quiz))->assertOk();
    }

    public function test_csv_import_rejects_bad_files_and_missing_columns(): void
    {
        $quiz = Quiz::factory()->create();
        $this->asAdmin()->post(route('admin.quizzes.questions.import.store', $quiz), ['file' => UploadedFile::fake()->create('x.exe', 1, 'application/octet-stream')])->assertSessionHasErrors('file');
        $this->asAdmin()->post(route('admin.quizzes.questions.import.store', $quiz), ['file' => UploadedFile::fake()->createWithContent('q.csv', "foo,bar\n1,2\n")])
            ->assertSessionHas('import_errors');
        $this->assertSame(0, $quiz->questions()->count());
    }

    public function test_template_download_matches_importer(): void
    {
        $response = $this->asAdmin()->get(route('admin.questions.template'));
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $quiz = Quiz::factory()->create();
        $file = UploadedFile::fake()->createWithContent('t.csv', $response->getContent());
        $this->asAdmin()->post(route('admin.quizzes.questions.import.store', $quiz), ['file' => $file])->assertSessionMissing('import_errors.0');
        $this->assertSame(3, $quiz->questions()->count());
    }

    public function test_question_text_is_escaped_on_the_index_page(): void
    {
        $quiz = Quiz::factory()->create();
        Question::factory()->withOptions()->create(['quiz_id' => $quiz->id, 'text' => '<img src=x onerror=alert(1)>']);
        $this->asAdmin()->get(route('admin.quizzes.questions.index', $quiz))->assertDontSee('<img src=x', false)->assertSee('&lt;img src=x', false);
    }
}
