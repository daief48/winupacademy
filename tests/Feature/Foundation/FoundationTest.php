<?php

namespace Tests\Feature\Foundation;

use App\Enums\UserRole;
use App\Models\AnswerOption;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\AccessService;
use App\Support\GuestToken;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    /** The route-name contract documented in docs/ARCHITECTURE.md. Do not remove names; agents link to them. */
    private const ROUTE_NAMES = [
        'home', 'courses.index', 'courses.show', 'about', 'faq', 'contact', 'privacy', 'terms', 'refund-policy',
        'register', 'register.store', 'login', 'login.store', 'logout', 'password.request', 'password.email',
        'password.reset', 'password.store', 'verification.notice', 'verification.verify', 'verification.send',
        'dashboard', 'dashboard.courses', 'dashboard.course', 'dashboard.history', 'dashboard.analytics',
        'dashboard.orders', 'profile.edit', 'profile.update', 'profile.password.update', 'lessons.show', 'lessons.complete',
        'quizzes.index', 'quizzes.show', 'quizzes.leaderboard', 'quizzes.start', 'attempts.show', 'attempts.answer',
        'attempts.submit', 'attempts.result', 'attempts.review',
        'checkout.show', 'checkout.coupon', 'checkout.store', 'orders.show', 'orders.receipt', 'orders.pay', 'orders.cancel',
        'orders.manual.show', 'orders.manual.store', 'payment.sandbox.show', 'payment.sandbox.complete',
        'payment.bkash.callback', 'payment.nagad.callback', 'payment.sslcommerz.success', 'payment.sslcommerz.fail',
        'payment.sslcommerz.cancel', 'payment.sslcommerz.ipn',
        'admin.dashboard', 'admin.courses.index', 'admin.courses.create', 'admin.courses.store', 'admin.courses.edit',
        'admin.courses.update', 'admin.courses.destroy', 'admin.courses.modules.index', 'admin.courses.modules.create',
        'admin.courses.modules.store', 'admin.modules.edit', 'admin.modules.update', 'admin.modules.destroy',
        'admin.modules.lessons.index', 'admin.modules.lessons.create', 'admin.modules.lessons.store',
        'admin.lessons.edit', 'admin.lessons.update', 'admin.lessons.destroy',
        'admin.quizzes.index', 'admin.quizzes.create', 'admin.quizzes.store', 'admin.quizzes.edit', 'admin.quizzes.update',
        'admin.quizzes.destroy', 'admin.quizzes.questions.index', 'admin.quizzes.questions.create',
        'admin.quizzes.questions.store', 'admin.questions.edit', 'admin.questions.update', 'admin.questions.destroy',
        'admin.users.index', 'admin.users.show', 'admin.users.edit', 'admin.users.update', 'admin.users.active',
        'admin.users.enrollments.store', 'admin.enrollments.destroy', 'admin.orders.index', 'admin.orders.show',
        'admin.orders.refund', 'admin.payments.index', 'admin.payments.show', 'admin.payments.approve',
        'admin.payments.reject', 'admin.coupons.index', 'admin.coupons.create', 'admin.coupons.store',
        'admin.coupons.edit', 'admin.coupons.update', 'admin.coupons.destroy', 'admin.testimonials.index',
        'admin.testimonials.create', 'admin.testimonials.store', 'admin.testimonials.edit', 'admin.testimonials.update',
        'admin.testimonials.destroy', 'admin.faqs.index', 'admin.faqs.create', 'admin.faqs.store', 'admin.faqs.edit',
        'admin.faqs.update', 'admin.faqs.destroy', 'admin.landing.index', 'admin.landing.update',
        'admin.settings.edit', 'admin.settings.update',
        'admin.attempts.index', 'admin.attempts.show', 'admin.analytics',
    ];

    public function test_every_contract_route_name_exists(): void
    {
        foreach (self::ROUTE_NAMES as $name) {
            $this->assertTrue(Route::has($name), "Missing route name: {$name}");
        }
    }

    public function test_every_parameterless_get_page_renders_without_a_server_error_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods()) || str_contains($route->uri(), '{') || $route->uri() === 'up') {
                continue;
            }
            $response = $this->actingAs($admin)->get('/'.$route->uri());
            $this->assertLessThan(500, $response->status(), "GET /{$route->uri()} returned {$response->status()}");
            $checked++;
        }

        $this->assertGreaterThan(20, $checked);
    }

    public function test_layouts_render_for_each_audience(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Log in')->assertSee('Learn. Certify. Grow.', false);

        $student = User::factory()->create();
        $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertSee('Free account');

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()->assertSee('Settings');
    }

    public function test_admin_area_requires_an_active_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
        // A disabled (but authenticated) admin is signed out by EnsureUserIsActive, which sends every
        // disabled account to the student login — not the guest redirect, so not admin.login.
        $this->actingAs(User::factory()->admin()->inactive()->create())->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_disabled_accounts_are_signed_out_on_the_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('home'))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sensitive_fields_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'secret123', 'role' => 'admin', 'is_active' => false]);

        $this->assertSame(UserRole::Student, $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);

        foreach ([Order::class, QuizAttempt::class] as $model) {
            try {
                $model::create(['status' => 'paid']);
                $this->fail("$model accepted mass assignment");
            } catch (MassAssignmentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_answer_keys_are_hidden_from_serialisation(): void
    {
        $question = Question::factory()->withOptions()->create();
        $array = $question->load('options')->toArray();

        $this->assertArrayNotHasKey('explanation', $array);
        $this->assertArrayNotHasKey('is_correct', $array['options'][0]);
        $this->assertTrue(AnswerOption::where('question_id', $question->id)->where('is_correct', true)->exists());
    }

    public function test_settings_are_cached_and_refreshed_on_write(): void
    {
        $this->assertSame('fallback', Setting::get('nope', 'fallback'));

        Setting::set('stats.students', '500+');
        $this->assertSame('500+', Setting::get('stats.students'));

        Setting::set('stats.students', '600+');
        $this->assertSame('600+', Setting::get('stats.students'));

        Setting::set('partners', [['name' => 'NSDA']]);
        $this->assertSame('NSDA', Setting::get('partners')[0]['name']);
    }

    public function test_seeders_load_real_and_demo_data_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('+8801752218153', Setting::get('contact.phone'));
        $this->assertSame('01XXXXXXXXX', Setting::get('payment.manual.bkash_number'));
        $this->assertNotSame(Setting::get('contact.phone'), Setting::get('payment.manual.nagad_number'));
        $this->assertSame(1, Course::count());
        $this->assertSame(6, Quiz::count());
        $this->assertSame(2, Quiz::where('access', 'free')->count());
        $this->assertSame(1, Quiz::where('type', 'mock')->where('negative_mark', '>', 0)->count());
        $this->assertSame(1, Coupon::where('code', 'WINUP10')->count());
        $this->assertTrue(User::where('email', 'admin@winupacademy.test')->first()->isAdmin());
        $this->assertTrue(app(AccessService::class)->hasPremium(
            User::where('email', 'premium@winupacademy.test')->first(), Course::first()));
        $this->assertFalse(app(AccessService::class)->hasPremium(
            User::where('email', 'student@winupacademy.test')->first(), Course::first()));

        foreach (Quiz::with('questions.options')->get() as $quiz) {
            $this->assertGreaterThanOrEqual(10, $quiz->questions->count(), $quiz->slug);
            foreach ($quiz->questions as $q) {
                $correct = $q->options->where('is_correct', true)->count();
                $this->assertTrue($q->type->value === 'multiple' ? $correct >= 2 : $correct === 1, "{$quiz->slug}: {$q->text}");
            }
        }
    }

    public function test_sample_testimonials_never_show_outside_local(): void
    {
        Testimonial::factory()->create(['is_published' => true]);
        $this->assertSame(0, Testimonial::visible()->count(), 'APP_ENV=testing');

        $this->app['env'] = 'local';
        $this->assertSame(1, Testimonial::visible()->count());
    }

    public function test_make_admin_command_creates_and_promotes(): void
    {
        $this->artisan('app:make-admin', ['email' => 'Boss@Example.com', '--name' => 'Boss', '--password' => 'longpassword1'])
            ->expectsOutputToContain('is now an active admin')->assertSuccessful();

        $boss = User::where('email', 'boss@example.com')->first();
        $this->assertTrue($boss->isAdmin());
        $this->assertNotNull($boss->email_verified_at);

        $student = User::factory()->create();
        $this->artisan('app:make-admin', ['email' => $student->email])->assertSuccessful();
        $this->assertTrue($student->fresh()->isAdmin());

        $this->artisan('app:make-admin', ['email' => 'short@example.com', '--name' => 'S', '--password' => 'abc'])->assertFailed();
    }

    public function test_logging_in_claims_guest_quiz_attempts(): void
    {
        $quiz = Quiz::factory()->free()->create();
        $token = str_repeat('a', 40);
        $attempt = QuizAttempt::forceCreate(['quiz_id' => $quiz->id, 'guest_token' => $token]);
        $user = User::factory()->create();

        request()->cookies->set(GuestToken::COOKIE, $token);
        Auth::login($user);

        $this->assertSame($user->id, $attempt->fresh()->user_id);
    }
}
