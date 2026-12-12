# Winup Academy: architecture and agent contract

Laravel 12, PHP 8.2 (XAMPP, **no ext-intl**), MySQL/MariaDB, Blade + Tailwind v4 + Alpine.js, Vite.
This file is the contract for the five agents working in parallel. Read sections 1, 2 and 11 before writing any code.

* A: public landing site  * B: auth, student dashboard, profile, lessons  * C: quiz engine  * D: payments  * E: admin panel

## 0. Rules for parallel work (read first)

1. **Only edit files you own** (section 11). Everything else is frozen foundation. If you need a change to a frozen file,
   do not edit it: write the request into `docs/requests/<your letter>.md` (you own that file) and work around it.
2. **Do NOT run `npm run build`, `npm install`, `composer require/update`, `php artisan migrate:fresh`, `migrate:rollback`,
   `db:wipe`, `config:cache` or `route:cache`.** The MySQL database `winupacademy` and `public/build` are shared; a parallel
   rebuild or wipe breaks everyone. The integration step (after all agents finish) runs `npm run build` once.
3. **Tests run on sqlite in-memory** (`phpunit.xml`), never on MySQL. `tests/TestCase.php` aborts if the default DB is not
   sqlite and calls `withoutVite()`, so you do not need a build to test. Use `RefreshDatabase` in feature tests.
   Run only your own tests: `php artisan test tests/Feature/Quiz`.
4. `npm run dev` is not allowed either (it writes `public/hot` and breaks the shared build). For manual browsing use
   `php -S 127.0.0.1:<port> -t public` on a private port (8780 to 8789; **8765 is already used by another project and 80/8000
   are taken**), stop it when done. Tailwind classes you add are only styled after the final build; the page will look
   unstyled for new utilities until then. That is expected.
5. Do not `git commit`, `git stash`, `git reset` or `git checkout` in the shared working tree. The integrator commits.
   Run `vendor/bin/pint <your files>` only on your own files.
6. **No schema changes.** If a column is really missing, create a new migration named
   `database/migrations/2026_02_<letter>1_000000_<what>.php` (own prefix, additive only, never edit existing migrations),
   and tell the integrator in your final report. Seeds are frozen too; seed extra demo data only in your tests/factories.
7. Use the shared services; never re-implement access, price or fulfilment logic (section 3).

## 1. Environment

* `.env`: MySQL `winupacademy` @ 127.0.0.1:3306, user `root`, empty password. `APP_URL=http://127.0.0.1:8765`,
  `APP_TIMEZONE=Asia/Dhaka`, `MAIL_MAILER=log` (mails land in `storage/logs/laravel.log`), `QUEUE_CONNECTION=sync`,
  `CACHE_STORE=database`, `SESSION_DRIVER=database`.
* Demo accounts (seeded only when `APP_ENV` is `local` or `testing`; password `password`):
  `admin@winupacademy.test`, `student@winupacademy.test` (free), `premium@winupacademy.test` (enrolled in the demo course).
* Production admin: `php artisan app:make-admin you@example.com --name="Name"` (prompts for the password; also promotes an existing user).
* No ext-intl: **never use `Illuminate\Support\Number`**; use `App\Support\Money`.
* Money is stored as `decimal(10,2)` (BDT). Do arithmetic in integer paisa (`Money::toPaisa()`), never floats.

## 2. Schema summary

| Table | Key columns / notes |
|---|---|
| `users` | name, email (unique), phone, `role` (`admin`\|`student`, cast `UserRole`), `is_active`, email_verified_at, password. `role`/`is_active` are **not mass-assignable**. Implements `MustVerifyEmail`. |
| `courses` | slug (unique), title, subtitle, description, price, discount_price, discount_ends_at, thumbnail, outcomes (json array), benefits (json array), is_published |
| `modules` | course_id, title, description, sort |
| `lessons` | module_id, title, summary, content (**Markdown**; render with `Str::markdown($c, ['html_input' => 'strip', 'allow_unsafe_links' => false])`), video_url, duration_minutes, is_preview, sort |
| `enrollments` | user_id, course_id, order_id?, status (`active`\|`revoked`), enrolled_at, revoked_at. **unique (user_id, course_id)** |
| `coupons` | code (unique, stored UPPERCASE), type (`percent`\|`fixed`), value, course_id?, min_amount?, max_discount?, usage_limit?, per_user_limit?, used_count, starts_at?, expires_at?, is_active |
| `orders` | order_number (unique, `WU-yymmdd-XXXXXXXX`), user_id, course_id, coupon_id?, coupon_code, subtotal, discount, total, currency, status (`pending`\|`paid`\|`failed`\|`cancelled`\|`review`\|`refunded`), paid_at, refunded_at, coupon_counted_at (exactly-once coupon guard), admin_note |
| `payments` | order_id, gateway (`PaymentGateway`), status (`initiated`\|`pending`\|`success`\|`failed`\|`cancelled`\|`review`), amount, currency, gateway_payment_id?, transaction_id?, sender_number?, payload (json, hidden from serialisation), failure_reason, verified_at, verified_by. **unique (gateway, transaction_id)** and **unique (gateway, gateway_payment_id)**; empty strings are normalised to NULL by the model |
| `quizzes` | course_id, module_id?, slug (unique), title, description, type (`practice`\|`mock`), access (`free`\|`premium`), duration_minutes? (null = untimed), pass_mark (percent), negative_mark (marks deducted per wrong answer), randomize_questions, randomize_options, max_attempts?, question_limit?, leaderboard_enabled, is_published, sort. **Soft deletes** |
| `questions` | quiz_id, type (`single`\|`multiple`\|`true_false`), text, explanation (hidden from serialisation), marks, topic, is_active, sort. **Soft deletes** |
| `answer_options` | question_id, text, is_correct (hidden from serialisation), sort. **Soft deletes** |
| `quiz_attempts` | uuid (route key), quiz_id, user_id? , guest_token? (hidden), status (`in_progress`\|`submitted`\|`expired`), question_order (json, see 7), started_at, expires_at?, submitted_at?, score, max_score, correct_count, wrong_count, skipped_count, percentage, passed. All server-controlled (not fillable) |
| `quiz_responses` | quiz_attempt_id, question_id, selected_option_ids (json int array), is_correct?, marks_awarded?, answered_at. **unique (quiz_attempt_id, question_id)** |
| `user_progress` | user_id, lesson_id, completed_at. unique (user_id, lesson_id). Create via `$user->progress()->updateOrCreate(['lesson_id' => $id], ['completed_at' => now()])` |
| `testimonials` | name, role, quote, rating, avatar, is_sample, is_published, sort. Public pages must use `Testimonial::visible()` (hides sample rows unless `APP_ENV=local`) |
| `faqs` | question, answer, is_published, sort. Use `Faq::visible()` |
| `settings` | key (pk), value (json). Use `Setting::get/set` (section 9) |

Questions/options are **soft-deleted** so past attempts stay reviewable: in admin, edit options in place; deleting a question or
option soft-deletes it; history/review views must load them with `withTrashed()`.

Enums live in `App\Enums` (all string-backed with `label()`): `UserRole`, `EnrollmentStatus`, `OrderStatus`, `PaymentStatus`,
`PaymentGateway` (`bkash`, `nagad`, `sslcommerz`, `manual_bkash`, `manual_nagad`, `sandbox`, `free`), `CouponType`,
`QuizType`, `QuizAccess`, `QuestionType`, `AttemptStatus`.

### Mass assignment policy

* Content models (Course, Module, Lesson, Coupon (not `used_count`), Quiz, Question, AnswerOption, Testimonial, Faq, Setting) have
  explicit `$fillable`; admin controllers must still validate via Form Requests and `$request->validated()` (never `all()`).
* **Server-controlled models have empty `$fillable`**: `Order`, `Payment`, `Enrollment`, `QuizAttempt`, `QuizResponse`.
  Create/update them in trusted code with `forceCreate([...])` / `forceFill([...])->save()` using server-computed values.
* `User`: only name, email, phone, password are fillable. Set role/is_active with `forceFill`.

## 3. Domain services (MUST be used)

### `App\Services\AccessService`
```php
hasPremium(?User $user, Course $course): bool            // active user + active enrollment; active admins = true
hasAnyPremium(?User $user): bool                          // badge only, never to gate content
canViewQuiz(?User $user, Quiz $quiz): bool                // published quiz+course, free or premium; admins always
canViewLesson(?User $user, Lesson $lesson): bool          // is_preview or premium
canUsePremiumFeatures(?User $user, Course $course): bool  // review, explanations, history, analytics (alias of hasPremium)
canStartAttempt(?User $user, Quiz $quiz, ?string $guestToken = null): bool
attemptDecision(?User $user, Quiz $quiz, ?string $guestToken = null): AttemptDecision
attemptLimit(?User $user, Quiz $quiz): ?int               // null = unlimited
canAccessAttempt(?User $user, QuizAttempt $attempt, ?string $guestToken = null): bool  // ownership check for guest and user attempts
claimGuestAttempts(User $user, string $guestToken): int   // called automatically by the Login listener
```
`AttemptDecision`: `allowed`, `reason` (`ok|unavailable|locked|inactive|in_progress|limit_reached|guest_quiz_limit`), `message` (safe to
show), `remaining` (attempts left after this one; null = unlimited), `resumable` (the open attempt when `reason === 'in_progress'`).

Attempt limits: `min(quiz.max_attempts, free limit)` where the free limit is `quiz.guest_attempts_per_quiz` (guests, default 1),
`quiz.free_user_attempts_per_quiz` (logged-in non-premium, default 3). Premium users are bound only by `quiz.max_attempts`. Guests
may also touch at most `quiz.guest_quiz_limit` (default 3) different quizzes. An unexpired `in_progress` attempt blocks a new one
(resume it). Wrap "decide + create attempt" in `Cache::lock("attempt-start:{$quiz->id}:{$who}", 10)` to stop double-click duplicates.
Guests are identified by `App\Support\GuestToken::current()` (encrypted cookie `winup_guest`, 1 year; `peek()` never creates one).
When a guest logs in or registers, `App\Listeners\ClaimGuestAttempts` attaches their attempts to the account automatically
(`guest_token` is kept so logging out does not reset the guest quota).

**Premium is verified server-side only.** Never gate on a request field, a hidden input, a session flag or a route name.

### `App\Services\EnrollmentService` (the only code that may mark orders paid or touch enrollments/coupon usage)
```php
fulfilOrder(Order $order, Payment $payment, ?User $verifiedBy = null): Enrollment   // idempotent + transactional
grant(User $user, Course $course, ?Order $order = null): Enrollment                  // admin gift; idempotent; reactivates
revoke(Enrollment $enrollment): Enrollment
refundOrder(Order $order, ?string $note = null): void        // order -> refunded; revokes unless another paid order covers the course
rejectPayment(Payment $payment, ?User $by = null, ?string $reason = null): void   // payment -> failed; order -> failed if nothing else open
```
`fulfilOrder` semantics: locks order, payment and user; payment must belong to the order (else `FulfilmentException`); refunded
order -> `FulfilmentException`; amount/currency below the order total -> order and payment go to `review` and
`FulfilmentException` is thrown (nothing granted); otherwise payment `success`, order `paid`, coupon `used_count` +1 **once**
(guarded by `orders.coupon_counted_at`), enrollment created or reactivated. Calling it again for an already-paid order is a no-op
that returns the enrollment and **never re-activates a revoked one**; a second, different payment on a paid order is set to `review`.
**The caller must already have verified the payment** (gateway validation API, or admin check of the TrxID). Callbacks, IPNs and the
admin "approve" button all call this same method; they may race safely. After it returns, `$order` and `$payment` are refreshed.

### `App\Services\PricingService`
```php
currentPrice(Course $course): string      // "2500.00": discount_price while discount is active, else price
isDiscountActive(Course $course): bool    // discount_price set, lower than price, and discount_ends_at null or in the future
discountPercent(Course $course): int
validateCoupon(string $code, Course $course, ?User $user = null): Coupon   // throws CouponException (buyer-safe message)
couponDiscountPaisa(Coupon $coupon, int $subtotalPaisa): int
quote(Course $course, ?string $couponCode = null, ?User $user = null): PriceQuote  // subtotal, discount, total (decimal strings), coupon, isFree()
```
Order totals must come from `quote()` at order creation (never from the browser). `quote()->isFree()` (100% coupon) -> create a
`PaymentGateway::Free` payment with amount `0.00` and call `fulfilOrder`.

### Other helpers
`App\Support\Money::format($amount)` (`৳2,500`), `toPaisa()`, `fromPaisa()`. `App\Support\GuestToken`. `Order::generateOrderNumber()`
(called automatically on create). `Payment::normaliseTrxId($s)` (uppercase, no whitespace) for manual TrxIDs.

## 4. Middleware, rate limiters, auth defaults

* Aliases: `admin` (`EnsureUserIsAdmin`: active admin else 403), `active` (`EnsureUserIsActive`; already appended to the whole `web` group, so disabled users are signed out on their next request). `SecurityHeaders` is also in the `web` group.
* Guests are redirected to `route('login')`, except guests hitting `/admin` or `/admin/*` which go to the dedicated `route('admin.login')` (separate admin login; path-aware `redirectGuestsTo` in `bootstrap/app.php`). Logged-in users hitting `guest` routes go to `admin.dashboard` (admins) or `dashboard`.
* `Password::defaults()` = min 8, letters + numbers. Use `Password::defaults()` in validation.
* Rate limiters (defined in `AppServiceProvider`, used as `throttle:<name>`): `login` (5/min per email+IP), `auth`, `password-reset`,
  `quiz-start`, `quiz-answer` (180/min), `quiz-submit`, `checkout`, `coupon`, `manual-payment`, `gateway-callback`. Tune numbers there (request a change) rather than inventing new names.

## 5. Routes (contract: names are stable, links in layouts depend on them)

Every route below exists and renders a placeholder page until its owner replaces the stub controller method. Keep route
names and URIs; you may add routes to **your own** route file. `{course}` binds by `slug` on public/student/checkout routes and by id in admin; `{quiz}` by `slug`; `{attempt}` by `uuid`; `{order}` by `order_number` (student) or id (admin); `{lesson}` is scoped to the course.
`payment.sandbox.*` exist only when `APP_ENV` is `local` or `testing`. `tests/Feature/Foundation/FoundationTest.php` asserts that every name exists.

#### routes/public.php (Agent A)

| Name | Method | URI | Action | Middleware |
|---|---|---|---|---|
| `home` | GET | `/` | Site\HomeController::index |  |
| `about` | GET | `/about` | Site\PageController::about |  |
| `contact` | GET | `/contact` | Site\PageController::contact |  |
| `courses.index` | GET | `/courses` | Site\CourseController::index |  |
| `courses.show` | GET | `/courses/{course}` | Site\CourseController::show |  |
| `faq` | GET | `/faq` | Site\PageController::faq |  |
| `privacy` | GET | `/privacy` | Site\PageController::privacy |  |
| `refund-policy` | GET | `/refund-policy` | Site\PageController::refundPolicy |  |
| `terms` | GET | `/terms` | Site\PageController::terms |  |

#### routes/auth.php (Agent B)

| Name | Method | URI | Action | Middleware |
|---|---|---|---|---|
| `dashboard` | GET | `/dashboard` | Student\DashboardController::index | auth, verified |
| `dashboard.analytics` | GET | `/dashboard/analytics` | Student\AnalyticsController::index | auth, verified |
| `dashboard.courses` | GET | `/dashboard/courses` | Student\MyCourseController::index | auth, verified |
| `dashboard.course` | GET | `/dashboard/courses/{course}` | Student\MyCourseController::show | auth, verified |
| `dashboard.history` | GET | `/dashboard/history` | Student\QuizHistoryController::index | auth, verified |
| `dashboard.orders` | GET | `/dashboard/orders` | Student\OrderHistoryController::index | auth, verified |
| `verification.send` | POST | `/email/verification-notification` | Auth\EmailVerificationNotificationController::store | auth, throttle:6,1 |
| `verification.notice` | GET | `/email/verify` | Auth\EmailVerificationPromptController | auth |
| `verification.verify` | GET | `/email/verify/{id}/{hash}` | Auth\VerifyEmailController | auth, signed, throttle:6,1 |
| `password.request` | GET | `/forgot-password` | Auth\PasswordResetLinkController::create | guest |
| `password.email` | POST | `/forgot-password` | Auth\PasswordResetLinkController::store | guest, throttle:password-reset |
| `lessons.show` | GET | `/learn/{course}/lessons/{lesson}` | Student\LessonController::show |  |
| `lessons.complete` | POST | `/learn/{course}/lessons/{lesson}/complete` | Student\LessonController::complete | auth, verified |
| `login` | GET | `/login` | Auth\AuthenticatedSessionController::create | guest |
| `login.store` | POST | `/login` | Auth\AuthenticatedSessionController::store | guest, throttle:login |
| `logout` | POST | `/logout` | Auth\AuthenticatedSessionController::destroy | auth |
| `profile.edit` | GET | `/profile` | Student\ProfileController::edit | auth |
| `profile.update` | PATCH | `/profile` | Student\ProfileController::update | auth |
| `profile.password.update` | PUT | `/profile/password` | Student\ProfileController::updatePassword | auth |
| `register` | GET | `/register` | Auth\RegisteredUserController::create | guest |
| `register.store` | POST | `/register` | Auth\RegisteredUserController::store | guest, throttle:auth |
| `password.store` | POST | `/reset-password` | Auth\NewPasswordController::store | guest, throttle:password-reset |
| `password.reset` | GET | `/reset-password/{token}` | Auth\NewPasswordController::create | guest |

#### routes/quiz.php (Agent C)

| Name | Method | URI | Action | Middleware |
|---|---|---|---|---|
| `attempts.show` | GET | `/attempts/{attempt}` | Quiz\AttemptController::show |  |
| `attempts.answer` | PUT | `/attempts/{attempt}/answer` | Quiz\AttemptController::answer | throttle:quiz-answer |
| `attempts.result` | GET | `/attempts/{attempt}/result` | Quiz\AttemptController::result |  |
| `attempts.review` | GET | `/attempts/{attempt}/review` | Quiz\AttemptController::review |  |
| `attempts.submit` | POST | `/attempts/{attempt}/submit` | Quiz\AttemptController::submit | throttle:quiz-submit |
| `quizzes.index` | GET | `/quizzes` | Quiz\QuizController::index |  |
| `quizzes.show` | GET | `/quizzes/{quiz}` | Quiz\QuizController::show |  |
| `quizzes.leaderboard` | GET | `/quizzes/{quiz}/leaderboard` | Quiz\QuizController::leaderboard |  |
| `quizzes.start` | POST | `/quizzes/{quiz}/start` | Quiz\AttemptController::start | throttle:quiz-start |

#### routes/payment.php (Agent D)

| Name | Method | URI | Action | Middleware |
|---|---|---|---|---|
| `checkout.show` | GET | `/checkout/{course}` | Payment\CheckoutController::show | auth, verified |
| `checkout.store` | POST | `/checkout/{course}` | Payment\CheckoutController::store | auth, verified, throttle:checkout |
| `checkout.coupon` | POST | `/checkout/{course}/coupon` | Payment\CheckoutController::applyCoupon | auth, verified, throttle:coupon |
| `orders.show` | GET | `/orders/{order}` | Payment\OrderController::show | auth, verified |
| `orders.cancel` | POST | `/orders/{order}/cancel` | Payment\OrderController::cancel | auth, verified |
| `orders.manual.show` | GET | `/orders/{order}/manual/{method}` | Payment\ManualPaymentController::show | auth, verified |
| `orders.manual.store` | POST | `/orders/{order}/manual/{method}` | Payment\ManualPaymentController::store | auth, verified, throttle:manual-payment |
| `orders.pay` | POST | `/orders/{order}/pay` | Payment\OrderController::pay | auth, verified, throttle:checkout |
| `orders.receipt` | GET | `/orders/{order}/receipt` | Payment\OrderController::receipt | auth, verified |
| `payment.bkash.callback` | GET | `/payment/bkash/callback` | Payment\CallbackController::bkash | throttle:gateway-callback |
| `payment.nagad.callback` | GET | `/payment/nagad/callback` | Payment\CallbackController::nagad | throttle:gateway-callback |
| `payment.sandbox.show` | GET | `/payment/sandbox/{payment}` | Payment\SandboxController::show | auth, verified |
| `payment.sandbox.complete` | POST | `/payment/sandbox/{payment}` | Payment\SandboxController::complete | auth, verified |
| `payment.sslcommerz.cancel` | POST | `/payment/sslcommerz/cancel` | Payment\CallbackController::sslcommerzCancel | throttle:gateway-callback |
| `payment.sslcommerz.fail` | POST | `/payment/sslcommerz/fail` | Payment\CallbackController::sslcommerzFail | throttle:gateway-callback |
| `payment.sslcommerz.ipn` | POST | `/payment/sslcommerz/ipn` | Payment\CallbackController::sslcommerzIpn | throttle:gateway-callback |
| `payment.sslcommerz.success` | POST | `/payment/sslcommerz/success` | Payment\CallbackController::sslcommerzSuccess | throttle:gateway-callback |

#### routes/admin.php (Agent E)

| Name | Method | URI | Action | Middleware |
|---|---|---|---|---|
| `admin.dashboard` | GET | `/admin` | Admin\DashboardController::index | auth, admin |
| `admin.analytics` | GET | `/admin/analytics` | Admin\AnalyticsController::index | auth, admin |
| `admin.attempts.index` | GET | `/admin/attempts` | Admin\AttemptController::index | auth, admin |
| `admin.attempts.show` | GET | `/admin/attempts/{attempt}` | Admin\AttemptController::show | auth, admin |
| `admin.coupons.index` | GET | `/admin/coupons` | Admin\CouponController::index | auth, admin |
| `admin.coupons.store` | POST | `/admin/coupons` | Admin\CouponController::store | auth, admin |
| `admin.coupons.create` | GET | `/admin/coupons/create` | Admin\CouponController::create | auth, admin |
| `admin.coupons.update` | PUT|PATCH | `/admin/coupons/{coupon}` | Admin\CouponController::update | auth, admin |
| `admin.coupons.destroy` | DELETE | `/admin/coupons/{coupon}` | Admin\CouponController::destroy | auth, admin |
| `admin.coupons.edit` | GET | `/admin/coupons/{coupon}/edit` | Admin\CouponController::edit | auth, admin |
| `admin.courses.index` | GET | `/admin/courses` | Admin\CourseController::index | auth, admin |
| `admin.courses.store` | POST | `/admin/courses` | Admin\CourseController::store | auth, admin |
| `admin.courses.create` | GET | `/admin/courses/create` | Admin\CourseController::create | auth, admin |
| `admin.courses.update` | PUT|PATCH | `/admin/courses/{course}` | Admin\CourseController::update | auth, admin |
| `admin.courses.destroy` | DELETE | `/admin/courses/{course}` | Admin\CourseController::destroy | auth, admin |
| `admin.courses.edit` | GET | `/admin/courses/{course}/edit` | Admin\CourseController::edit | auth, admin |
| `admin.courses.modules.index` | GET | `/admin/courses/{course}/modules` | Admin\ModuleController::index | auth, admin |
| `admin.courses.modules.store` | POST | `/admin/courses/{course}/modules` | Admin\ModuleController::store | auth, admin |
| `admin.courses.modules.create` | GET | `/admin/courses/{course}/modules/create` | Admin\ModuleController::create | auth, admin |
| `admin.enrollments.destroy` | DELETE | `/admin/enrollments/{enrollment}` | Admin\EnrollmentController::destroy | auth, admin |
| `admin.faqs.index` | GET | `/admin/faqs` | Admin\FaqController::index | auth, admin |
| `admin.faqs.store` | POST | `/admin/faqs` | Admin\FaqController::store | auth, admin |
| `admin.faqs.create` | GET | `/admin/faqs/create` | Admin\FaqController::create | auth, admin |
| `admin.faqs.update` | PUT|PATCH | `/admin/faqs/{faq}` | Admin\FaqController::update | auth, admin |
| `admin.faqs.destroy` | DELETE | `/admin/faqs/{faq}` | Admin\FaqController::destroy | auth, admin |
| `admin.faqs.edit` | GET | `/admin/faqs/{faq}/edit` | Admin\FaqController::edit | auth, admin |
| `admin.lessons.update` | PUT|PATCH | `/admin/lessons/{lesson}` | Admin\LessonController::update | auth, admin |
| `admin.lessons.destroy` | DELETE | `/admin/lessons/{lesson}` | Admin\LessonController::destroy | auth, admin |
| `admin.lessons.edit` | GET | `/admin/lessons/{lesson}/edit` | Admin\LessonController::edit | auth, admin |
| `admin.modules.update` | PUT|PATCH | `/admin/modules/{module}` | Admin\ModuleController::update | auth, admin |
| `admin.modules.destroy` | DELETE | `/admin/modules/{module}` | Admin\ModuleController::destroy | auth, admin |
| `admin.modules.edit` | GET | `/admin/modules/{module}/edit` | Admin\ModuleController::edit | auth, admin |
| `admin.modules.lessons.index` | GET | `/admin/modules/{module}/lessons` | Admin\LessonController::index | auth, admin |
| `admin.modules.lessons.store` | POST | `/admin/modules/{module}/lessons` | Admin\LessonController::store | auth, admin |
| `admin.modules.lessons.create` | GET | `/admin/modules/{module}/lessons/create` | Admin\LessonController::create | auth, admin |
| `admin.orders.index` | GET | `/admin/orders` | Admin\OrderController::index | auth, admin |
| `admin.orders.show` | GET | `/admin/orders/{order}` | Admin\OrderController::show | auth, admin |
| `admin.orders.refund` | POST | `/admin/orders/{order}/refund` | Admin\OrderController::refund | auth, admin |
| `admin.payments.index` | GET | `/admin/payments` | Admin\PaymentController::index | auth, admin |
| `admin.payments.show` | GET | `/admin/payments/{payment}` | Admin\PaymentController::show | auth, admin |
| `admin.payments.approve` | POST | `/admin/payments/{payment}/approve` | Admin\PaymentController::approve | auth, admin |
| `admin.payments.reject` | POST | `/admin/payments/{payment}/reject` | Admin\PaymentController::reject | auth, admin |
| `admin.questions.update` | PUT|PATCH | `/admin/questions/{question}` | Admin\QuestionController::update | auth, admin |
| `admin.questions.destroy` | DELETE | `/admin/questions/{question}` | Admin\QuestionController::destroy | auth, admin |
| `admin.questions.edit` | GET | `/admin/questions/{question}/edit` | Admin\QuestionController::edit | auth, admin |
| `admin.quizzes.index` | GET | `/admin/quizzes` | Admin\QuizController::index | auth, admin |
| `admin.quizzes.store` | POST | `/admin/quizzes` | Admin\QuizController::store | auth, admin |
| `admin.quizzes.create` | GET | `/admin/quizzes/create` | Admin\QuizController::create | auth, admin |
| `admin.quizzes.update` | PUT|PATCH | `/admin/quizzes/{quiz}` | Admin\QuizController::update | auth, admin |
| `admin.quizzes.destroy` | DELETE | `/admin/quizzes/{quiz}` | Admin\QuizController::destroy | auth, admin |
| `admin.quizzes.edit` | GET | `/admin/quizzes/{quiz}/edit` | Admin\QuizController::edit | auth, admin |
| `admin.quizzes.questions.index` | GET | `/admin/quizzes/{quiz}/questions` | Admin\QuestionController::index | auth, admin |
| `admin.quizzes.questions.store` | POST | `/admin/quizzes/{quiz}/questions` | Admin\QuestionController::store | auth, admin |
| `admin.quizzes.questions.create` | GET | `/admin/quizzes/{quiz}/questions/create` | Admin\QuestionController::create | auth, admin |
| `admin.settings.edit` | GET | `/admin/settings` | Admin\SettingController::edit | auth, admin |
| `admin.settings.update` | PUT | `/admin/settings` | Admin\SettingController::update | auth, admin |
| `admin.testimonials.index` | GET | `/admin/testimonials` | Admin\TestimonialController::index | auth, admin |
| `admin.testimonials.store` | POST | `/admin/testimonials` | Admin\TestimonialController::store | auth, admin |
| `admin.testimonials.create` | GET | `/admin/testimonials/create` | Admin\TestimonialController::create | auth, admin |
| `admin.testimonials.update` | PUT|PATCH | `/admin/testimonials/{testimonial}` | Admin\TestimonialController::update | auth, admin |
| `admin.testimonials.destroy` | DELETE | `/admin/testimonials/{testimonial}` | Admin\TestimonialController::destroy | auth, admin |
| `admin.testimonials.edit` | GET | `/admin/testimonials/{testimonial}/edit` | Admin\TestimonialController::edit | auth, admin |
| `admin.users.index` | GET | `/admin/users` | Admin\UserController::index | auth, admin |
| `admin.users.show` | GET | `/admin/users/{user}` | Admin\UserController::show | auth, admin |
| `admin.users.update` | PUT | `/admin/users/{user}` | Admin\UserController::update | auth, admin |
| `admin.users.active` | PATCH | `/admin/users/{user}/active` | Admin\UserController::toggleActive | auth, admin |
| `admin.users.edit` | GET | `/admin/users/{user}/edit` | Admin\UserController::edit | auth, admin |
| `admin.users.enrollments.store` | POST | `/admin/users/{user}/enrollments` | Admin\EnrollmentController::store | auth, admin |

Auth redirect notes: unauthenticated hits on `auth` routes redirect to `login` and Laravel remembers the intended URL, so a guest
clicking "Enroll" (`checkout.show`) lands back on checkout after login/verification.

SSLCommerz callbacks (`payment.sslcommerz.*`) run **without session and CSRF middleware** on purpose (cross-site POSTs would
otherwise overwrite the buyer's session cookie and log them out). Verify with the gateway's validation API server-side, then
`redirect()->route('orders.show', ...)` (the follow-up GET carries the session cookie).

## 6. Layouts, slots and design system

Blade `@extends`/`@section` layouts (all include meta tags, `@vite`, flash messages, skip link, Alpine):

| Layout | For | Sections / stacks |
|---|---|---|
| `layouts.app` | public site, auth pages, quizzes, checkout | `title`, `meta_description`, `content`, `main_class` (optional wrapper classes, default `flex-1`); stacks `head`, `scripts`. Sticky header (nav + auth buttons, mobile menu), footer fed by settings. |
| `layouts.dashboard` | logged-in student pages | `title`, `heading` (top-bar title), `actions`, `content`; stacks `head`, `scripts`. Sidebar nav, Free/Premium badge. |
| `layouts.admin` | admin pages | `title`, `heading`, `actions`, `content`; stacks `head`, `scripts`. Navy sidebar with pending-payments counter. |

Example: `@extends('layouts.app') @section('title', 'Courses') @section('content') ... @endsection`.
`layouts.app` flashes only render when a flash exists; page content is full width, so wrap with `<div class="container-page">`.
`resources/views/placeholder.blade.php` is the stub view (delete usage as you implement).

Flash keys rendered by `<x-flash />`: `success`, `error`, `warning`, `info`, `status` (`status` also maps Laravel's `verification-link-sent`, `password-reset`, `passwords.sent`).

**Design tokens** (`resources/css/app.css`, Tailwind v4 `@theme`): `brand-50..950` (`brand-600` = primary `#1363DF`),
`navy-50..950` (`navy-900` = `#082A5E`), `accent` (`#1E90FF`) and `accent-soft`, `gold-*` (premium), `shadow-card`, `shadow-pop`,
font `font-sans` (Plus Jakarta Sans variable + Hind Siliguri for Bangla, self-hosted via @fontsource). Utilities: `.container-page`, `.prose-winup`.
Contrast: white on `brand-600` passes AA; `#1E90FF` on white does not (use for fills/large text/icons, not small text).
Headings default to navy; body `text-slate-700` on `bg-slate-50`. Mobile-first; focus rings are global; honour `prefers-reduced-motion`.
Use `lang="bn"` on Bangla text blocks when you add them.

### Blade components (`resources/views/components`)

| Component | Props / usage |
|---|---|
| `<x-button>` | `variant` primary\|navy\|secondary\|outline\|ghost\|light\|danger, `size` sm\|md\|lg, `href` (renders `<a>`), `type` (default `button`), `block`. |
| `<x-card>` | `title`, `padding` (default true); slots `header`, `footer`. |
| `<x-input>` | `name`, `label`, `type`, `value`, `hint`, `required`, `bare` (input only). Auto old()/error state. Passwords never re-filled. |
| `<x-textarea>` | `name`, `label`, `value`, `hint`, `rows`, `required`. |
| `<x-select>` | `name`, `label`, `options` (key => text) or slot options, `value`, `placeholder`, `hint`, `required`. |
| `<x-checkbox>` | `name`, `label`, `value` (default `1`), `checked`. |
| `<x-label>` | `for`, `required`. |
| `<x-error>` | `for` (field name); renders the validation message. |
| `<x-badge>` | `type`/`variant`: `free`, `premium`, `locked` (auto label + icon), `success`, `warning`, `danger`, `info`, `primary`, `neutral`; slot overrides the label. |
| `<x-alert>` | `type` info\|success\|warning\|error, `title`, `dismissible`. |
| `<x-flash />` | session flashes (already in layouts). |
| `<x-stat-card>` | `label`, `value`, `hint`, `icon` (icon name), `href`. |
| `<x-modal>` | `name`, `title`, `maxWidth` sm\|md\|lg\|xl. Open: `$dispatch('open-modal', 'name')`; close: `$dispatch('close-modal')`. Focus trapped. |
| `<x-page-header>` | `title`, `subtitle`; slot `actions`. |
| `<x-empty-state>` | `title`, `description`, `icon`; slot = action. |
| `<x-table>` | slot `head` (the `<th>`s) + rows as the default slot; scrolls on mobile. |
| `<x-icon>` | `name`: menu, x, check, plus, arrow-right, info, lock, star, home, user, users, book, academic, clipboard, credit-card, chart, cog, logout, clock, question, chat, receipt, tag. Add `class="size-5"`. |
| Pagination | `$paginator->links()` is already restyled (`vendor/pagination/tailwind` and `simple-tailwind`). |

Put agent-specific components in your own folder: `resources/views/components/<area>/...` used as `<x-public.hero />`.
Alpine 3 is bundled with the `focus` and `collapse` plugins; register components in your area script on `alpine:init`
(`resources/js/areas/<area>.js`). axios is global as `window.axios` (sends the CSRF cookie automatically).

## 7. Quiz engine contract (for Agent C; others read-only)

* Starting: `AccessService::attemptDecision()`; on allow, create the attempt with `QuizAttempt::forceCreate`:
  `quiz_id`, `user_id` or `guest_token` (via `GuestToken::current()`), `status=in_progress`, `started_at`,
  `expires_at = now()+duration_minutes` (null when untimed), and `question_order`.
* `question_order` = list of `{"question_id": int, "option_ids": [int, ...]}` in presentation order. Built once at start from
  active questions, honouring `randomize_questions`, `randomize_options` (**never shuffle `true_false` options**) and `question_limit`.
  Everything after start (render, answer, score, review) must use this stored order, so reloads are stable.
* Never send `is_correct`, `explanation` or correct ids to the browser while the attempt is `in_progress` (models hide them from
  `toArray()`; do not `makeVisible`). Explanations/review only after submission and only if
  `AccessService::canUsePremiumFeatures()`; free users may see score and pass/fail. Show a locked-review upsell otherwise.
* The server enforces the timer: reject answers/submits after `expires_at` plus a small grace (e.g. 5 s) and auto-submit expired attempts
  as `expired` on next access. The client countdown is cosmetic.
* Scoring (all server-side, in `app/Services/Quiz/`): `single`/`true_false`: right = `marks`. `multiple`: all-or-nothing, the selected set must equal the correct set.
  Wrong answered question = `-negative_mark` (per question, not scaled by marks; unanswered = 0). `score = max(0, sum)`;
  `max_score = sum(marks)`; `percentage = score / max_score * 100`; `passed = percentage >= pass_mark`. Store `correct_count`,
  `wrong_count`, `skipped_count`, per-response `is_correct` and `marks_awarded`. Submission must be idempotent (lock the attempt row).
* Validate that submitted option ids belong to the question and that the question belongs to the attempt's `question_order`.
* Check `AccessService::canAccessAttempt()` on every attempt route (404 or 403 for strangers; guests use `GuestToken::peek()`).
* Leaderboard (when `leaderboard_enabled`): best submitted attempt per signed-in user; show display names only, no emails.

## 8. Payments contract (for Agent D; others read-only)

* Flow: `checkout.store` validates, builds the quote with `PricingService::quote()`, creates the order with
  `Order::forceCreate` (`subtotal/discount/total` from the quote, `coupon_id` + `coupon_code`) and a `Payment` (`status=initiated`,
  `amount = order.total`), then hands off to the chosen gateway. Refuse checkout when the user already has an active enrollment.
* Gateways (`PaymentGateway`): `bkash`, `nagad`, `sslcommerz` (credentials from `.env` via `config/payment.php`, which Agent D
  owns; keys are pre-listed in `.env.example`; a gateway whose credentials are empty must be hidden and refuse to start),
  `manual_bkash`/`manual_nagad` (Send Money + TrxID, admin approval), `sandbox` (local-only), `free`.
* Never trust a browser redirect or POST body: confirm with the gateway's server-to-server verify/validate API, compare
  amount and currency against the order, store the raw response in `payments.payload`, then call
  `EnrollmentService::fulfilOrder($order, $payment)`. Catch `FulfilmentException` and show a neutral "payment under review" message.
* Duplicate protection: the DB has unique `(gateway, transaction_id)` and `(gateway, gateway_payment_id)`; on a unique violation,
  treat it as a duplicate (look up the existing payment) instead of crashing. Manual flow: normalise with
  `Payment::normaliseTrxId()`, create the payment as `review` with `sender_number`, `transaction_id`; the admin approves through
  `admin.payments.approve` (-> `fulfilOrder(..., $admin)`) or rejects through `rejectPayment`. A rejected TrxID stays reserved
  (cannot be re-submitted); the admin can still approve that same payment row later.
* The sandbox gateway lives behind `app()->environment('local','testing')` and must `abort(404)` otherwise. A sandbox "success"
  must also go through `fulfilOrder`.
* Manual payment numbers come from settings `payment.manual.bkash_number` / `nagad_number`; if empty, hide that method.
  **Never** show `contact.phone` as a payment number.
* Receipts: `orders.receipt` (owner only, paid orders only). Show order number, date, course, subtotal, discount, total, method, TrxID.

## 9. Settings (key/value, `Setting::get($key, $default)`, `Setting::set($key, $value)`)

Values are JSON encoded, cached forever as one array and flushed on every write (always write through `Setting::set()` or Eloquent, never raw SQL).
Seeded with `firstOrCreate` semantics: existing admin edits are never overwritten. Admin settings form (Agent E) writes these.

| Key | Meaning (seed: **R** real from current site, **D** demo) |
|---|---|
| `site.name`, `site.tagline` | R: Winup Academy / "Learn. Certify. Grow." |
| `contact.address`, `contact.phone`, `contact.email`, `social.facebook` | R |
| `stats.students`, `stats.graduates`, `stats.years` | R: "500+", "375", "12+" |
| `offer.enabled` (bool), `offer.text` | R: "50% off for first 100 students". It is display text only; the price lives on the course. Nothing counts the first 100 students. |
| `instructor.name`, `instructor.title`, `instructor.bio`, `instructor.photo` | R name/title (bio is a short neutral summary); photo path relative to `public/` |
| `partners` | R: list of `{name, logo}` (NSDA, BTEB, SICIP, ASSET logos in `public/images/partners/`) |
| `hero.title`, `hero.subtitle`, `hero.cta_text`, `about.title`, `about.body` | D copy; descriptive, no guarantees |
| `quiz.guest_attempts_per_quiz` (1), `quiz.guest_quiz_limit` (3), `quiz.free_user_attempts_per_quiz` (3) | free-tier limits read by `AccessService` |
| `payment.manual.bkash_number`, `payment.manual.nagad_number`, `payment.manual.instructions` | empty in production; `01XXXXXXXXX` placeholder when `APP_ENV` is local/testing |

Seed data summary: course `cbta-level-4` (title and description real; **price 5000, discount 2500, outcomes, benefits, 6 modules / 25 lessons, quizzes and
questions are DEMO**, see comments in `database/seeders`); 2 free + 4 premium quizzes (one timed mock test: 30 min, -0.25 per wrong, 3 attempts) with 81 questions
(single, multiple, true/false) with explanations and topics, not an official question bank; coupon `WINUP10` (10%, demo); 8 neutral FAQs; 3 sample testimonials
(published only when `APP_ENV=local`).

## 10. Security conventions (all agents)

* Validate with Form Requests; use `$request->validated()`; never `$request->all()` into a model.
* Authorise on the server for every object access (ownership for orders/attempts/receipts; `admin` middleware for admin routes; `AccessService` for content).
  Use route-model binding and then check ownership (`abort_unless($order->user_id === $request->user()->id, 404)`).
* Output is escaped by default; do not use `{!! !!}` on user or admin text except sanitised Markdown output (see lessons). No inline JS built from request data.
* CSRF stays on for every state-changing route (only the SSLCommerz callbacks are exempt, see section 5). State-changing actions are POST/PUT/PATCH/DELETE, never GET.
* Throttle sensitive endpoints with the named limiters. Do not log secrets or full gateway credentials; payment `payload` may contain PII and is hidden from serialisation.
* File uploads (course thumbnails, avatars): validate `image|mimes:jpg,jpeg,png,webp|max:2048`, store on the `public` disk with generated names.

## 11. FILE OWNERSHIP

"Foundation" is frozen after this commit; its files may only be changed by the integrator. Everything an agent owns is a directory
or file that no other agent touches (`**` = recursive).

| Area | Agent A (public site) | Agent B (auth, student) | Agent C (quiz engine) | Agent D (payments) | Agent E (admin) |
|---|---|---|---|---|---|
| Route file | `routes/public.php` | `routes/auth.php` | `routes/quiz.php` | `routes/payment.php` | `routes/admin.php` |
| Controllers | `app/Http/Controllers/Site/**` | `app/Http/Controllers/Auth/**`, `.../Student/**` | `app/Http/Controllers/Quiz/**` | `app/Http/Controllers/Payment/**` | `app/Http/Controllers/Admin/**` |
| Form Requests | `app/Http/Requests/Site/**` | `app/Http/Requests/Auth/**`, `.../Student/**` | `app/Http/Requests/Quiz/**` | `app/Http/Requests/Payment/**` | `app/Http/Requests/Admin/**` |
| Views | `resources/views/public/**` | `resources/views/auth/**`, `dashboard/**`, `profile/**`, `lessons/**`, `emails/auth/**` | `resources/views/quizzes/**`, `attempts/**` | `resources/views/checkout/**`, `orders/**`, `payment/**`, `emails/payment/**` | `resources/views/admin/**` |
| Components | `resources/views/components/public/**` | `.../components/student/**` | `.../components/quiz/**` | `.../components/payment/**` | `.../components/admin/**` |
| CSS / JS | `resources/css/areas/public.css`, `resources/js/areas/public.js` | `.../student.css`, `.../student.js` | `.../quiz.css`, `.../quiz.js` | `.../payment.css`, `.../payment.js` | `.../admin.css`, `.../admin.js` |
| Services / other PHP | `app/View/Components/Public/**` (if class components are wanted) | `app/Notifications/Auth/**`, `app/Services/Student/**` | `app/Services/Quiz/**` | `app/Services/Payments/**`, `app/Notifications/Payment/**`, **`config/payment.php`** | `app/Services/Admin/**` |
| Public assets | `public/images/site/**` (new files only) | `public/images/student/**` | none | `public/images/payment/**` (gateway logos) | none |
| Tests | `tests/Feature/Public/**` | `tests/Feature/Auth/**`, `tests/Feature/Student/**` | `tests/Feature/Quiz/**`, `tests/Unit/Quiz/**` | `tests/Feature/Payment/**`, `tests/Unit/Payment/**` | `tests/Feature/Admin/**` |
| Notes / requests | `docs/requests/A.md` | `docs/requests/B.md` | `docs/requests/C.md` | `docs/requests/D.md` | `docs/requests/E.md` |

**Foundation (frozen, integrator only):** `app/Models/**`, `app/Enums/**`, `app/Support/**`, `app/Exceptions/**`, `app/Listeners/**`,
`app/Providers/**`, `app/Http/Middleware/**`, `app/Http/Controllers/Controller.php`, `app/Console/**`,
`app/Services/{AccessService,AttemptDecision,EnrollmentService,PricingService,PriceQuote}.php`, `bootstrap/**`, `routes/web.php`, `routes/console.php`,
`config/**` except `config/payment.php`, `database/**` (migrations, factories, seeders), `resources/views/layouts/**`,
`resources/views/components/*.blade.php` (shared components), `resources/views/vendor/**`, `resources/views/placeholder.blade.php`,
`resources/css/app.css`, `resources/js/app.js`, `resources/js/bootstrap.js`, `vite.config.js`, `package*.json`, `composer.*`, `phpunit.xml`, `.env*`,
`tests/TestCase.php`, `tests/Feature/Foundation/**`, `tests/Unit/MoneyTest.php`, `docs/ARCHITECTURE.md`, `public/images/brand/**`, `public/images/partners/**`.

Cross-area handshakes (call these, do not reach into another agent's folder):
* A -> everyone: link by route name only (`courses.show`, `checkout.show`, `quizzes.index`, `register`, ...). A reads `Setting`, `Course`, `Testimonial::visible()`, `Faq::visible()`, `PricingService`.
* B -> C/D: dashboard links to `attempts.result`, `quizzes.show`, `orders.show`, `orders.receipt`; it reads `QuizAttempt`, `Order`, `Enrollment` models directly (read-only).
* D -> B: after payment redirect to `orders.show`; B's `dashboard.course` shows the enrolled course.
* E -> D/C: payment approve/reject/refund call `EnrollmentService`; attempt analytics read the models.
* Anything needing a new shared component, setting key, middleware or limiter goes through `docs/requests/<letter>.md`.

## 12. Known limitations

* Guest limits rely on a cookie, so clearing cookies resets them; per-IP throttles (`quiz-start`) bound abuse.
* The "first 100 students" offer is display text plus a manually edited discount price; it is not enforced automatically.
* Coupon usage limits are checked at validation and counted at fulfilment, so a limit can be slightly exceeded by concurrent pending orders (each paid order is still counted).
* The seeded curriculum, quiz questions, price, FAQs and testimonials are demo content to be replaced from the admin panel.
