<?php

namespace Tests\Feature\Public;

use App\Models\Course;
use App\Models\Faq;
use App\Models\Quiz;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function course(): Course
    {
        return Course::published()->firstOrFail();
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/courses', '/about', '/faq', '/contact', '/terms', '/privacy', '/refund-policy'] as $uri) {
            $this->get($uri)->assertOk();
        }
        $this->get('/courses/'.$this->course()->slug)->assertOk();
    }

    public function test_home_shows_dynamic_content_and_money(): void
    {
        $course = $this->course();
        $this->get('/')
            ->assertSeeText(Setting::get('hero.title'))
            ->assertSee('Enroll Now')
            ->assertSee('View Course Curriculum')
            ->assertSee('৳2,500')
            ->assertSee(route('checkout.show', $course), false)
            ->assertSee($course->modules()->first()->title)
            ->assertSee(Setting::get('contact.address'))
            ->assertSee(Setting::get('contact.email'))
            ->assertDontSee('New York')
            ->assertSee('FAQPage', false)
            ->assertSee('Free vs Premium');
    }

    public function test_settings_edits_show_up(): void
    {
        Setting::set('contact.phone', '+8801999999999');
        Setting::set('contact.hours', 'Sat-Thu 10am-6pm');
        Setting::set('stats.students', '777+');
        $this->get('/')->assertSee('+8801999999999')->assertSee('Sat-Thu 10am-6pm')->assertSee('777+');
    }

    public function test_comparison_table_uses_limit_settings(): void
    {
        Setting::set('quiz.free_user_attempts_per_quiz', 7);
        $this->get('/')->assertSee('7 attempts with a free account');
    }

    public function test_offer_text_hidden_when_discount_inactive(): void
    {
        $this->get('/')->assertSee(Setting::get('offer.text'));
        $this->course()->update(['discount_price' => null]);
        $this->get('/')->assertDontSee(Setting::get('offer.text'));
    }

    public function test_discount_end_date_is_shown(): void
    {
        $this->course()->update(['discount_ends_at' => now()->addDays(5)]);
        $this->get('/')->assertSee('Offer ends '.now()->addDays(5)->format('j F Y'));
    }

    public function test_unpublished_content_is_hidden(): void
    {
        $course = $this->course();
        $faq = Faq::factory()->create(['question' => 'Hidden faq question', 'is_published' => false]);
        Testimonial::factory()->create(['name' => 'Hidden Person', 'quote' => 'secret quote', 'is_published' => false, 'is_sample' => false]);
        Testimonial::factory()->create(['name' => 'Sample Person', 'quote' => 'sample quote', 'is_published' => true, 'is_sample' => true]);
        Testimonial::factory()->create(['name' => 'Real Person', 'quote' => 'real quote', 'is_published' => true, 'is_sample' => false]);
        $quiz = Quiz::query()->where('access', 'free')->firstOrFail();
        $quiz->update(['is_published' => false, 'title' => 'Unpublished Free Quiz']);

        $this->get('/')
            ->assertDontSee('Hidden faq question')
            ->assertDontSee('secret quote')
            ->assertDontSee('sample quote')
            ->assertSee('real quote')
            ->assertDontSee('Unpublished Free Quiz');

        $course->update(['is_published' => false]);
        $this->get('/courses/'.$course->slug)->assertNotFound();
        $this->get('/courses')->assertDontSee($course->title);
    }

    public function test_sample_testimonials_are_labelled_in_local(): void
    {
        $this->app['env'] = 'local';
        Testimonial::factory()->create(['quote' => 'sample quote', 'is_published' => true, 'is_sample' => true]);
        $this->get('/')->assertSee('Sample testimonial');
    }

    public function test_free_quizzes_listed_with_start_forms_and_premium_not_listed(): void
    {
        $free = Quiz::query()->where('access', 'free')->where('is_published', true)->firstOrFail();
        $premium = Quiz::query()->where('access', 'premium')->firstOrFail();

        $this->get('/')->assertSee(route('quizzes.start', $free), false)
            ->assertDontSee(route('quizzes.start', $premium), false);
    }

    public function test_guest_and_free_user_see_enroll_cta(): void
    {
        $this->get('/')->assertSee('Enroll Now');
        $this->actingAs(User::where('email', 'student@winupacademy.test')->firstOrFail())
            ->get('/')->assertSee('Enroll Now')->assertDontSee('Go to course');
    }

    public function test_premium_owner_sees_go_to_course(): void
    {
        $this->actingAs(User::where('email', 'premium@winupacademy.test')->firstOrFail())
            ->get('/')
            ->assertSee('Go to course')
            ->assertSee(route('dashboard.course', $this->course()), false)
            ->assertDontSee('Enroll Now');
    }

    public function test_contact_form_stores_message(): void
    {
        $this->post('/contact', ['name' => 'Rafi', 'email' => 'rafi@example.com', 'message' => 'Hello, I have a question about the course.'])
            ->assertRedirect(route('contact'))->assertSessionHas('success');
        $this->assertDatabaseHas('contact_messages', ['email' => 'rafi@example.com', 'name' => 'Rafi']);
    }

    public function test_contact_form_validation(): void
    {
        $this->post('/contact', ['name' => '', 'email' => 'nope', 'message' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'message']);
        $this->post('/contact', ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'A long enough message here.', 'website' => 'http://spam'])
            ->assertSessionHasErrors('website');
        $this->assertSame(0, DB::table('contact_messages')->count());
    }

    public function test_contact_form_is_throttled(): void
    {
        $payload = ['name' => 'Rafi', 'email' => 'rafi@example.com', 'message' => 'Hello, I have a question about the course.'];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', $payload)->assertRedirect();
        }
        $this->post('/contact', $payload)->assertStatus(429);
        $this->assertSame(5, DB::table('contact_messages')->count());
    }

    public function test_legal_pages_show_draft_banner_until_reviewed(): void
    {
        $this->get('/terms')->assertSee('draft');
        Setting::set('legal.reviewed', true);
        $this->get('/terms')->assertDontSee('has not yet been reviewed');
        Setting::set('legal.terms.body', "## Custom terms\n\nOwner wrote this <script>alert(1)</script>");
        $this->get('/terms')->assertSee('Custom terms')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_seo_endpoints(): void
    {
        $course = $this->course();
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('courses.show', $course), false)->assertSee('<urlset', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'), false)->assertSee('Disallow: /admin', false);
        $this->get('/')->assertSee('og:title', false)->assertSee('rel="canonical"', false);
    }

    public function test_custom_404_page(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found');
    }
}
