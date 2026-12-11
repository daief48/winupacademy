<?php

namespace Tests\Feature\Admin;

use App\Models\AnswerOption;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

class AccessControlTest extends AdminTestCase
{
    /** @return list<Route> */
    private function adminRoutes(): array
    {
        return collect(RouteFacade::getRoutes()->getRoutes())->filter(fn (Route $r) => str_starts_with((string) $r->getName(), 'admin.'))->values()->all();
    }

    private function parameters(): array
    {
        $course = Course::factory()->create();
        $module = Module::factory()->create(['course_id' => $course->id]);
        $quiz = Quiz::factory()->create(['course_id' => $course->id]);
        $question = Question::factory()->withOptions()->create(['quiz_id' => $quiz->id]);
        $order = Order::factory()->create(['course_id' => $course->id]);
        $student = User::factory()->create();

        return [
            'course' => $course->id, 'module' => $module->id, 'lesson' => Lesson::factory()->create(['module_id' => $module->id])->id,
            'quiz' => $quiz->id, 'question' => $question->id, 'user' => $student->id, 'order' => $order->id,
            'payment' => Payment::factory()->create(['order_id' => $order->id])->id, 'coupon' => Coupon::factory()->create()->id,
            'faq' => Faq::factory()->create()->id, 'contact_message' => \App\Models\ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'message' => 'Hi'])->id, 'testimonial' => Testimonial::factory()->create()->id,
            'enrollment' => Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id])->id,
            'attempt' => QuizAttempt::factory()->create(['quiz_id' => $quiz->id])->uuid,
        ];
    }

    private function uriFor(Route $route, array $params): string
    {
        return '/'.ltrim(preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $params[$m[1]] ?? 1, $route->uri()), '/');
    }

    public function test_admin_routes_exist(): void
    {
        $this->assertGreaterThan(70, count($this->adminRoutes()));
    }

    public function test_guests_are_redirected_to_login_on_every_admin_route(): void
    {
        $params = $this->parameters();
        foreach ($this->adminRoutes() as $route) {
            $method = collect($route->methods())->first(fn ($m) => ! in_array($m, ['HEAD'], true));
            $response = $this->call($method, $this->uriFor($route, $params));
            $this->assertSame(302, $response->getStatusCode(), "Guest {$method} {$route->uri()}");
            $this->assertStringContainsString('/login', (string) $response->headers->get('Location'), "Guest {$route->uri()}");
        }
    }

    public function test_students_and_premium_users_get_403_on_every_admin_route(): void
    {
        $params = $this->parameters();
        $users = ['student' => User::factory()->create(), 'premium' => $this->premiumUser(), 'inactive admin' => User::factory()->admin()->inactive()->create()];

        foreach ($users as $label => $user) {
            foreach ($this->adminRoutes() as $route) {
                $method = collect($route->methods())->first(fn ($m) => $m !== 'HEAD');
                $response = $this->actingAs($user)->call($method, $this->uriFor($route, $params));
                $this->assertContains($response->getStatusCode(), [403, 302], "{$label} {$method} {$route->uri()}");
                $this->assertNotSame(200, $response->getStatusCode(), "{$label} {$route->uri()}");
                // Inactive users are signed out by the `active` middleware (redirect); active ones must be 403.
                if ($user->is_active) {
                    $this->assertSame(403, $response->getStatusCode(), "{$label} {$method} {$route->uri()}");
                }
            }
        }
    }

    public function test_every_admin_get_page_renders_for_an_admin(): void
    {
        $params = $this->parameters();
        AnswerOption::query()->count(); // touch the table so seeding is obvious in failures

        foreach ($this->adminRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $response = $this->asAdmin()->get($this->uriFor($route, $params));
            $this->assertSame(200, $response->getStatusCode(), "Admin GET {$route->uri()}");
        }
    }
}
