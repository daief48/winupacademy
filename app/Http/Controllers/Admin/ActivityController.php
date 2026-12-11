<?php

namespace App\Http\Controllers\Admin;

use App\Services\Admin\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityController extends AdminController
{
    public function index(Request $request)
    {
        $available = ActivityLogger::available();
        $logs = $available
            ? DB::table('admin_activity_logs')->leftJoin('users', 'users.id', '=', 'admin_activity_logs.user_id')
                ->select('admin_activity_logs.*', 'users.name as actor')
                ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where(fn ($w) => $w->where('action', 'like', $this->like($t))->orWhere('description', 'like', $this->like($t))))
                ->latest('admin_activity_logs.id')->paginate(30)->withQueryString()
            : null;

        return view('admin.activity.index', compact('logs', 'available'));
    }
}
