<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Order identification
            $table->string('order_number')->unique();

            // Customer relationship
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Order source
            $table->string('channel', 50)->default('manual');

            // Order status
            $table->string('status', 50)->default('new')->index();

            // Customer information snapshot
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_alternate_phone')->nullable();

            // Delivery address snapshot
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->text('address')->nullable();

            // Financial information
            $table->string('currency', 3)->default('IQD');

            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_total', 15, 2)->default(0);
            $table->decimal('delivery_fee', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);

            // Additional information
            $table->text('notes')->nullable();

            // User who created the order
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
            $table->index(['channel', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};