<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RegisterActiveSession
{
    /**
     * Keep a stable login identifier even when Fortify regenerates the session ID.
     */
    public function handle(Login $event): void
    {
        if ($event->guard !== 'web' || ! $event->user instanceof User) {
            return;
        }

        /** @var SessionGuard $guard */
        $guard = Auth::guard($event->guard);
        $sessionId = Str::random(40);

        $event->user->forceFill([
            'active_session_id' => $sessionId,
            'remember_token' => Str::random(60),
        ])->saveQuietly();

        session()->put('auth.active_session_id', $sessionId);

        if ($event->remember) {
            $guard->getCookieJar()->queue($guard->getCookieJar()->make(
                $guard->getRecallerName(),
                $event->user->getAuthIdentifier().'|'.$event->user->getRememberToken().'|'.$guard->hashPasswordForCookie($event->user->getAuthPassword()),
                config('auth.guards.web.remember', 576000),
            ));
        }
    }
}
