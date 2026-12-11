<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('items_discount_total', 12, 2)->default(0)->after('subtotal');
            $table->decimal('order_discount_total', 12, 2)->default(0)->after('items_discount_total');
        });

        // Preserve the meaning of existing combined discounts by splitting them
        // into item discounts and the remaining order-level discount.
        DB::table('orders')
            ->select(['id', 'discount_total'])
            ->orderBy('id')
            ->chunkById(100, function ($orders) {
                foreach ($orders as $order) {
                    $itemsDiscount = (float) DB::table('order_items')
                        ->where('order_id', $order->id)
                        ->sum('discount_amount');

                    $combinedDiscount = (float) $order->discount_total;
                    $orderDiscount = max(0, $combinedDiscount - $itemsDiscount);

                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'items_discount_total' => $itemsDiscount,
                            'order_discount_total' => $orderDiscount,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['items_discount_total', 'order_discount_total']);
        });
    }
};
