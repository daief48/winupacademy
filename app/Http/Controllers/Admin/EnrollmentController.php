<?php

namespace App\Http\Controllers\Admin;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Manual premium grant / revoke. Always through EnrollmentService, always with an audit note. */
class EnrollmentController extends AdminController
{
    public function store(Request $request, User $user, EnrollmentService $enrollments): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'note' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $course = Course::findOrFail($data['course_id']);
        $enrollments->grant($user, $course);
        $this->log('enrollment.granted', $user, "Granted premium access to {$user->email} for {$course->title}", ['course_id' => $course->id, 'note' => $data['note']]);

        return back()->with('success', "Premium access granted for {$course->title}.");
    }

    public function destroy(Request $request, Enrollment $enrollment, EnrollmentService $enrollments): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']]);

        $enrollments->revoke($enrollment);
        $enrollment->loadMissing('user:id,email', 'course:id,title');
        $this->log('enrollment.revoked', $enrollment->user, "Revoked premium access of {$enrollment->user?->email} for {$enrollment->course?->title}", ['course_id' => $enrollment->course_id, 'note' => $data['note']]);

        return back()->with('success', 'Premium access revoked.');
    }
}
