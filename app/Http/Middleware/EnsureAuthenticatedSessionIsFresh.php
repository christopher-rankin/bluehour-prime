<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticatedSessionIsFresh
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = $request->user();
        $timeoutMinutes = $user?->inactivityTimeoutMinutes() ?? (int) config('session.lifetime', 120);
        $lastActivityAt = (int) $request->session()->get('auth.last_activity_at', 0);
        $now = now()->timestamp;

        if ($lastActivityAt > 0 && ($now - $lastActivityAt) >= ($timeoutMinutes * 60)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'expired' => true,
                    'message' => 'Signed out after inactivity.',
                    'redirect_url' => route('login'),
                ], 401);
            }

            return redirect()->guest(route('login'))->with('status', 'Signed out after inactivity.');
        }

        $request->session()->put('auth.last_activity_at', $now);
        $request->session()->put('auth.inactivity_timeout_minutes', $timeoutMinutes);

        return $next($request);
    }
}
