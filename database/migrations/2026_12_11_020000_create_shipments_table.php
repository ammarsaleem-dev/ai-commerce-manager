<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('delivery_company_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('delivery_rate_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('tracking_number')->nullable()->index();
            $table->string('status', 50)->default('pending')->index();

            // Recipient and delivery address snapshots from the order.
            $table->string('recipient_name');
            $table->string('recipient_phone');
            $table->string('recipient_alternate_phone')->nullable();
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->text('address')->nullable();

            // Financial snapshots in the order currency.
            $table->decimal('cod_amount', 15, 2)->default(0);
            $table->decimal('shipping_fee', 15, 2)->default(0);

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['order_id', 'created_at']);
            $table->index(['delivery_company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};