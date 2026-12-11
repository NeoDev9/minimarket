<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleSession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');
        $user = $guard->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->active_session_id === null) {
            $sessionId = $request->session()->getId();

            $claimed = User::query()->whereKey($user->id)->whereNull('active_session_id')
                ->update(['active_session_id' => $sessionId]);

            if ($claimed === 1) {
                $request->session()->put('auth.active_session_id', $sessionId);
            }

            $user->refresh();
        }

        if ($user->active_session_id !== $request->session()->get('auth.active_session_id')) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Tu sesión se cerró porque se inició sesión en otro dispositivo.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 401);
            }

            return redirect()->route('login')->with('status', $message);
        }

        return $next($request);
    }
}
