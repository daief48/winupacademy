<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'role', 'quote', 'rating', 'avatar', 'is_sample', 'is_published', 'sort'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'is_sample' => 'boolean', 'is_published' => 'boolean'];
    }

    /** What the public site may show: published, and never sample rows outside local. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_published', true)
            ->when(! app()->environment('local'), fn (Builder $q) => $q->where('is_sample', false))
            ->orderBy('sort')->orderBy('id');
    }
}
