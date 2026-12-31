<?php

namespace App\Services\Audit;

use App\Enums\Subscriptions\AuditOrigin;
use App\Models\Audit\AuditLog;
use App\Models\Users\User;
use App\Models\Users\UserMaster;

class AuditLogService
{
    /**
     * Registra um evento de auditoria genérico (imutável).
     */
    public function log(
        string $event,
        AuditOrigin $origin = AuditOrigin::System,
        ?User $user = null,
        ?UserMaster $userMaster = null,
        ?int $companyId = null,
        ?string $auditableType = null,
        ?int $auditableId = null,
        ?string $description = null,
        ?array $previousState = null,
        ?array $newState = null,
        array $metadata = [],
    ): AuditLog {
        return AuditLog::create([
            'event' => $event,
            'origin' => $origin->value,
            'user_id' => $user?->id,
            'user_master_id' => $userMaster?->id,
            'company_id' => $companyId,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'description' => $description,
            'previous_state' => $previousState,
            'new_state' => $newState,
            'metadata' => $metadata,
        ]);
    }
}