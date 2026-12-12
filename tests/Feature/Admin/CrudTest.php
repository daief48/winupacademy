<?php

namespace Tests\Feature\Admin;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\Faq;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Order;
use App\Models\Quiz;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CrudTest extends AdminTestCase
{
    public function test_course_create_update_and_validation(): void
    {
        $this->asAdmin()->post(route('admin.courses.store'), ['title' => '', 'price' => 'abc'])->assertSessionHasErrors(['title', 'price']);

        $this->asAdmin()->post(route('admin.courses.store'), [
            'title' => 'New Course', 'price' => '5000', 'discount_price' => '2500', 'discount_ends_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'outcomes_text' => "One\n\nTwo", 'benefits_text' => 'Lifetime', 'is_published' => '1',
        ])->assertRedirect();

        $course = Course::where('title', 'New Course')->firstOrFail();
        $this->assertSame('new-course', $course->slug);
        $this->assertSame(['One', 'Two'], $course->outcomes);
        $this->assertTrue($course->is_published);
        $this->assertSame('2500.00', $course->discount_price);

        $this->asAdmin()->put(route('admin.courses.update', $course), ['title' => 'Renamed', 'price' => '4000', 'discount_price' => '4500'])
            ->assertSessionHasErrors('discount_price');

        $this->asAdmin()->put(route('admin.courses.update', $course), ['title' => 'Renamed', 'price' => '4000'])->assertRedirect();
        $this->assertFalse($course->fresh()->is_published); // unchecked box unpublishes
        $this->assertNull($course->fresh()->discount_price);
    }

    public function test_course_with_orders_cannot_be_deleted_but_empty_one_can(): void
    {
        $used = Course::factory()->create();
        Order::factory()->create(['course_id' => $used->id]);
        $this->asAdmin()->delete(route('admin.courses.destroy', $used))->assertSessionHas('error');
        $this->assertModelExists($used);

        $empty = Course::factory()->create();
        $this->asAdmin()->delete(route('admin.courses.destroy', $empty))->assertSessionHas('success');
        $this->assertModelMissing($empty);
    }

    public function test_thumbnail_upload_accepts_images_and_rejects_svg(): void
    {
        Storage::fake('public');
        $payload = ['title' => 'Pic', 'price' => '100'];

        $this->asAdmin()->post(route('admin.courses.store'), $payload + ['thumbnail' => UploadedFile::fake()->create('evil.svg', 5, 'image/svg+xml')])
            ->assertSessionHasErrors('thumbnail');
        $this->asAdmin()->post(route('admin.courses.store'), $payload + ['thumbnail' => UploadedFile::fake()->create('big.png', 4000, 'image/png')])
            ->assertSessionHasErrors('thumbnail');
        $this->asAdmin()->post(route('admin.courses.store'), $payload + ['thumbnail' => UploadedFile::fake()->image('../../x.png', 100, 100)])->assertRedirect();

        $path = Course::where('title', 'Pic')->firstOrFail()->thumbnail;
        $this->assertMatchesRegularExpression('#^storage/uploads/courses/[A-Za-z0-9]{40}\.png$#', $path);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $path));
    }

    public function test_module_and_lesson_crud_with_ordering(): void
    {
        $course = Course::factory()->create();
        $this->asAdmin()->post(route('admin.courses.modules.store', $course), ['title' => 'M1'])->assertRedirect();
        $module = Module::firstOrFail();
        $this->asAdmin()->post(route('admin.courses.modules.store', $course), [])->assertSessionHasErrors('title');

        $this->asAdmin()->post(route('admin.modules.lessons.store', $module), ['title' => 'L1', 'is_preview' => '1', 'video_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('video_url');
        $this->asAdmin()->post(route('admin.modules.lessons.store', $module), ['title' => 'L1', 'is_preview' => '1', 'video_url' => 'https://example.com/v'])->assertRedirect();
        $this->asAdmin()->post(route('admin.modules.lessons.store', $module), ['title' => 'L2'])->assertRedirect();
        [$l1, $l2] = Lesson::orderBy('id')->get()->all();
        $this->assertTrue($l1->is_preview);
        $this->assertFalse($l2->is_preview);

        $this->asAdmin()->patch(route('admin.modules.lessons.reorder', $module), ['order' => [$l1->id => 5, $l2->id => 1]])->assertRedirect();
        $this->assertSame([$l2->id, $l1->id], $module->lessons()->pluck('id')->all());

        $this->asAdmin()->delete(route('admin.lessons.destroy', $l1))->assertRedirect();
        $this->assertModelMissing($l1);
        $this->asAdmin()->delete(route('admin.modules.destroy', $module))->assertRedirect();
        $this->assertModelMissing($module);
    }

    public function test_quiz_create_validates_and_soft_deletes(): void
    {
        $course = Course::factory()->create();
        $this->asAdmin()->post(route('admin.quizzes.store'), ['course_id' => $course->id, 'title' => 'Q', 'type' => 'bogus', 'access' => 'free', 'pass_mark' => 150, 'negative_mark' => 0])
            ->assertSessionHasErrors(['type', 'pass_mark']);

        $this->asAdmin()->post(route('admin.quizzes.store'), [
            'course_id' => $course->id, 'title' => 'Mock One', 'type' => 'mock', 'access' => 'premium', 'duration_minutes' => 30,
            'pass_mark' => 60, 'negative_mark' => 0.25, 'max_attempts' => 3, 'question_limit' => 10, 'randomize_questions' => '1', 'leaderboard_enabled' => '1',
        ])->assertRedirect();

        $quiz = Quiz::where('title', 'Mock One')->firstOrFail();
        $this->assertSame('mock-one', $quiz->slug);
        $this->assertTrue($quiz->randomize_questions);
        $this->assertFalse($quiz->randomize_options);
        $this->assertFalse($quiz->is_published);

        $otherModule = Module::factory()->create();
        $this->asAdmin()->put(route('admin.quizzes.update', $quiz), [
            'course_id' => $course->id, 'module_id' => $otherModule->id, 'title' => 'Mock One', 'type' => 'mock', 'access' => 'premium', 'pass_mark' => 60, 'negative_mark' => 0,
        ])->assertSessionHasErrors('module_id');

        $this->asAdmin()->delete(route('admin.quizzes.destroy', $quiz))->assertRedirect();
        $this->assertSoftDeleted($quiz);
    }

    public function test_coupon_crud_and_validation(): void
    {
        $this->asAdmin()->post(route('admin.coupons.store'), ['code' => 'bad code!', 'type' => 'percent', 'value' => 150])->assertSessionHasErrors(['code']);
        $this->asAdmin()->post(route('admin.coupons.store'), ['code' => 'save10', 'type' => 'percent', 'value' => 150])->assertSessionHasErrors('value');
        $this->asAdmin()->post(route('admin.coupons.store'), ['code' => 'save10', 'type' => 'percent', 'value' => 10, 'is_active' => '1', 'usage_limit' => 5])->assertRedirect();

        $coupon = Coupon::firstOrFail();
        $this->assertSame('SAVE10', $coupon->code);
        $this->asAdmin()->post(route('admin.coupons.store'), ['code' => 'Save10', 'type' => 'fixed', 'value' => 10])->assertSessionHasErrors('code');
        $this->asAdmin()->put(route('admin.coupons.update', $coupon), ['code' => 'SAVE10', 'type' => 'percent', 'value' => 20, 'expires_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertRedirect();
        $this->assertFalse($coupon->fresh()->is_active);
        $this->assertSame('20.00', $coupon->fresh()->value);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_faq_and_testimonial_crud(): void
    {
        $this->asAdmin()->post(route('admin.faqs.store'), ['question' => '', 'answer' => ''])->assertSessionHasErrors(['question', 'answer']);
        $this->asAdmin()->post(route('admin.faqs.store'), ['question' => 'Q?', 'answer' => '<script>alert(1)</script>', 'is_published' => '1'])->assertRedirect();
        $faq = Faq::firstOrFail();
        $this->asAdmin()->get(route('admin.faqs.index'))->assertDontSee('<script>alert(1)</script>', false);
        $this->asAdmin()->delete(route('admin.faqs.destroy', $faq))->assertRedirect();
        $this->assertModelMissing($faq);

        $this->asAdmin()->post(route('admin.testimonials.store'), ['name' => 'Rina', 'quote' => 'Great', 'rating' => 9])->assertSessionHasErrors('rating');
        $this->asAdmin()->post(route('admin.testimonials.store'), ['name' => 'Rina', 'quote' => 'Great', 'rating' => 5, 'is_published' => '1'])->assertRedirect();
        $this->assertTrue(Testimonial::firstWhere('name', 'Rina')->is_published);
    }

    public function test_settings_update_validates_and_saves_only_known_keys(): void
    {
        $this->asAdmin()->put(route('admin.settings.update'), ['quiz__guest_attempts_per_quiz' => 'x', 'quiz__guest_quiz_limit' => 3, 'quiz__free_user_attempts_per_quiz' => 3])
            ->assertSessionHasErrors('quiz__guest_attempts_per_quiz');

        $this->asAdmin()->put(route('admin.settings.update'), [
            'site__name' => 'Winup Academy', 'contact__phone' => '01711223344', 'payment__manual__bkash_number' => '01711223344',
            'quiz__guest_attempts_per_quiz' => 2, 'quiz__guest_quiz_limit' => 4, 'quiz__free_user_attempts_per_quiz' => 5,
            'evil__key' => 'x', 'social__facebook' => 'https://facebook.com/winup',
        ])->assertRedirect();

        $this->assertSame(2, Setting::get('quiz.guest_attempts_per_quiz'));
        $this->assertSame('01711223344', Setting::get('payment.manual.bkash_number'));
        $this->assertSame('Winup Academy', Setting::get('site.name'));
        $this->assertNull(Setting::get('evil.key'));

        $this->asAdmin()->put(route('admin.settings.update'), [
            'quiz__guest_attempts_per_quiz' => 1, 'quiz__guest_quiz_limit' => 3, 'quiz__free_user_attempts_per_quiz' => 3, 'social__facebook' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('social__facebook');
    }

    public function test_landing_studio_saves_panels_and_validates(): void
    {
        // Offer panel: toggle + text save together.
        $this->asAdmin()->put(route('admin.landing.update'), ['panel' => 'offer', 'offer__enabled' => '1', 'offer__text' => 'Eid offer'])
            ->assertRedirect();
        $this->assertTrue(Setting::get('offer.enabled'));
        $this->assertSame('Eid offer', Setting::get('offer.text'));

        // Metrics panel: stats + partners parse into structured arrays.
        $this->asAdmin()->put(route('admin.landing.update'), [
            'panel' => 'metrics', 'stats__students' => '500+', 'stats__graduates' => '', 'stats__years' => '',
            'partners' => "NSDA | images/partners/nsda.png\nBTEB | images/partners/bteb.png",
        ])->assertRedirect();
        $this->assertSame('500+', Setting::get('stats.students'));
        $this->assertSame([['name' => 'NSDA', 'logo' => 'images/partners/nsda.png'], ['name' => 'BTEB', 'logo' => 'images/partners/bteb.png']], Setting::get('partners'));

        // About panel: stat-card lines parse to label/value pairs (tokens kept verbatim).
        $this->asAdmin()->put(route('admin.landing.update'), [
            'panel' => 'about', 'about__show' => '1', 'about__title' => 'CBT&A Level 4',
            'about__stats' => "Modules | {modules}\nLessons | {lessons}",
        ])->assertRedirect();
        $this->assertSame('CBT&A Level 4', Setting::get('about.title'));
        $this->assertSame([['label' => 'Modules', 'value' => '{modules}'], ['label' => 'Lessons', 'value' => '{lessons}']], Setting::get('about.stats'));

        // A settings-only key cannot be written through the landing endpoint.
        $this->asAdmin()->put(route('admin.landing.update'), ['panel' => 'offer', 'offer__enabled' => '1', 'offer__text' => 'X', 'quiz__guest_quiz_limit' => 999])
            ->assertRedirect();
        $this->assertNull(Setting::get('quiz.guest_quiz_limit'));

        // Partner path traversal is rejected; unknown panel 404s.
        $this->asAdmin()->put(route('admin.landing.update'), ['panel' => 'metrics', 'partners' => 'X | ../../etc/passwd'])
            ->assertSessionHasErrors('partners');
        $this->asAdmin()->put(route('admin.landing.update'), ['panel' => 'does-not-exist'])->assertNotFound();
    }

    public function test_pricing_update(): void
    {
        $course = Course::factory()->create(['price' => 5000]);
        $this->asAdmin()->patch(route('admin.pricing.update', $course), ['price' => 5000, 'discount_price' => 2500])->assertRedirect();
        $this->assertSame('2500.00', $course->fresh()->discount_price);
        $this->asAdmin()->patch(route('admin.pricing.update', $course), ['price' => 5000, 'discount_price' => 6000])->assertSessionHasErrors('discount_price');
    }

    public function test_activity_is_logged(): void
    {
        $this->asAdmin()->post(route('admin.faqs.store'), ['question' => 'Q?', 'answer' => 'A', 'is_published' => '1']);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'faq.created', 'user_id' => $this->admin->id]);
        $this->asAdmin()->get(route('admin.activity.index'))->assertOk()->assertSee('faq.created');
    }
}
