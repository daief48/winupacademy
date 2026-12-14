<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PdfCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'sort', 'is_published'];

    protected $attributes = ['is_published' => true, 'sort' => 0];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function pdfs(): HasMany
    {
        return $this->hasMany(Pdf::class, 'category_id');
    }
}
