<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Writes login problems to the security log.
 * Laravel finds the handle... methods automatically.
 */
class LogSecurityEvents
{
    public function handleFailedLogin(Failed $event): void
    {
        // The credentials also contain the password, so we only take the email.
        Log::channel('security')->warning('Failed login', [
            'email' => Str::limit((string) ($event->credentials['email'] ?? ''), 255),
            'user_id' => $event->user?->getAuthIdentifier(),
            'ip' => request()->ip(),
        ]);
    }

    public function handleBlockedLogin(Lockout $event): void
    {
        Log::channel('security')->warning('Blocked login: too many attempts', [
            'email' => Str::limit((string) $event->request->input('email'), 255),
            'ip' => $event->request->ip(),
        ]);
    }
}
