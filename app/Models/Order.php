<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    /** Amounts and status are server-computed: create with Order::forceCreate([...]). */
    protected $fillable = [];

    protected $attributes = ['status' => 'pending', 'currency' => 'BDT', 'discount' => 0];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'coupon_counted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_number ??= self::generateOrderNumber();
        });
    }

    public static function generateOrderNumber(): string
    {
        do {
            $number = 'WU-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
        } while (self::where('order_number', $number)->exists());

        return $number;
    }

    public function isPaid(): bool
    {
        return $this->status === OrderStatus::Paid;
    }

    /** A standalone-quiz purchase rather than a course purchase. */
    public function isForQuiz(): bool
    {
        return $this->quiz_id !== null;
    }

    /** A quiz-bundle (package) purchase: unlocks several quizzes at once. */
    public function isForBundle(): bool
    {
        return $this->quiz_bundle_id !== null;
    }

    /** A (no-login) course purchase. */
    public function isForCourse(): bool
    {
        return $this->course_id !== null;
    }

    /** A PDF-document purchase (manual payment, same flow as a paid quiz). */
    public function isForPdf(): bool
    {
        return $this->pdf_id !== null;
    }

    /** Buyer name for display: the account holder (quiz/bundle) or the guest buyer (course). */
    public function buyerName(): ?string
    {
        return $this->user?->name ?? $this->buyer_name;
    }

    public function buyerPhone(): ?string
    {
        return $this->user?->phone ?? $this->buyer_phone;
    }

    public function buyerEmail(): ?string
    {
        return $this->user?->email ?? $this->buyer_email;
    }

    /** What the order bought, for display: the quiz, bundle or course title. */
    public function itemTitle(): ?string
    {
        return match (true) {
            $this->isForBundle() => $this->bundle?->title,
            $this->isForQuiz() => $this->quiz?->title,
            $this->isForPdf() => $this->pdf?->title,
            default => $this->course?->title,
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(QuizBundle::class, 'quiz_bundle_id');
    }

    public function pdf(): BelongsTo
    {
        return $this->belongsTo(Pdf::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }
}
