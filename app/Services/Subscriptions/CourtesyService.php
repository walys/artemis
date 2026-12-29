<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Enums\Subscriptions\SubscriptionStatus;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Users\UserMaster;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourtesyService
{
    public function __construct(
        private SubscriptionActivationService $activation
    ) {}

    /**
     * Concede cortesia a uma assinatura (regras 6–8, 10, 77).
     *
     * $days = null → cortesia indeterminada (regra 8)
     * $days = 30|60|90|int → cortesia com prazo (regra 7)
     */
    public function grant(
        CompanySubscription $subscription,
        UserMaster $master,
        ?int $days,
        string $justification,
    ): CompanySubscription {
        if ($days !== null && $days <= 0) {
            throw ValidationException::withMessages([
                'days' => ['O prazo da cortesia deve ser maior que zero.'],
            ]);
        }

        if (trim($justification) === '') {
            throw ValidationException::withMessages([
                'justification' => ['Informe a justificativa da cortesia.'],
            ]);
        }

        return DB::transaction(function () use (
            $subscription,
            $master,
            $days,
            $justification
        ) {
            $now = Carbon::now();
            $endsAt = $days !== null ? $now->copy()->addDays($days) : null;

            $previous = [
                'status' => $subscription->status?->value,
                'courtesy_ends_at' => optional($subscription->courtesy_ends_at)->toIso8601String(),
                'courtesy_granted_by' => $subscription->courtesy_granted_by,
                'courtesy_reason' => $subscription->courtesy_reason,
            ];

            $subscription->update([
                'courtesy_ends_at' => $endsAt,
                'courtesy_granted_by' => $master->id,
                'courtesy_reason' => $justification,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::CourtesyGranted,
                'previous_state' => $previous,
                'new_state' => [
                    'courtesy_ends_at' => optional($endsAt)->toIso8601String(),
                    'courtesy_granted_by' => $master->id,
                    'courtesy_reason' => $justification,
                ],
                'origin' => AuditOrigin::Master,
                'user_master_id' => $master->id,
                'justification' => $justification,
                'metadata' => [
                    'days' => $days,
                    'is_indefinite' => $days === null,
                ],
            ]);

            // Ativa a assinatura (regra 9) — cortesia dá acesso
            // operation_id único por concessão
            $operationId = 'courtesy-grant:'.$subscription->id.':'.now()->timestamp;

            $subscription = $this->activation->activate(
                subscription: $subscription,
                operationId: $operationId,
                origin: AuditOrigin::Master,
                userMaster: $master,
                justification: 'Ativação por cortesia concedida pelo Master.',
            );

            return $subscription->fresh();
        });
    }

    /**
     * Prorroga cortesia existente (P6).
     * Cada prorrogação é um evento auditado separado.
     */
    public function extend(
        CompanySubscription $subscription,
        UserMaster $master,
        int $days,
        string $justification,
    ): CompanySubscription {
        if ($days <= 0) {
            throw ValidationException::withMessages([
                'days' => ['O prazo de prorrogação deve ser maior que zero.'],
            ]);
        }

        if (trim($justification) === '') {
            throw ValidationException::withMessages([
                'justification' => ['Informe a justificativa da prorrogação.'],
            ]);
        }

        return DB::transaction(function () use (
            $subscription,
            $master,
            $days,
            $justification
        ) {
            // Só prorroga cortesia com prazo definido
            if ($subscription->courtesy_ends_at === null) {
                throw ValidationException::withMessages([
                    'courtesy_ends_at' => [
                        'Não é possível prorrogar cortesia indeterminada. Revogue ou conceda nova cortesia.',
                    ],
                ]);
            }

            $now = Carbon::now();
            $base = $subscription->courtesy_ends_at->isFuture()
                ? $subscription->courtesy_ends_at->copy()
                : $now->copy();

            $newEndsAt = $base->addDays($days);

            $previous = [
                'courtesy_ends_at' => $subscription->courtesy_ends_at->toIso8601String(),
            ];

            $subscription->update([
                'courtesy_ends_at' => $newEndsAt,
                'courtesy_reason' => $justification,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::CourtesyExtended,
                'previous_state' => $previous,
                'new_state' => [
                    'courtesy_ends_at' => $newEndsAt->toIso8601String(),
                    'courtesy_reason' => $justification,
                ],
                'origin' => AuditOrigin::Master,
                'user_master_id' => $master->id,
                'justification' => $justification,
                'metadata' => [
                    'days' => $days,
                ],
            ]);

            return $subscription->fresh();
        });
    }

    /**
     * Revoga cortesia antes do prazo (Master).
     */
    public function revoke(
        CompanySubscription $subscription,
        UserMaster $master,
        string $justification,
    ): CompanySubscription {
        if (trim($justification) === '') {
            throw ValidationException::withMessages([
                'justification' => ['Informe a justificativa da revogação.'],
            ]);
        }

        return DB::transaction(function () use (
            $subscription,
            $master,
            $justification
        ) {
            $previous = [
                'status' => $subscription->status?->value,
                'courtesy_ends_at' => optional($subscription->courtesy_ends_at)->toIso8601String(),
            ];

            $subscription->update([
                'courtesy_ends_at' => null,
                'courtesy_reason' => $justification,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::CourtesyRevoked,
                'previous_state' => $previous,
                'new_state' => [
                    'courtesy_ends_at' => null,
                    'courtesy_reason' => $justification,
                ],
                'origin' => AuditOrigin::Master,
                'user_master_id' => $master->id,
                'justification' => $justification,
            ]);

            // Se a assinatura estava ativa apenas por cortesia,
            // o job de expiração (B4) vai tratá-la. Aqui só removemos
            // a cortesia; não mudamos status automaticamente para não
            // interromper acesso de quem tem período pago vigente.
            return $subscription->fresh();
        });
    }
}