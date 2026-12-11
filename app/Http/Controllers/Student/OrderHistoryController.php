<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderHistoryController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.orders', [
            'orders' => $request->user()->orders()->with('course')->latest('id')->paginate(15),
        ]);
    }
}
