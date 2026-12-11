<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\AccessService;
use App\Services\Student\StudentStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LessonController extends Controller
{
    public function show(Request $request, Course $course, Lesson $lesson, AccessService $access, StudentStats $stats)
    {
        $user = $request->user();
        $lesson->setRelation('module', $lesson->module()->first()->setRelation('course', $course));

        if (! $access->canViewLesson($user, $lesson)) {
            // Nothing about the lesson is rendered when access is denied.
            abort_unless($course->is_published || $user?->isAdmin(), 404);

            return $user
                ? redirect()->route('courses.show', $course)->with('error', 'This lesson is part of the premium course. Enroll to unlock it.')
                : redirect()->guest(route('login'))->with('info', 'Log in to continue.');
        }

        $premium = $access->hasPremium($user, $course);
        $ordered = $stats->orderedLessons($course);
        $index = $ordered->search(fn (Lesson $l) => $l->id === $lesson->id);
        $completed = $user ? $user->progress()->where('lesson_id', $lesson->id)->exists() : false;

        $prev = $index > 0 ? $ordered[$index - 1] : null;
        $next = $ordered[$index + 1] ?? null;
        foreach ([$prev, $next] as $neighbour) {
            $neighbour?->setAttribute('can_view', $access->canViewLesson($user, $neighbour->setRelation('module', $lesson->module)));
        }

        return view('lessons.show', [
            'course' => $course,
            'lesson' => $lesson,
            'html' => Str::markdown((string) $lesson->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
            'embed' => $this->embedUrl($lesson->video_url),
            'premium' => $premium,
            'completed' => $completed,
            'prev' => $prev,
            'next' => $next,
            'user' => $user,
        ]);
    }

    public function complete(Request $request, Course $course, Lesson $lesson, AccessService $access): RedirectResponse
    {
        $user = $request->user();
        $lesson->setRelation('module', $lesson->module()->first()->setRelation('course', $course));

        // Only premium learners track progress; viewability is re-checked server-side.
        abort_unless($access->hasPremium($user, $course) && $access->canViewLesson($user, $lesson), 403);

        $existing = $user->progress()->where('lesson_id', $lesson->id)->first();
        if ($existing) {
            $existing->delete();
            $message = 'Lesson marked as not completed.';
        } else {
            $user->progress()->updateOrCreate(['lesson_id' => $lesson->id], ['completed_at' => now()]);
            $message = 'Lesson marked as completed.';
        }

        return redirect()->route('lessons.show', [$course, $lesson])->with('success', $message);
    }

    /** Only https YouTube/Vimeo links become embeds; anything else is shown as a plain link. */
    private function embedUrl(?string $url): ?string
    {
        if (! $url || ! str_starts_with($url, 'https://')) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if (in_array($host, ['www.youtube.com', 'youtube.com'], true) && is_string($query['v'] ?? null) && preg_match('/^[\w-]{11}$/', $query['v'])) {
            return 'https://www.youtube-nocookie.com/embed/'.$query['v'];
        }
        if ($host === 'youtu.be' && preg_match('#^/([\w-]{11})$#', $path, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true) && preg_match('#^/(\d+)$#', $path, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }
}
