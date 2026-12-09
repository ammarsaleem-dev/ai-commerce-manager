<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            // Parent order
            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            // Original product reference
            $table->foreignId('product_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Product information snapshot
            $table->string('product_name');
            $table->string('product_sku')->nullable();

            // Quantity and pricing
            $table->decimal('quantity', 12, 3)->default(1);

            $table->decimal('unit_price', 15, 2)->default(0);

            $table->decimal('discount_amount', 15, 2)->default(0);

            $table->decimal('line_total', 15, 2)->default(0);

            $table->timestamps();

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};