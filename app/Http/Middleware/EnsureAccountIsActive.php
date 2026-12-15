<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isExpired = $user?->expires_at !== null
            && $user->expires_at->lessThanOrEqualTo(now());

        if ($user && (! $user->is_active || $isExpired)) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => __('Your account is no longer available. Please contact an administrator.'),
                ]);
        }

        return $next($request);
    }
}
