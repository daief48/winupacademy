<?php

namespace App\Models;

use App\Enums\QuizAccess;
use App\Enums\QuizType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quiz extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'course_id', 'module_id', 'slug', 'title', 'description', 'type', 'access', 'price', 'duration_minutes',
        'pass_mark', 'negative_mark', 'randomize_questions', 'randomize_options', 'max_attempts',
        'question_limit', 'leaderboard_enabled', 'is_published', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'type' => QuizType::class,
            'access' => QuizAccess::class,
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'pass_mark' => 'decimal:2',
            'negative_mark' => 'decimal:2',
            'randomize_questions' => 'boolean',
            'randomize_options' => 'boolean',
            'max_attempts' => 'integer',
            'question_limit' => 'integer',
            'leaderboard_enabled' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /** Published, and — if it still belongs to a course — the course is published too. Standalone quizzes publish on their own. */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(function (Builder $q) {
                $q->whereNull('course_id')
                    ->orWhereHas('course', fn (Builder $c) => $c->where('is_published', true));
            });
    }

    public function isFree(): bool
    {
        return $this->access === QuizAccess::Free;
    }

    public function isPaid(): bool
    {
        return $this->access === QuizAccess::Premium;
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort')->orderBy('id');
    }

    public function activeQuestions(): HasMany
    {
        return $this->questions()->where('is_active', true);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function accessGrants(): HasMany
    {
        return $this->hasMany(QuizAccess::class);
    }
}
