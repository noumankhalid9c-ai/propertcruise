<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAccountStatus
{
    /**
     * Handle an incoming request and ensure user account status is valid.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            if ($user->isSuspended()) {
                if (! $request->expectsJson()) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return redirect('/suspended')->with('error', 'Your account has been suspended by an administrator.');
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been suspended. Please contact platform support.',
                ], 403);
            }

            if ($user->isInactive()) {
                if (! $request->expectsJson()) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return redirect('/login')->with('error', 'Your account has been deactivated. Please contact your company administrator.');
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Your account is currently inactive.',
                ], 403);
            }

            if ($user->isPendingVerification() && ! $user->hasVerifiedEmail()) {
                if (! $request->expectsJson() && ! $request->is('email/*', 'logout')) {
                    return redirect()->route('verification.notice');
                }
            }
        }

        return $next($request);
    }
}

