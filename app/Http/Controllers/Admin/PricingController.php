<?php

namespace App\Http\Controllers\Admin;

use App\Models\Course;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Quick price / discount management for every course on one page. */
class PricingController extends AdminController
{
    public function index(PricingService $pricing)
    {
        $courses = Course::orderBy('title')->get();

        return view('admin.pricing.index', ['courses' => $courses, 'pricing' => $pricing]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'discount_ends_at' => ['nullable', 'date'],
        ]);

        $course->fill([
            'price' => $data['price'],
            'discount_price' => $data['discount_price'] ?? null,
            'discount_ends_at' => ($data['discount_price'] ?? null) !== null ? ($data['discount_ends_at'] ?? null) : null,
        ])->save();
        $this->log('course.pricing_updated', $course, "Updated pricing of {$course->title}", ['price' => $course->price, 'discount_price' => $course->discount_price]);

        return redirect()->route('admin.pricing.index')->with('success', "Pricing for {$course->title} saved.");
    }
}
