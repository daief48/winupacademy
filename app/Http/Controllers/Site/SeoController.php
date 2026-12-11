<?php

namespace App\Http\Controllers\Site;

use App\Enums\QuizAccess;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Quiz;

class SeoController extends Controller
{
    public function sitemap()
    {
        $urls = [
            [route('home'), null, '1.0'],
            [route('courses.index'), null, '0.9'],
            [route('quizzes.index'), null, '0.7'],
            [route('about'), null, '0.5'],
            [route('faq'), null, '0.5'],
            [route('contact'), null, '0.5'],
            [route('terms'), null, '0.3'],
            [route('privacy'), null, '0.3'],
            [route('refund-policy'), null, '0.3'],
        ];
        foreach (Course::published()->get() as $c) {
            $urls[] = [route('courses.show', $c), $c->updated_at, '0.9'];
        }
        foreach (Quiz::published()->where('access', QuizAccess::Free)->get() as $q) {
            $urls[] = [route('quizzes.show', $q), $q->updated_at, '0.6'];
        }

        return response()->view('public.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /checkout',
            'Disallow: /orders',
            'Disallow: /payment',
            'Disallow: /attempts',
            'Disallow: /profile',
            'Disallow: /login',
            'Disallow: /register',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
