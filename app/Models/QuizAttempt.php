<?php

namespace App\Models;

use App\Enums\AttemptStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class QuizAttempt extends Model
{
    use HasFactory;

    /** Everything on an attempt is server-controlled: use forceCreate()/forceFill(). */
    protected $fillable = [];

    protected $hidden = ['guest_token'];

    protected $attributes = [
        'status' => 'in_progress', 'correct_count' => 0, 'wrong_count' => 0, 'skipped_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => AttemptStatus::class,
            'question_order' => 'array', // [['question_id' => 1, 'option_ids' => [3, 1, 2]], ...]
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'percentage' => 'decimal:2',
            'passed' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QuizAttempt $attempt) {
            $attempt->uuid ??= (string) Str::uuid();
            $attempt->started_at ??= now();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function isInProgress(): bool
    {
        return $this->status === AttemptStatus::InProgress;
    }

    public function hasTimedOut(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QuizResponse::class);
    }
}
