<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    /**
     * Append an activity record for an application action.
     *
     * Callers should pass only safe, non-secret values in properties.
     */
    public function record(
        string $event,
        ?Model $subject = null,
        array $properties = [],
        ?string $description = null,
        ?User $actor = null,
    ): ActivityLog {
        $request = request();

        return ActivityLog::create([
            'actor_id' => ($actor ?? Auth::user())?->getAuthIdentifier(),
            'event' => $event,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }
}
