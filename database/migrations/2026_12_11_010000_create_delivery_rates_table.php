<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_company_id')
                ->constrained()
                ->restrictOnDelete();
            $table->string('province', 100);
            // Empty city means this rate applies to the whole province.
            $table->string('city', 100)->default('');
            $table->unsignedInteger('fee');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(
                ['delivery_company_id', 'province', 'city'],
                'delivery_rates_company_province_city_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_rates');
    }
};
