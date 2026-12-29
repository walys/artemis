<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Enums\Subscriptions\SubscriptionStatus;
use App\Models\Plans\Plan;
use App\Models\Plans\PlanPrice;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\User;
use App\Models\Users\UserMaster;
use App\Services\Subscriptions\Support\CycleCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionSwapService
{
    public function __construct(
        private SubscriptionActivationService $activation,
    ) {}

    /**
     * Troca a assinatura responsável da empresa por uma nova (P4, regra 34.1).
     *
     * - Cria uma nova assinatura com o plano/preço informados.
     * - Encerra a assinatura anterior no mesmo instante.
     * - Vincula as duas (replaces_subscription_id / replaced_by_subscription_id).
     * - A nova nasce active (ou trialing, se grantTrial = true).
     * - A empresa nunca fica sem assinatura responsável (regra 34).
     * - Auditoria completa (regra 104).
     *
     * @param bool $grantTrial Conceder teste de 14 dias na nova assinatura
     *                         (exceção do Master — regra 38). Padrão: false (regra 37).
     */
    public function swap(
        CompanySubscription $current,
        int $newPlanId,
        int $newPlanPriceId,
        AuditOrigin $origin,
        ?User $user = null,
        ?UserMaster $master = null,
        ?string $justification = null,
        bool $grantTrial = false,
    ): CompanySubscription {
        return DB::transaction(function () use (
            $current,
            $newPlanId,
            $newPlanPriceId,
            $origin,
            $user,
            $master,
            $justification,
            $grantTrial
        ) {
            // Só troca assinatura que está acessível ou pending
            // (não troca assinatura já encerrada/terminal)
            if ($current->status->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => [
                        'Não é possível trocar uma assinatura já encerrada. Use a recontratação (regra 36).',
                    ],
                ]);
            }

            $newPlan = $this->resolvePlan($newPlanId);
            $newPrice = $this->resolvePrice($newPlan->id, $newPlanPriceId);

            $now = Carbon::now();

            // Fim do primeiro ciclo da nova assinatura
            $firstCycleEnd = CycleCalendar::nextCycleEnd(
                $now,
                $newPrice->billing_interval,
                $now->day
            );

            // Teste opcional (regra 38 — exceção do Master)
            $trialEndsAt = $grantTrial
                ? $now->copy()->addDays(14)
                : null;

            // Período vigente da nova assinatura
            $periodStart = $grantTrial ? $trialEndsAt : $now;
            $periodEnd = $firstCycleEnd;

            // 1) Encerra a assinatura anterior
            $previousStatus = $current->status;
            $endedStatus = $previousStatus === SubscriptionStatus::Trialing
                ? SubscriptionStatus::Expired
                : SubscriptionStatus::Canceled;

            $current->update([
                'status' => $endedStatus,
                'ended_at' => $now,
                'cancel_at_period_end' => false,
            ]);

            // 2) Cria a nova assinatura
            $new = CompanySubscription::create([
                'company_id' => $current->company_id,
                'plan_id' => $newPlan->id,
                'replaces_subscription_id' => $current->id,
                'currency' => $newPrice->currency,
                'billing_interval' => $newPrice->billing_interval,
                'amount' => $newPrice->amount,
                'status' => $grantTrial
                    ? SubscriptionStatus::Trialing
                    : SubscriptionStatus::Active,
                'started_at' => $now,
                'trial_ends_at' => $trialEndsAt,
                'current_period_start' => $periodStart,
                'current_period_end' => $periodEnd,
                'first_billing_adjustment_applied' => false,
                'billing_day' => $now->day,
                'billing_day_defined_at' => $now,
            ]);

            // 3) Vincula a anterior à nova
            $current->update([
                'replaced_by_subscription_id' => $new->id,
            ]);

            // 4) Auditoria — encerramento da anterior
            SubscriptionAuditLog::create([
                'company_id' => $current->company_id,
                'company_subscription_id' => $current->id,
                'event_type' => SubscriptionEventType::SubscriptionSwapped,
                'previous_state' => [
                    'status' => $previousStatus->value,
                    'plan_id' => $current->plan_id,
                ],
                'new_state' => [
                    'status' => $endedStatus->value,
                    'ended_at' => $now->toIso8601String(),
                    'replaced_by_subscription_id' => $new->id,
                ],
                'origin' => $origin,
                'user_id' => $user?->id,
                'user_master_id' => $master?->id,
                'justification' => $justification,
                'metadata' => [
                    'swap' => true,
                    'new_subscription_id' => $new->id,
                    'grant_trial' => $grantTrial,
                ],
            ]);

            // 5) Auditoria — criação da nova
            SubscriptionAuditLog::create([
                'company_id' => $new->company_id,
                'company_subscription_id' => $new->id,
                'event_type' => SubscriptionEventType::SubscriptionCreated,
                'previous_state' => null,
                'new_state' => [
                    'status' => $new->status->value,
                    'plan_id' => $newPlan->id,
                    'trial_ends_at' => optional($new->trial_ends_at)->toIso8601String(),
                    'current_period_start' => $new->current_period_start->toIso8601String(),
                    'current_period_end' => $new->current_period_end->toIso8601String(),
                ],
                'origin' => $origin,
                'user_id' => $user?->id,
                'user_master_id' => $master?->id,
                'justification' => $justification,
                'metadata' => [
                    'swap' => true,
                    'replaces_subscription_id' => $current->id,
                    'grant_trial' => $grantTrial,
                ],
            ]);

            // 6) Ativa a nova (idempotente — regra 9)
            $new = $this->activation->activate(
                subscription: $new,
                operationId: 'swap:'.$current->id.':'.$new->id,
                origin: $origin,
                user: $user,
                userMaster: $master,
                justification: $justification ?? 'Ativação após troca de assinatura.',
            );

            return $new->fresh();
        });
    }

    private function resolvePlan(int $planId): Plan
    {
        $plan = Plan::query()
            ->whereKey($planId)
            ->where('is_active', true)
            ->first();

        if (! $plan) {
            throw ValidationException::withMessages([
                'plan_id' => ['O plano selecionado não está disponível.'],
            ]);
        }

        return $plan;
    }

    private function resolvePrice(int $planId, int $priceId): PlanPrice
    {
        $price = PlanPrice::query()
            ->whereKey($priceId)
            ->where('plan_id', $planId)
            ->where('is_active', true)
            ->first();

        if (! $price) {
            throw ValidationException::withMessages([
                'plan_price_id' => [
                    'O preço selecionado não está disponível para este plano.',
                ],
            ]);
        }

        return $price;
    }
}