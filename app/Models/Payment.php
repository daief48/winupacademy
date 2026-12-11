<?php

namespace App\Models;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    /** Payment state is set by server code only: create with Payment::forceCreate([...]). */
    protected $fillable = [];

    protected $hidden = ['payload'];

    protected $attributes = ['status' => 'initiated', 'currency' => 'BDT'];

    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    /** Use this on manually typed TrxIDs before storing or searching. */
    public static function normaliseTrxId(string $trxId): string
    {
        return strtoupper(preg_replace('/\s+/', '', $trxId));
    }

    /** Empty strings become NULL so they never collide in the unique indexes. */
    protected function transactionId(): Attribute
    {
        return Attribute::set(fn (?string $value) => filled($value) ? trim($value) : null);
    }

    protected function gatewayPaymentId(): Attribute
    {
        return Attribute::set(fn (?string $value) => filled($value) ? trim($value) : null);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
