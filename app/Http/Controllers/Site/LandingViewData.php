<?php

namespace App\Http\Controllers\Site;

use App\Enums\QuizAccess;
use App\Models\Course;
use App\Models\Faq;
use App\Models\Quiz;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\AccessService;
use App\Services\PricingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Builds the data the landing sections need, so home and course pages share one implementation. */
class LandingViewData
{
    public function __construct(private AccessService $access, private PricingService $pricing) {}

    /** @return array<string, mixed> */
    public function for(?Course $course, ?User $user): array
    {
        $course?->load(['modules' => fn ($q) => $q->with('lessons')]);

        $lessons = $course ? $course->modules->flatMap->lessons : collect();

        $quizzes = Quiz::query()->published()
            ->where('access', QuizAccess::Free)
            ->when($course, fn ($q) => $q->where('course_id', $course->id))
            ->withCount(['questions as active_questions_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort')->orderBy('id')->limit(6)->get();

        $premiumQuizCount = $course
            ? Quiz::query()->published()->where('course_id', $course->id)->where('access', QuizAccess::Premium)->count()
            : 0;

        // The landing "quizzes" teaser shows free AND paid quizzes (quiz/course are decoupled).
        $homeQuizzes = Quiz::query()->published()
            ->when($course, fn ($q) => $q->where('course_id', $course->id))
            ->withCount(['activeQuestions as questions_count'])
            ->orderBy('sort')->orderBy('id')->limit(6)->get();

        $discountActive = $course ? $this->pricing->isDiscountActive($course) : false;

        $faqs = Faq::visible()->get();

        return [
            'jsonLd' => array_values(array_filter([self::organizationLd(), $course ? $this->courseLd($course) : null, self::faqLd($faqs)])),
            'course' => $course,
            'pricing' => $this->pricing,
            'allCourses' => Course::published()->withCount(['modules', 'lessons'])->orderBy('id')->get(),
            'owns' => $course ? $this->access->hasPremium($user, $course) : false,
            'discountActive' => $discountActive,
            'discountPercent' => $course ? $this->pricing->discountPercent($course) : 0,
            'currentPrice' => $course ? $this->pricing->currentPrice($course) : null,
            'moduleCount' => $course?->modules->count() ?? 0,
            'lessonCount' => $lessons->count(),
            'previewCount' => $lessons->where('is_preview', true)->count(),
            'totalMinutes' => (int) $lessons->sum('duration_minutes'),
            'freeQuizzes' => $quizzes,
            'homeQuizzes' => $homeQuizzes,
            'premiumQuizCount' => $premiumQuizCount,
            'testimonials' => Testimonial::visible()->limit(6)->get(),
            'faqs' => $faqs,
            'limits' => [
                'guest_attempts' => $this->int('quiz.guest_attempts_per_quiz', AccessService::DEFAULT_GUEST_ATTEMPTS_PER_QUIZ),
                'guest_quizzes' => $this->int('quiz.guest_quiz_limit', AccessService::DEFAULT_GUEST_QUIZ_LIMIT),
                'free_attempts' => $this->int('quiz.free_user_attempts_per_quiz', AccessService::DEFAULT_FREE_USER_ATTEMPTS_PER_QUIZ),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function organizationLd(): array
    {
        $address = Setting::get('contact.address');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => Setting::get('site.name', config('app.name')),
            'url' => url('/'),
            'logo' => asset('images/brand/logo.png'),
            'email' => Setting::get('contact.email'),
            'telephone' => Setting::get('contact.phone'),
            'address' => $address ? ['@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'BD'] : null,
            'sameAs' => array_values(array_filter([Setting::get('social.facebook')])) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    private function courseLd(Course $course): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $course->title,
            'description' => Str::limit(trim(strip_tags((string) ($course->subtitle ?: $course->description))), 300),
            'url' => route('courses.show', $course),
            'provider' => ['@type' => 'Organization', 'name' => Setting::get('site.name', config('app.name')), 'url' => url('/')],
            'offers' => [
                '@type' => 'Offer',
                'price' => $this->pricing->currentPrice($course),
                'priceCurrency' => 'BDT',
                'availability' => 'https://schema.org/InStock',
                'url' => route('courses.show', $course),
            ],
        ]);
    }

    /** @return array<string, mixed>|null */
    public static function faqLd(Collection $faqs): ?array
    {
        if ($faqs->isEmpty()) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($f->answer))],
            ])->values()->all(),
        ];
    }

    private function int(string $key, int $default): int
    {
        $v = Setting::get($key);

        return is_numeric($v) ? max(0, (int) $v) : $default;
    }
}
