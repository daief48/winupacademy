<?php

namespace App\Models;

use App\Enums\PdfAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pdf extends Model
{
    use SoftDeletes;

    protected $table = 'pdfs';

    protected $fillable = [
        'category_id', 'title', 'slug', 'description', 'access', 'price', 'file_path', 'file_size', 'is_published', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'access' => PdfAccess::class,
            'price' => 'decimal:2',
            'file_size' => 'integer',
            'is_published' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** Published, and — if it belongs to a category — that category is published too. */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->where(function (Builder $q) {
                $q->whereNull('category_id')
                    ->orWhereHas('category', fn (Builder $c) => $c->where('is_published', true));
            });
    }

    public function isFree(): bool
    {
        return $this->access === PdfAccess::Free;
    }

    public function isPaid(): bool
    {
        return $this->access === PdfAccess::Premium;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PdfCategory::class, 'category_id');
    }

    public function grants(): HasMany
    {
        return $this->hasMany(PdfGrant::class);
    }
}
