<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AccessService;
use App\Support\GuestToken;
use Illuminate\Auth\Events\Login;

/** Auto-discovered. When a visitor logs in or registers, their guest quiz attempts join their account. */
class ClaimGuestAttempts
{
    public function __construct(private AccessService $access) {}

    public function handle(Login $event): void
    {
        if (($token = GuestToken::peek()) && $event->user instanceof User) {
            $this->access->claimGuestAttempts($event->user, $token);
        }
    }
}
