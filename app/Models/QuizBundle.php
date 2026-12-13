<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A package of several paid quizzes sold for one price. Approving a bundle order grants the buyer
 * access to every quiz it contains (see EnrollmentService::grantForOrder).
 */
class QuizBundle extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'slug', 'description', 'price', 'is_published', 'sort'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_published' => 'boolean',
        ];
    }

    /** Published bundles that contain at least one quiz. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->has('quizzes');
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'quiz_bundle_items')->withTimestamps()->orderBy('quizzes.sort');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
