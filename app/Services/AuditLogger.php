<?php

namespace App\Services;

use App\Models\Tenant\AuditLog;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * Record an immutable audit log entry in the tenant's database.
     */
    public static function record(
        string $actionType,
        string $targetEntity,
        string $targetId,
        ?array $oldState = null,
        ?array $newState = null,
        ?string $userId = null
    ): AuditLog {
        $actorId = $userId ?? auth()->id();

        return AuditLog::create([
            'user_id' => $actorId,
            'action_type' => $actionType,
            'target_entity' => $targetEntity,
            'target_id' => $targetId,
            'old_state' => $oldState,
            'new_state' => $newState,
            'ip_address' => Request::ip() ?? '127.0.0.1',
            'user_agent' => substr(Request::userAgent() ?? 'System', 0, 255),
            'recorded_at' => now(),
        ]);
    }
}
