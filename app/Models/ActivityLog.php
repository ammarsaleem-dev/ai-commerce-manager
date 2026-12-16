<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class ActivityLog extends Model
{
    /**
     * Activity logs are append-only and do not have an updated_at column.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Attributes that may be assigned by the logging service.
     *
     * @var list<string>
     */
    protected $fillable = [
        'actor_id',
        'event',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Activity logs are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Activity logs cannot be deleted.');
        });
    }

    /**
     * The user who performed the action, if their account still exists.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * The model affected by the action, when applicable.
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Cast structured data and timestamps.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
