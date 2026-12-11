<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request, LandingViewData $data)
    {
        $course = Course::published()->orderBy('id')->first();

        return view('public.home', $data->for($course, $request->user()));
    }
}
