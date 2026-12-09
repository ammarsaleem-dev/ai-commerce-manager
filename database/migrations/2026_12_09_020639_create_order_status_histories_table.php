<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();

            // Related order
            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            // Status transition
            $table->string('old_status', 50)->nullable();
            $table->string('new_status', 50);

            // Reason or additional information
            $table->text('notes')->nullable();

            // User who changed the status
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};