<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    public function record(
        ?User $actor,
        string $action,
        ?string $entityType,
        ?int $entityId,
        array $metadata = [],
        ?string $ip = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip' => $ip,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}