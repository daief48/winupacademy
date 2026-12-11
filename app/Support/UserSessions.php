<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ends a user's other browser sessions after a credential change (database session driver only). */
class UserSessions
{
    /** Delete every stored session of the user except $exceptSessionId (null = delete all, e.g. password reset). */
    public static function endOthers(User $user, ?string $exceptSessionId = null): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        $table = (string) config('session.table', 'sessions');
        if (! Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($q) => $q->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
