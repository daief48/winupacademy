<?php

namespace App\Models;

use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    use HasFactory;

    /** `used_count` is maintained by EnrollmentService only. */
    protected $fillable = [
        'code', 'type', 'value', 'course_id', 'min_amount', 'max_discount',
        'usage_limit', 'per_user_limit', 'starts_at', 'expires_at', 'is_active',
    ];

    protected $attributes = ['used_count' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'decimal:2',
            'min_amount' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public static function normaliseCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    protected function code(): Attribute
    {
        return Attribute::set(fn (string $value) => self::normaliseCode($value));
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
