<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\PricingService;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request, PricingService $pricing)
    {
        $courses = Course::published()->withCount(['modules', 'lessons'])->orderBy('id')->get();

        return view('public.courses', compact('courses', 'pricing'));
    }

    public function show(Request $request, Course $course, LandingViewData $data)
    {
        abort_unless($course->is_published || $request->user()?->isAdmin(), 404);

        return view('public.course', $data->for($course, $request->user()));
    }
}
