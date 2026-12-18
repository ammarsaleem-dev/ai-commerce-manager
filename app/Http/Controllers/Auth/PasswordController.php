<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use App\Services\PasswordHistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('auth/change-password');
    }

    public function update(
        Request $request,
        PasswordHistoryService $passwordHistory,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();

        if ($passwordHistory->hasBeenUsed($user, $validated['password'])) {
            throw ValidationException::withMessages([
                'password' => __('You cannot reuse any of your last five passwords.'),
            ]);
        }

        $user->password = $validated['password'];
        $user->save();

        $activityLog->record(
            event: 'auth.password_changed',
            subject: $user,
            properties: ['username' => $user->username],
            description: 'User changed their password.',
            actor: $user,
        );

        return back()->with('success', __('Password changed successfully.'));
    }
}
