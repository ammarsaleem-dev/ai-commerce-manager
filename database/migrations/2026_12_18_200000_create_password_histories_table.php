<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('password_hash');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });

        // Preserve each existing account's current password as its first history entry.
        DB::table('users')
            ->select(['id', 'password'])
            ->orderBy('id')
            ->chunk(100, function ($users): void {
                $now = now();

                DB::table('password_histories')->insert(
                    $users->map(fn ($user) => [
                        'user_id' => $user->id,
                        'password_hash' => $user->password,
                        'created_at' => $now,
                    ])->all(),
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_histories');
    }
};
