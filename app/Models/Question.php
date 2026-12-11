<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['quiz_id', 'type', 'text', 'explanation', 'marks', 'topic', 'is_active', 'sort'];

    /** Hidden from toArray()/JSON so answers cannot leak before submission. */
    protected $hidden = ['explanation'];

    protected function casts(): array
    {
        return ['type' => QuestionType::class, 'marks' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class)->withTrashed();
    }

    public function options(): HasMany
    {
        return $this->hasMany(AnswerOption::class)->orderBy('sort')->orderBy('id');
    }

    /** @return list<int> Server-side scoring only. */
    public function correctOptionIds(): array
    {
        return $this->options->where('is_correct', true)->pluck('id')->sort()->values()->all();
    }
}
