<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Users\User;
use App\Models\Users\UserMaster;

class AuditService
{
    /**
     * Registra um evento de auditoria (regras 101–104).
     *
     * Imutável: sempre cria um novo log; nunca atualiza.
     * Correções = novo evento (regra 102).
     */
    public function log(
        int $companyId,
        ?int $companySubscriptionId,
        SubscriptionEventType $eventType,
        AuditOrigin $origin,
        ?array $previousState = null,
        ?array $newState = null,
        ?User $user = null,
        ?UserMaster $userMaster = null,
        ?string $justification = null,
        array $metadata = [],
    ): SubscriptionAuditLog {
        return SubscriptionAuditLog::create([
            'company_id' => $companyId,
            'company_subscription_id' => $companySubscriptionId,
            'event_type' => $eventType,
            'previous_state' => $previousState,
            'new_state' => $newState,
            'origin' => $origin,
            'user_id' => $user?->id,
            'user_master_id' => $userMaster?->id,
            'justification' => $justification,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Atalho para log a partir da assinatura.
     */
    public function logForSubscription(
        CompanySubscription $subscription,
        SubscriptionEventType $eventType,
        AuditOrigin $origin,
        ?array $previousState = null,
        ?array $newState = null,
        ?User $user = null,
        ?UserMaster $userMaster = null,
        ?string $justification = null,
        array $metadata = [],
    ): SubscriptionAuditLog {
        return $this->log(
            companyId: $subscription->company_id,
            companySubscriptionId: $subscription->id,
            eventType: $eventType,
            origin: $origin,
            previousState: $previousState,
            newState: $newState,
            user: $user,
            userMaster: $userMaster,
            justification: $justification,
            metadata: $metadata,
        );
    }
}