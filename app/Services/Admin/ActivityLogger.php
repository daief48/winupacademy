<?php

namespace App\Services\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/** Writes the admin audit trail. Never throws: auditing must not break the action itself. */
class ActivityLogger
{
    private static ?bool $available = null;

    public static function log(string $action, ?Model $subject = null, ?string $description = null, array $meta = []): void
    {
        try {
            if (self::$available === null || app()->runningUnitTests()) {
                self::$available = Schema::hasTable('admin_activity_logs');
            }
            if (! self::$available) {
                return;
            }

            DB::table('admin_activity_logs')->insert([
                'user_id' => auth()->id(),
                'action' => Str::limit($action, 80, ''),
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => $description !== null ? Str::limit($description, 500, '') : null,
                'meta' => $meta ? json_encode($meta) : null,
                'ip' => request()?->ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function available(): bool
    {
        try {
            return Schema::hasTable('admin_activity_logs');
        } catch (Throwable) {
            return false;
        }
    }
}
