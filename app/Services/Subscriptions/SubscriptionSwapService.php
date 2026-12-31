<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Enums\Subscriptions\SubscriptionStatus;
use App\Models\Plans\Plan;
use App\Models\Plans\PlanPrice;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Users\User;
use App\Models\Users\UserMaster;
use App\Services\Subscriptions\Support\CycleCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionSwapService
{
    public function __construct(
        private SubscriptionActivationService $activation,
        private PaymentService $payment,
    ) {}

    /**
     * Troca a assinatura responsável da empresa por uma nova (P4, regra 34.1).
     *
     * - O plano e a periodicidade são escolhidos; o valor/currency vêm do PlanPrice
     *   do plano na periodicidade escolhida (moeda da assinatura atual).
     * - Os limites/features são copiados do plan_features do novo plano (snapshot).
     * - Cria a cobrança proporcional do primeiro ciclo da nova assinatura:
     *   - Se grantTrial: desconta os 14 dias de teste (proporcional do fim do teste ao fim do ciclo).
     *   - Se não grantTrial: cobra o ciclo cheio (now → fim do ciclo).
     *   - due_at = fim do primeiro ciclo; is_first_billing = true.
     * - Encerra a anterior, vincula as duas, audita, ativa a nova.
     *
     * @param string|null $billingInterval 'monthly'|'yearly' (opcional; se null, usa o da assinatura atual)
     */
    public function swap(
        CompanySubscription $current,
        int $newPlanId,
        AuditOrigin $origin,
        ?User $user = null,
        ?UserMaster $master = null,
        ?string $justification = null,
        bool $grantTrial = false,
        ?string $billingInterval = null,
    ): CompanySubscription {
        return DB::transaction(function () use (
            $current,
            $newPlanId,
            $origin,
            $user,
            $master,
            $justification,
            $grantTrial,
            $billingInterval
        ) {
            // Trava a linha da assinatura atual para evitar corrida
            $current = CompanySubscription::query()
                ->whereKey($current->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($current->ended_at !== null || $current->status->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => [
                        'Não é possível trocar uma assinatura já encerrada. Use a recontratação (regra 36).',
                    ],
                ]);
            }

            $newPlan = $this->resolvePlan($newPlanId);
            $newFeatures = $newPlan->features;

            $finalBillingInterval = $billingInterval ?? $current->billing_interval;

            // Resolve o PlanPrice do plano na moeda da assinatura atual + periodicidade escolhida
            $newPrice = PlanPrice::query()
                ->where('plan_id', $newPlan->id)
                ->where('currency', $current->currency)
                ->where('billing_interval', $finalBillingInterval)
                ->where('is_active', true)
                ->first();

            if (! $newPrice) {
                throw ValidationException::withMessages([
                    'billing_interval' => [
                        'Não há preço ativo para este plano na periodicidade selecionada.',
                    ],
                ]);
            }

            $currency = $newPrice->currency;
            $finalAmount = $newPrice->amount;

            $now = Carbon::now();

            $firstCycleEnd = CycleCalendar::nextCycleEnd(
                $now,
                $finalBillingInterval,
                $now->day
            );

            $trialEndsAt = $grantTrial
                ? $now->copy()->addDays(14)
                : null;

            $periodStart = $grantTrial ? $trialEndsAt : $now;
            $periodEnd = $firstCycleEnd;

            // Encerra a anterior — save() garante a persistência do enum
            $previousStatus = $current->status;
            $endedStatus = $previousStatus === SubscriptionStatus::Trialing
                ? SubscriptionStatus::Expired
                : SubscriptionStatus::Canceled;

            $current->status = $endedStatus;
            $current->ended_at = $now;
            $current->cancel_at_period_end = false;
            $current->save();

            // Cria a nova (snapshot dos limites/features do novo plano)
            $new = CompanySubscription::create([
                'company_id' => $current->company_id,
                'plan_id' => $newPlan->id,
                'replaces_subscription_id' => $current->id,
                'currency' => $currency,
                'billing_interval' => $finalBillingInterval,
                'amount' => $finalAmount,

                'max_exams' => (int) ($newFeatures?->max_exams ?? 0),
                'max_laboratories' => (int) ($newFeatures?->max_laboratories ?? 0),
                'max_users' => (int) ($newFeatures?->max_users ?? 0),
                'max_branches' => (int) ($newFeatures?->max_branches ?? 0),
                'reports' => (bool) ($newFeatures?->reports ?? false),
                'financial_management' => (bool) ($newFeatures?->financial_management ?? false),
                'custom_branding' => (bool) ($newFeatures?->custom_branding ?? false),
                'data_export' => (bool) ($newFeatures?->data_export ?? false),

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

            $current->replaced_by_subscription_id = $new->id;
            $current->save();

            // Auditoria — encerramento da anterior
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

            // Auditoria — criação da nova
            SubscriptionAuditLog::create([
                'company_id' => $new->company_id,
                'company_subscription_id' => $new->id,
                'event_type' => SubscriptionEventType::SubscriptionCreated,
                'previous_state' => null,
                'new_state' => [
                    'status' => $new->status->value,
                    'plan_id' => $newPlan->id,
                    'amount' => $finalAmount,
                    'currency' => $currency,
                    'billing_interval' => $finalBillingInterval,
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

            // Ativa a nova (idempotente — regra 9)
            $new = $this->activation->activate(
                subscription: $new,
                operationId: 'swap:'.$current->id.':'.$new->id,
                origin: $origin,
                user: $user,
                userMaster: $master,
                justification: $justification ?? 'Ativação após troca de assinatura.',
            );

            // Cobrança proporcional do primeiro ciclo da nova assinatura
            $this->createFirstProportionalCharge(
                subscription: $new,
                startedAt: $now,
                trialEndsAt: $trialEndsAt,
                periodStart: $periodStart,
                periodEnd: $periodEnd,
            );

            return $new->fresh();
        });
    }

    /**
     * Cria a cobrança proporcional do primeiro ciclo da nova assinatura.
     *
     * - dias_do_ciclo = period_end - started_at (dias corridos)
     * - dias_de_teste = trial_ends_at - started_at (14, se grantTrial) ou 0
     * - dias_pagos = dias_do_ciclo - dias_de_teste
     * - valor = round(amount * dias_pagos / dias_do_ciclo) — regra 56
     * - due_at = period_end (fim do primeiro ciclo)
     * - is_first_billing = true
     */
    private function createFirstProportionalCharge(
        CompanySubscription $subscription,
        Carbon $startedAt,
        ?Carbon $trialEndsAt,
        Carbon $periodStart,
        Carbon $periodEnd,
    ): void {
        $diasDoCiclo = $startedAt->diffInDays($periodEnd);
        $diasDeTeste = $trialEndsAt
            ? $startedAt->diffInDays($trialEndsAt)
            : 0;
        $diasPagos = max(0, $diasDoCiclo - $diasDeTeste);

        $amount = $diasDoCiclo > 0
            ? (int) round($subscription->amount * $diasPagos / $diasDoCiclo)
            : $subscription->amount;

        $this->payment->createCharge(
            subscription: $subscription,
            operationId: 'swap-charge:'.$subscription->id,
            dueAt: $periodEnd,
            amount: $amount,
            periodStart: $periodStart,
            periodEnd: $periodEnd,
            isFirstBilling: true,
            billingAdjustmentDays: $diasDeTeste,
            metadata: [
                'swap' => true,
                'dias_do_ciclo' => $diasDoCiclo,
                'dias_de_teste' => $diasDeTeste,
                'dias_pagos' => $diasPagos,
                'amount_cheio' => $subscription->amount,
                'amount_proporcional' => $amount,
            ],
        );
    }

    private function resolvePlan(int $planId): Plan
    {
        $plan = Plan::query()
            ->whereKey($planId)
            ->where('is_active', true)
            ->with('features')
            ->first();

        if (! $plan) {
            throw ValidationException::withMessages([
                'plan_id' => ['O plano selecionado não está disponível.'],
            ]);
        }

        return $plan;
    }
}