<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasswordHistoryService
{
    /**
     * Determine whether a plain-text password matches the current password
     * or one of the five most recently stored password hashes.
     */
    public function hasBeenUsed(User $user, string $plainPassword): bool
    {
        if (Hash::check($plainPassword, $user->password)) {
            return true;
        }

        return DB::table('password_histories')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->pluck('password_hash')
            ->contains(fn (string $hash): bool => Hash::check($plainPassword, $hash));
    }

    /**
     * Store the current password hash and retain only the latest five entries.
     */
    public function recordCurrentPassword(User $user): void
    {
        if (! $user->exists || ! filled($user->password)) {
            return;
        }

        DB::table('password_histories')->insert([
            'user_id' => $user->id,
            'password_hash' => $user->password,
            'created_at' => now(),
        ]);

        $idsToKeep = DB::table('password_histories')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->pluck('id');

        DB::table('password_histories')
            ->where('user_id', $user->id)
            ->whereNotIn('id', $idsToKeep)
            ->delete();
    }
}
