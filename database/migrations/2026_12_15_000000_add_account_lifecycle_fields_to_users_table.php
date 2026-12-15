<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')
                ->default(true)
                ->after('primary_role_id')
                ->index();

            $table->timestamp('expires_at')
                ->nullable()
                ->after('is_active')
                ->index();

            $table->timestamp('deactivated_at')
                ->nullable()
                ->after('expires_at');

            $table->foreignId('deactivated_by')
                ->nullable()
                ->after('deactivated_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reactivated_at')
                ->nullable()
                ->after('deactivated_by');

            $table->foreignId('reactivated_by')
                ->nullable()
                ->after('reactivated_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deactivated_by');
            $table->dropConstrainedForeignId('reactivated_by');
            $table->dropIndex(['is_active']);
            $table->dropIndex(['expires_at']);
            $table->dropColumn([
                'is_active',
                'expires_at',
                'deactivated_at',
                'deactivated_by',
                'reactivated_at',
                'reactivated_by',
            ]);
        });
    }
};
