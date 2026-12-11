<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $fillable = [
        'order_id',
        'delivery_company_id',
        'delivery_rate_id',
        'tracking_number',
        'status',
        'recipient_name',
        'recipient_phone',
        'recipient_alternate_phone',
        'province',
        'city',
        'address',
        'cod_amount',
        'shipping_fee',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'cod_amount' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function deliveryCompany(): BelongsTo
    {
        return $this->belongsTo(DeliveryCompany::class);
    }

    public function deliveryRate(): BelongsTo
    {
        return $this->belongsTo(DeliveryRate::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ShipmentStatusHistory::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ShipmentAttempt::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}