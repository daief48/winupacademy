<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\Admin\ActivityLogger;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class DashboardController extends AdminController
{
    public function index()
    {
        $paid = Order::where('status', OrderStatus::Paid->value);
        $revenuePaisa = Money::toPaisa((clone $paid)->sum('total'));
        $revenue30 = Money::toPaisa((clone $paid)->where('paid_at', '>=', now()->subDays(30))->sum('total'));

        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->startOfDay());
        $dailyOrders = Order::where('status', OrderStatus::Paid->value)->where('paid_at', '>=', $days->first())->get(['total', 'paid_at'])
            ->groupBy(fn ($o) => $o->paid_at->format('Y-m-d'));
        $chart = $days->map(function ($d) use ($dailyOrders) {
            $sum = Money::toPaisa($dailyOrders->get($d->format('Y-m-d'), collect())->sum('total'));

            return ['label' => $d->format('d M'), 'value' => $sum / 100, 'display' => Money::format(Money::fromPaisa($sum))];
        });

        $pendingManual = Payment::with(['order.user:id,name', 'order.course:id,title', 'order.quiz:id,title', 'order.bundle:id,title'])
            ->whereIn('status', ['review', 'pending'])->whereIn('gateway', ['manual_bkash', 'manual_nagad'])->oldest('id')->limit(5)->get();

        $activity = ActivityLogger::available()
            ? DB::table('admin_activity_logs')->leftJoin('users', 'users.id', '=', 'admin_activity_logs.user_id')
                ->select('admin_activity_logs.*', 'users.name as actor')->latest('admin_activity_logs.id')->limit(8)->get()
            : collect();

        return view('admin.dashboard', [
            'stats' => [
                'revenue' => Money::format(Money::fromPaisa($revenuePaisa)),
                'revenue30' => Money::format(Money::fromPaisa($revenue30)),
                'orders' => Order::count(),
                'paidOrders' => (clone $paid)->count(),
                'students' => User::where('role', 'student')->count(),
                'newStudents' => User::where('role', 'student')->where('created_at', '>=', now()->subDays(30))->count(),
                'premium' => Enrollment::where('status', 'active')->distinct()->count('user_id'),
                'attempts' => QuizAttempt::count(),
                'attempts7' => QuizAttempt::where('created_at', '>=', now()->subDays(7))->count(),
                'pending' => Payment::whereIn('status', ['review', 'pending'])->whereIn('gateway', ['manual_bkash', 'manual_nagad'])->count(),
            ],
            'chart' => $chart,
            'pendingManual' => $pendingManual,
            'recentOrders' => Order::with(['user:id,name', 'course:id,title', 'quiz:id,title', 'bundle:id,title'])->latest('id')->limit(6)->get(),
            'recentUsers' => User::latest('id')->limit(6)->get(['id', 'name', 'email', 'role', 'created_at']),
            'activity' => $activity,
        ]);
    }
}
