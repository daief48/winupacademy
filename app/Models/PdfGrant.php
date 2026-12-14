<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's entitlement to read one paid PDF, granted when the admin approves their manual payment.
 * `is_active` on the user plus one active row here is what unlocks a premium document.
 */
class PdfGrant extends Model
{
    protected $table = 'pdf_grants';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pdf(): BelongsTo
    {
        return $this->belongsTo(Pdf::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
