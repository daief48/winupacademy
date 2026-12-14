<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Quiz;
use App\Models\QuizAccess;
use App\Models\QuizBundle;
use App\Models\User;
use App\Models\Course;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fills the admin reports with lifelike demo activity so a fresh live site does not read as empty:
 * sample quiz attempts (feeding Analytics) and a spread of orders/payments (feeding Orders, Payments
 * and the Dashboard). Every order it creates is tagged admin_note='DEMO' so it can be cleared later.
 *
 * NOT part of the normal demo seed; run it explicitly (public/setup.php?activity=1). Idempotent:
 * it does nothing if demo orders already exist.
 */
class DemoActivitySeeder extends Seeder
{
    private const TAG = 'DEMO';

    /** @var string[] Realistic Bangladeshi names for demo buyers/takers. */
    private array $names = [
        'Rakibul Hasan', 'Sadia Afrin', 'Tanvir Ahmed', 'Nusrat Jahan', 'Mahmudul Karim',
        'Farhana Akter', 'Shakil Mahmud', 'Jannatul Ferdous', 'Ariful Islam', 'Sumaiya Rahman',
        'Mehedi Hasan', 'Tasnim Sultana', 'Raihan Kabir', 'Mitu Akhter', 'Sabbir Hossain',
        'Lamia Chowdhury', 'Nayeem Uddin', 'Rimi Akter',
    ];

    public function run(): void
    {
        if (Order::where('admin_note', self::TAG)->exists()) {
            $this->command?->warn('DemoActivitySeeder: demo activity already present — skipping.');

            return;
        }

        $admin = User::where('role', 'admin')->first();
        $buyers = $this->makeBuyers();

        $this->seedAttempts($buyers);
        $this->seedOrders($buyers, $admin);

        $this->command?->info('DemoActivitySeeder: seeded demo attempts and orders (tagged admin_note=DEMO).');
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    private function makeBuyers()
    {
        $buyers = collect();
        foreach ($this->names as $i => $name) {
            $slug = Str::slug($name, '.');
            $email = $slug.(($i % 3) + 1).'@example.com'; // example.com is reserved: clearly demo
            $user = User::where('email', $email)->first() ?? new User(['email' => $email]);
            $user->forceFill([
                'name' => $name,
                'phone' => '018'.str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                'password' => Str::random(24),
                'role' => 'student',
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
            $buyers->push($user);
        }

        return $buyers;
    }

    private function seedAttempts($buyers): void
    {
        $quizzes = Quiz::with(['activeQuestions.options'])->where('is_published', true)->get();

        foreach ($quizzes as $quiz) {
            $questions = $quiz->activeQuestions;
            if ($questions->isEmpty()) {
                continue;
            }

            // 5–14 attempts per quiz, each with its own ability level.
            $count = random_int(5, 14);
            for ($n = 0; $n < $count; $n++) {
                $asGuest = random_int(1, 100) <= 40; // ~40% guests (free-quiz leads)
                $buyer = $buyers->random();
                $ability = random_int(40, 96) / 100; // target accuracy
                $this->buildAttempt($quiz, $questions, $asGuest ? null : $buyer, $asGuest ? $buyer : null, $ability);
            }
        }
    }

    private function buildAttempt(Quiz $quiz, $questions, ?User $user, ?User $identity, float $ability): void
    {
        $started = now()->subDays(random_int(0, 29))->subMinutes(random_int(0, 600));
        $order = $questions->pluck('id')->all();

        $attemptId = DB::table('quiz_attempts')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'quiz_id' => $quiz->id,
            'user_id' => $user?->id,
            'guest_token' => $user ? null : (string) Str::uuid(),
            'guest_name' => $user ? null : $identity?->name,
            'guest_phone' => $user ? null : $identity?->phone,
            'guest_email' => $user ? null : $identity?->email,
            'status' => 'submitted',
            'question_order' => json_encode($order),
            'started_at' => $started,
            'expires_at' => null,
            'submitted_at' => (clone $started)->addMinutes(random_int(3, 25)),
            'score' => 0,
            'max_score' => 0,
            'correct_count' => 0,
            'wrong_count' => 0,
            'skipped_count' => 0,
            'percentage' => 0,
            'passed' => false,
            'created_at' => $started,
            'updated_at' => $started,
        ]);

        $score = 0.0;
        $max = 0.0;
        $correct = 0;
        $wrong = 0;
        $skipped = 0;
        $rows = [];

        foreach ($questions as $q) {
            $marks = (float) ($q->marks ?: 1);
            $max += $marks;
            $correctIds = $q->options->where('is_correct', true)->pluck('id')->values()->all();
            $wrongIds = $q->options->where('is_correct', false)->pluck('id')->values()->all();

            // ~7% skipped (no response recorded).
            if (random_int(1, 100) <= 7) {
                $skipped++;

                continue;
            }

            $isCorrect = (random_int(1, 100) / 100) <= $ability && $correctIds !== [];
            if ($isCorrect) {
                $selected = $correctIds;
                $score += $marks;
                $correct++;
            } else {
                $selected = $wrongIds !== [] ? [$wrongIds[array_rand($wrongIds)]] : $correctIds;
                $wrong++;
                $isCorrect = false;
            }

            $rows[] = [
                'quiz_attempt_id' => $attemptId,
                'question_id' => $q->id,
                'selected_option_ids' => json_encode($selected),
                'is_correct' => $isCorrect,
                'marks_awarded' => $isCorrect ? $marks : 0,
                'answered_at' => (clone $started)->addSeconds(random_int(10, 1200)),
                'created_at' => $started,
                'updated_at' => $started,
            ];
        }

        if ($rows !== []) {
            DB::table('quiz_responses')->insert($rows);
        }

        $percentage = $max > 0 ? round($score / $max * 100, 2) : 0;
        DB::table('quiz_attempts')->where('id', $attemptId)->update([
            'score' => $score,
            'max_score' => $max,
            'correct_count' => $correct,
            'wrong_count' => $wrong,
            'skipped_count' => $skipped,
            'percentage' => $percentage,
            'passed' => $percentage >= (float) $quiz->pass_mark,
        ]);
    }

    private function seedOrders($buyers, ?User $admin): void
    {
        $courses = Course::where('is_published', true)->get();
        $paidQuizzes = Quiz::where('is_published', true)->where('access', 'premium')->whereNotNull('price')->where('price', '>', 0)->get();
        $bundles = QuizBundle::where('is_published', true)->get();

        // Build a weighted catalogue of sellable items.
        $items = [];
        foreach ($courses as $c) {
            $items[] = ['type' => 'course', 'model' => $c, 'price' => app(\App\Services\PricingService::class)->currentPrice($c)];
        }
        foreach ($paidQuizzes as $q) {
            $items[] = ['type' => 'quiz', 'model' => $q, 'price' => (string) $q->price];
        }
        foreach ($bundles as $b) {
            $items[] = ['type' => 'bundle', 'model' => $b, 'price' => (string) $b->price];
        }
        if ($items === []) {
            return;
        }

        for ($i = 0; $i < 22; $i++) {
            $item = $items[array_rand($items)];
            $roll = random_int(1, 100);
            $status = $roll <= 65 ? 'paid' : ($roll <= 85 ? 'review' : 'pending');
            $buyer = $buyers->random();
            $when = now()->subDays(random_int(0, 30))->subMinutes(random_int(0, 600));

            $data = [
                'user_id' => $item['type'] === 'course' ? null : $buyer->id,
                'buyer_name' => $item['type'] === 'course' ? $buyer->name : null,
                'buyer_phone' => $item['type'] === 'course' ? $buyer->phone : null,
                'buyer_email' => $item['type'] === 'course' ? $buyer->email : null,
                'course_id' => $item['type'] === 'course' ? $item['model']->id : null,
                'quiz_id' => $item['type'] === 'quiz' ? $item['model']->id : null,
                'quiz_bundle_id' => $item['type'] === 'bundle' ? $item['model']->id : null,
                'subtotal' => $item['price'],
                'discount' => 0,
                'total' => $item['price'],
                'currency' => 'BDT',
                'status' => $status === 'paid' ? 'paid' : ($status === 'review' ? 'review' : 'pending'),
                'admin_note' => self::TAG,
                'paid_at' => $status === 'paid' ? $when->copy()->addHours(random_int(1, 20)) : null,
                'created_at' => $when,
                'updated_at' => $when,
            ];

            /** @var Order $order */
            $order = Order::forceCreate($data);

            if ($status === 'pending') {
                continue;
            }

            $gateway = random_int(0, 1) ? 'manual_bkash' : 'manual_nagad';
            $payment = Payment::forceCreate([
                'order_id' => $order->id,
                'gateway' => $gateway,
                'status' => $status === 'paid' ? 'success' : 'review',
                'amount' => $item['price'],
                'currency' => 'BDT',
                'transaction_id' => strtoupper(Str::random(10)),
                'sender_number' => $buyer->phone,
                'verified_at' => $status === 'paid' ? $order->paid_at : null,
                'verified_by' => $status === 'paid' ? $admin?->id : null,
                'created_at' => $when,
                'updated_at' => $when,
            ]);

            // Paid quiz/bundle orders grant access, so the Customers/Access views line up.
            if ($status === 'paid') {
                if ($item['type'] === 'quiz') {
                    $this->grantQuiz($buyer->id, $item['model']->id, $order->id, $order->paid_at);
                } elseif ($item['type'] === 'bundle') {
                    foreach ($item['model']->quizzes()->pluck('quizzes.id') as $qid) {
                        $this->grantQuiz($buyer->id, (int) $qid, $order->id, $order->paid_at);
                    }
                }
            }
        }
    }

    private function grantQuiz(int $userId, int $quizId, int $orderId, $when): void
    {
        if (QuizAccess::where('user_id', $userId)->where('quiz_id', $quizId)->exists()) {
            return;
        }
        QuizAccess::forceCreate([
            'user_id' => $userId,
            'quiz_id' => $quizId,
            'order_id' => $orderId,
            'status' => 'active',
            'granted_at' => $when,
        ]);
    }
}
