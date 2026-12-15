<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug', 'title', 'subtitle', 'description', 'duration_label', 'batch_mode', 'price', 'discount_price', 'discount_ends_at',
        'thumbnail', 'brochure', 'outcomes', 'benefits', 'is_published',
    ];

    /** Student-facing tag for how the course runs, or null when not set. */
    public function batchLabel(): ?string
    {
        return match ($this->batch_mode) {
            'online' => 'Online batch',
            'offline' => 'Offline batch',
            default => null,
        };
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'discount_ends_at' => 'datetime',
            'outcomes' => 'array',
            'benefits' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** Downloadable PDFs shown on the course page (replaces the single legacy brochure). */
    public function documents(): HasMany
    {
        return $this->hasMany(CourseDocument::class)->orderBy('sort')->orderBy('id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('sort')->orderBy('id');
    }

    /** All lessons of the course (also used for scoped route binding of {lesson}). */
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Module::class);
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->orderBy('sort')->orderBy('id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
