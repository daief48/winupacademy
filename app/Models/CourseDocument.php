<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseDocument extends Model
{
    protected $fillable = ['course_id', 'title', 'path', 'size', 'sort'];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'sort' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Human label for the download link. */
    public function label(): string
    {
        return $this->title ?: 'Document';
    }
}
