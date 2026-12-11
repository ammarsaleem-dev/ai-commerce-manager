<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('shipment_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('attempt_number');
            $table->timestamp('attempted_at');
            $table->string('result', 30)->default('failed');
            $table->string('failure_reason')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['shipment_id', 'attempt_number']);
            $table->index(['shipment_id', 'attempted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_attempts');
    }
};