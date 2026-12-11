<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLogger;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Shared helpers for the admin controllers. Every route using them sits behind the `admin` middleware. */
abstract class AdminController extends Controller
{
    protected const PER_PAGE = 20;

    /** Split a textarea into a trimmed list of non-empty lines. */
    protected function lines(?string $text, int $max = 20): array
    {
        $lines = preg_split('/\R/u', (string) $text) ?: [];

        return array_slice(array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== '')), 0, $max);
    }

    protected function log(string $action, ?Model $subject = null, ?string $description = null, array $meta = []): void
    {
        ActivityLogger::log($action, $subject, $description, $meta);
    }

    /** Escape LIKE wildcards in admin search input. */
    protected function like(string $term): string
    {
        return '%'.addcslashes(trim($term), '\\%_').'%';
    }

    /**
     * Apply an "order[id] = position" payload, limited to rows inside $scope (so ids from other parents are ignored).
     */
    protected function applyOrder(Request $request, EloquentBuilder $scope, string $column = 'sort'): void
    {
        $data = $request->validate(['order' => ['required', 'array', 'max:500'], 'order.*' => ['required', 'integer', 'min:0', 'max:100000']]);
        $ids = array_map('intval', array_keys($data['order']));

        $scope->clone()->whereIn('id', $ids)->get()->each(function (Model $row) use ($data, $column) {
            $row->forceFill([$column => (int) $data['order'][$row->getKey()]])->save();
        });
    }
}
