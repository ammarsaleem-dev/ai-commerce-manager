<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentAttempt extends Model
{
    protected $fillable = [
        'shipment_id',
        'attempt_number',
        'attempted_at',
        'result',
        'failure_reason',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'attempted_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}