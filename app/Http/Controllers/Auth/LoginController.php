<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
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

        if (! Auth::attempt(
            [
                'username' => $credentials['username'],
                'password' => $credentials['password'],
                'is_active' => true,
                'expires_at' => static fn (Builder $query) => $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()),
            ],
            $request->boolean('remember')
        )) {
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

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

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
