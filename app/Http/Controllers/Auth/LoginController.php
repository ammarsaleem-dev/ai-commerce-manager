<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 6;

    private const LOCK_MINUTES = 15;

    public function create(): Response
    {
        return Inertia::render('auth/login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $result = DB::transaction(function () use ($credentials): array {
            $user = User::query()
                ->where('username', $credentials['username'])
                ->lockForUpdate()
                ->first();

            if (
                $user === null
                || ! $user->is_active
                || ($user->expires_at !== null && $user->expires_at->isPast())
            ) {
                return ['user' => null, 'locked' => false];
            }

            if ($user->locked_until !== null && $user->locked_until->isFuture()) {
                return ['user' => null, 'locked' => true];
            }

            // Expired locks are cleared before processing the next attempt.
            if ($user->locked_until !== null) {
                $user->failed_login_attempts = 0;
                $user->locked_until = null;
            }

            if (! Hash::check($credentials['password'], $user->password)) {
                $user->failed_login_attempts++;

                if ($user->failed_login_attempts >= self::MAX_FAILED_ATTEMPTS) {
                    $user->locked_until = now()->addMinutes(self::LOCK_MINUTES);
                }

                $user->save();

                return [
                    'user' => null,
                    'locked' => $user->locked_until !== null,
                ];
            }

            $user->failed_login_attempts = 0;
            $user->locked_until = null;
            $user->save();

            return ['user' => $user, 'locked' => false];
        });

        if ($result['user'] === null) {
            app(ActivityLogService::class)->record(
                'auth.login_failed',
                properties: ['username' => $credentials['username']],
                description: 'A login attempt failed.',
                actor: null,
            );

            throw ValidationException::withMessages([
                'username' => __('Invalid username or password.'),
            ]);
        }

        /** @var User $user */
        $user = $result['user'];

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        app(ActivityLogService::class)->record(
            'auth.login_succeeded',
            subject: $user,
            properties: ['username' => $user->username],
            description: 'User logged in successfully.',
            actor: $user,
        );

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null) {
            app(ActivityLogService::class)->record(
                'auth.logout',
                subject: $user,
                properties: ['username' => $user->username],
                description: 'User logged out.',
                actor: $user,
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
