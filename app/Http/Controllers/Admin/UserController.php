<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends AdminController
{
    public function index(Request $request)
    {
        $users = User::query()
            ->withCount(['orders', 'quizAttempts', 'enrollments as active_enrollments_count' => fn ($q) => $q->where('status', 'active')])
            ->when($request->string('q')->trim()->value(), function ($q, $term) {
                $like = $this->like($term);
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->when(UserRole::tryFrom((string) $request->query('role')), fn ($q, $r) => $q->where('role', $r->value))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->query('premium') === 'yes', fn ($q) => $q->whereHas('enrollments', fn ($e) => $e->where('status', 'active')))
            ->when($request->query('premium') === 'no', fn ($q) => $q->whereDoesntHave('enrollments', fn ($e) => $e->where('status', 'active')))
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        $user->load(['enrollments.course:id,title', 'orders' => fn ($q) => $q->with('course:id,title')->latest('id')->limit(10)]);
        $attempts = $user->quizAttempts()->with('quiz:id,title')->latest('id')->limit(10)->get();

        return view('admin.users.show', [
            'user' => $user,
            'attempts' => $attempts,
            'courses' => Course::orderBy('title')->pluck('title', 'id'),
            'isSelf' => $user->is(auth()->user()),
        ]);
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', ['user' => $user, 'isSelf' => $user->is(auth()->user())]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $newRole = UserRole::from($data['role']);
        if ($user->role === UserRole::Admin && $newRole !== UserRole::Admin) {
            if ($user->is($request->user())) {
                return back()->withInput()->with('error', 'You cannot remove your own admin role.');
            }
            if ($this->isLastActiveAdmin($user)) {
                return back()->withInput()->with('error', 'This is the last active admin, so it cannot be demoted.');
            }
        }

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null]);
        $roleChanged = $user->role !== $newRole;
        $user->forceFill(['role' => $newRole])->save();
        $this->log($roleChanged ? 'user.role_changed' : 'user.updated', $user, "Updated user {$user->email}".($roleChanged ? " (role: {$newRole->value})" : ''));

        return redirect()->route('admin.users.show', $user)->with('success', 'User saved.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $activate = ! $user->is_active;

        if (! $activate) {
            if ($user->is($request->user())) {
                return back()->with('error', 'You cannot deactivate your own account.');
            }
            if ($this->isLastActiveAdmin($user)) {
                return back()->with('error', 'This is the last active admin, so it cannot be deactivated.');
            }
        }

        $user->forceFill(['is_active' => $activate])->save();
        $this->log($activate ? 'user.activated' : 'user.deactivated', $user, ($activate ? 'Activated ' : 'Deactivated ')."user {$user->email}");

        return back()->with('success', $activate ? 'User activated.' : 'User deactivated. They are signed out on their next request.');
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return $user->role === UserRole::Admin && $user->is_active
            && ! User::where('role', UserRole::Admin->value)->where('is_active', true)->where('id', '!=', $user->id)->exists();
    }
}
