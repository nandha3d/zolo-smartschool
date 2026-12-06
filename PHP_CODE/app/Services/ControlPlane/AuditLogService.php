<?php

namespace App\Services\ControlPlane;

use App\Models\ControlPlane\SaasAuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public function record(
        string $action,
        ?int $schoolId = null,
        ?string $entityType = null,
        string|int|null $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?int $impersonatedUserId = null
    ): SaasAuditLog {
        $user = Auth::user();
        $role = $user?->roles?->first()?->name ?? 'System';
        $req = request();

        return SaasAuditLog::create([
            'actor_id' => $user?->id,
            'actor_role' => $role,
            'impersonated_user_id' => $impersonatedUserId,
            'school_id' => $schoolId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId !== null ? (string) $entityId : null,
            'before_json' => $before,
            'after_json' => $after,
            'reason' => $reason,
            'ip_address' => $req?->ip(),
            'user_agent' => substr((string) ($req?->userAgent() ?? ''), 0, 512),
            'correlation_id' => $req?->header('X-Correlation-ID'),
            'created_at' => now(),
        ]);
    }
}
