<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Enums\Subscriptions\SubscriptionStatus;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Users\UserMaster;
use App\Models\Users\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionActivationService
{
    /**
     * Ativa uma assinatura de forma idempotente.
     *
     * $operationId identifica unicamente a operação de ativação.
     * Se já existir um audit log com o mesmo operation_id e event_type
     * subscription.activated, a operação é considerada já executada e
     * nada é feito (idempotência — regra 9).
     */
    public function activate(
        CompanySubscription $subscription,
        string $operationId,
        AuditOrigin $origin,
        ?User $user = null,
        ?UserMaster $userMaster = null,
        ?string $justification = null,
        array $metadata = [],
    ): CompanySubscription {
        return DB::transaction(function () use (
            $subscription,
            $operationId,
            $origin,
            $user,
            $userMaster,
            $justification,
            $metadata
        ) {
            // Idempotência: já foi ativada com este operation_id?
            $already = SubscriptionAuditLog::query()
                ->where('company_subscription_id', $subscription->id)
                ->where('event_type', SubscriptionEventType::SubscriptionActivated)
                ->where('metadata->operation_id', $operationId)
                ->exists();

            if ($already) {
                return $subscription->fresh();
            }

            if (! $subscription->status instanceof SubscriptionStatus) {
                throw ValidationException::withMessages([
                    'status' => ['Status da assinatura inválido.'],
                ]);
            }

            $previous = $subscription->status;
            $now = Carbon::now();

            // Define o período vigente conforme o caso
            $isTrial = $subscription->trial_ends_at !== null
                && $subscription->trial_ends_at->isFuture()
                && in_array($previous, [SubscriptionStatus::Pending, SubscriptionStatus::Trialing], true);

            $isCourtesy = $subscription->courtesy_granted_by !== null
                && ($subscription->courtesy_ends_at === null
                    || $subscription->courtesy_ends_at->isFuture());

            $newStatus = match (true) {
                $isCourtesy => SubscriptionStatus::Active,
                $isTrial => SubscriptionStatus::Trialing,
                default => SubscriptionStatus::Active,
            };

            $updates = [
                'status' => $newStatus,
            ];

            // Período de vigência (regras 23–24)
            if ($newStatus === SubscriptionStatus::Trialing) {
                // Durante o teste, o período vigente é o próprio teste
                $updates['current_period_start'] = $updates['current_period_start']
                    ?? $now;
                $updates['current_period_end'] = $updates['current_period_end']
                    ?? $subscription->trial_ends_at;
            } elseif ($newStatus === SubscriptionStatus::Active) {
                if ($subscription->current_period_start === null) {
                    $updates['current_period_start'] = $now;
                }
                if ($subscription->current_period_end === null) {
                    $updates['current_period_end'] = $this->computePeriodEnd(
                        $subscription,
                        $updates['current_period_start'] ?? $subscription->current_period_start ?? $now
                    );
                }
            }

            $subscription->update($updates);

            // Auditoria (regra 104)
            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::SubscriptionActivated,
                'previous_state' => [
                    'status' => $previous->value,
                ],
                'new_state' => [
                    'status' => $subscription->status->value,
                    'current_period_start' => optional($subscription->current_period_start)->toIso8601String(),
                    'current_period_end' => optional($subscription->current_period_end)->toIso8601String(),
                ],
                'origin' => $origin,
                'user_id' => $user?->id,
                'user_master_id' => $userMaster?->id,
                'justification' => $justification,
                'metadata' => array_merge($metadata, [
                    'operation_id' => $operationId,
                ]),
            ]);

            return $subscription->fresh();
        });
    }

    /**
     * Calcula o fim do período vigente conforme billing_interval
     * (regras 23–24, 57–59).
     */
    private function computePeriodEnd(
        CompanySubscription $subscription,
        Carbon $start
    ): Carbon {
        $referenceDay = $subscription->billing_day ?? $start->day;

        if ($subscription->billing_interval === 'yearly') {
            $end = $start->copy()->addYearNoOverflow();

            // Preserva o dia original de referência (regra 58)
            if ($referenceDay > $end->daysInMonth) {
                $end->day($end->daysInMonth);
            } else {
                $end->day($referenceDay);
            }

            return $end;
        }

        // monthly
        $end = $start->copy()->addMonthNoOverflow();

        // Meses curtos: usa o último dia disponível (regra 57)
        // mas preserva a referência original para o próximo ciclo (regra 58)
        if ($referenceDay > $end->daysInMonth) {
            $end->day($end->daysInMonth);
        } else {
            $end->day($referenceDay);
        }

        return $end;
    }
}