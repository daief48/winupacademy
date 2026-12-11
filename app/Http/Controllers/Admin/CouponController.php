<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CouponController extends AdminController
{
    public function index(Request $request)
    {
        $coupons = Coupon::query()->with('course:id,title')
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where('code', 'like', $this->like($term)))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true)->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now())))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->query('status') === 'expired', fn ($q) => $q->where('expires_at', '<=', now()))
            ->latest('id')->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.coupons.index', compact('coupons'));
    }

    public function create()
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => CouponType::Percent, 'is_active' => true]), 'courses' => Course::orderBy('title')->pluck('title', 'id')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $coupon = new Coupon($this->validated($request, null));
        $coupon->save();
        $this->log('coupon.created', $coupon, "Created coupon {$coupon->code}");

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.form', ['coupon' => $coupon, 'courses' => Course::orderBy('title')->pluck('title', 'id')]);
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->fill($this->validated($request, $coupon))->save();
        $this->log('coupon.updated', $coupon, "Updated coupon {$coupon->code}");

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon saved.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        if ($coupon->used_count > 0 || $coupon->orders()->exists()) {
            return back()->with('error', 'This coupon has been used on orders. Deactivate it instead of deleting it.');
        }
        $coupon->delete();
        $this->log('coupon.deleted', null, "Deleted coupon {$coupon->code}");

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Coupon $coupon): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'min_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'max_discount' => ['nullable', 'numeric', 'gt:0', 'max:9999999'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', Rule::when($request->filled('starts_at'), ['after:starts_at'])],
        ]);

        if ($data['type'] === CouponType::Percent->value && (float) $data['value'] > 100) {
            throw ValidationException::withMessages(['value' => 'A percentage cannot be more than 100.']);
        }
        $code = Coupon::normaliseCode($data['code']);
        if (Coupon::where('code', $code)->when($coupon, fn ($q) => $q->where('id', '!=', $coupon->id))->exists()) {
            throw ValidationException::withMessages(['code' => 'That coupon code already exists.']);
        }

        return [
            'code' => $code,
            'type' => $data['type'],
            'value' => $data['value'],
            'course_id' => $data['course_id'] ?? null,
            'min_amount' => $data['min_amount'] ?? null,
            'max_discount' => $data['type'] === CouponType::Percent->value ? ($data['max_discount'] ?? null) : null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'per_user_limit' => $data['per_user_limit'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
