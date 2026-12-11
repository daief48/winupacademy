<?php

namespace App\Services\Payments;

enum SettlementOutcome: string
{
    case Paid = 'paid';
    case Review = 'review';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Pending = 'pending';
    /** The callback could not be tied to a verified remote transaction; nothing was changed. */
    case Ignored = 'ignored';
}
