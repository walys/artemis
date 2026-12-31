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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanChangeService
{
    public function __construct(
        private PaymentService $payment,
        private SubscriptionActivationService $activation,
    ) {}

    public function upgrade(
        CompanySubscription $subscription,
        int $newPlanId,
        int $newPlanPriceId,
        AuditOrigin $origin,
        ?User $user = null,
        ?UserMaster $master = null,
        ?string $justification = null,
    ): CompanySubscription {
        return DB::transaction(function () use (
            $subscription,
            $newPlanId,
            $newPlanPriceId,
            $origin,
            $user,
            $master,
            $justification
        ) {
            $newPlan = $this->resolvePlan($newPlanId);
            $newPrice = $this->resolvePrice($newPlan->id, $newPlanPriceId);
            $newFeatures = $newPlan->features;

            if ($subscription->plan_id === $newPlan->id) {
                throw ValidationException::withMessages([
                    'plan_id' => ['A assinatura já está neste plano.'],
                ]);
            }

            if (! $subscription->status->isAccessible()) {
                throw ValidationException::withMessages([
                    'status' => ['Não é possível fazer upgrade de uma assinatura que não está ativa.'],
                ]);
            }

            $calculation = $this->calculateProration($subscription, $newPrice);

            $previous = [
                'plan_id' => $subscription->plan_id,
                'amount' => $subscription->amount,
                'credit_balance' => $subscription->credit_balance,
            ];

            // Cancela downgrade agendado, se houver (regra 29.2)
            $hadScheduledDowngrade = $subscription->downgrade_plan_id !== null;
            if ($hadScheduledDowngrade) {
                $previousDowngradePlanId = $subscription->downgrade_plan_id;

                $subscription->update([
                    'downgrade_plan_id' => null,
                    'downgrade_scheduled_at' => null,
                ]);

                SubscriptionAuditLog::create([
                    'company_id' => $subscription->company_id,
                    'company_subscription_id' => $subscription->id,
                    'event_type' => SubscriptionEventType::DowngradeCanceled,
                    'previous_state' => [
                        'downgrade_plan_id' => $previousDowngradePlanId,
                    ],
                    'new_state' => [
                        'downgrade_plan_id' => null,
                    ],
                    'origin' => $origin,
                    'user_id' => $user?->id,
                    'user_master_id' => $master?->id,
                    'justification' => 'Downgrade agendado cancelado por upgrade.',
                ]);
            }

            // Aplica o novo plano (dados comerciais + limites/features do novo plano)
            $subscription->update([
                'plan_id' => $newPlan->id,
                'currency' => $newPrice->currency,
                'billing_interval' => $newPrice->billing_interval,
                'amount' => $newPrice->amount,

                'max_exams' => (int) ($newFeatures?->max_exams ?? 0),
                'max_laboratories' => (int) ($newFeatures?->max_laboratories ?? 0),
                'max_users' => (int) ($newFeatures?->max_users ?? 0),
                'max_branches' => (int) ($newFeatures?->max_branches ?? 0),
                'reports' => (bool) ($newFeatures?->reports ?? false),
                'financial_management' => (bool) ($newFeatures?->financial_management ?? false),
                'custom_branding' => (bool) ($newFeatures?->custom_branding ?? false),
                'data_export' => (bool) ($newFeatures?->data_export ?? false),
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::SubscriptionUpgraded,
                'previous_state' => $previous,
                'new_state' => [
                    'plan_id' => $newPlan->id,
                    'amount' => $newPrice->amount,
                    'credit_balance' => $subscription->credit_balance,
                ],
                'origin' => $origin,
                'user_id' => $user?->id,
                'user_master_id' => $master?->id,
                'justification' => $justification,
                'metadata' => [
                    'calculation' => $calculation,
                    'had_scheduled_downgrade' => $hadScheduledDowngrade,
                ],
            ]);

            // Resultado zero ou negativo → aplicação imediata (P1)
            if ($calculation['amount_due'] <= 0) {
                $credit = abs($calculation['amount_due']);

                if ($credit > 0) {
                    $subscription->credit_balance += $credit;
                    $subscription->save();

                    SubscriptionAuditLog::create([
                        'company_id' => $subscription->company_id,
                        'company_subscription_id' => $subscription->id,
                        'event_type' => SubscriptionEventType::CreditGenerated,
                        'previous_state' => [
                            'credit_balance' => $subscription->credit_balance - $credit,
                        ],
                        'new_state' => [
                            'credit_balance' => $subscription->credit_balance,
                        ],
                        'origin' => $origin,
                        'user_id' => $user?->id,
                        'user_master_id' => $master?->id,
                        'justification' => $justification,
                        'metadata' => [
                            'source' => 'upgrade_no_charge',
                            'credit' => $credit,
                        ],
                    ]);
                }

                $this->activation->activate(
                    subscription: $subscription,
                    operationId: 'upgrade-immediate:'.$subscription->id.':'.now()->timestamp,
                    origin: $origin,
                    user: $user,
                    userMaster: $master,
                    justification: $justification ?? 'Upgrade aplicado imediatamente (sem cobrança).',
                );

                return $subscription->fresh();
            }

            // Resultado positivo → cria cobrança pending; ativação após confirmação (regra 27)
            $this->payment->createCharge(
                subscription: $subscription,
                operationId: 'upgrade-charge:'.$subscription->id.':'.now()->timestamp,
                dueAt: Carbon::now(),
                amount: $calculation['amount_due'],
                periodStart: $subscription->current_period_start,
                periodEnd: $subscription->current_period_end,
                isFirstBilling: false,
                billingAdjustmentDays: 0,
                metadata: [
                    'upgrade' => true,
                    'new_plan_id' => $newPlan->id,
                    'calculation' => $calculation,
                ],
            );

            return $subscription->fresh();
        });
    }

    public function downgrade(
        CompanySubscription $subscription,
        int $newPlanId,
        AuditOrigin $origin,
        ?User $user = null,
        ?UserMaster $master = null,
        ?string $justification = null,
    ): CompanySubscription {
        return DB::transaction(function () use (
            $subscription,
            $newPlanId,
            $origin,
            $user,
            $master,
            $justification
        ) {
            $newPlan = $this->resolvePlan($newPlanId);

            if ($subscription->plan_id === $newPlan->id) {
                throw ValidationException::withMessages([
                    'plan_id' => ['A assinatura já está neste plano.'],
                ]);
            }

            if (! $subscription->status->isAccessible()) {
                throw ValidationException::withMessages([
                    'status' => ['Não é possível agendar downgrade de uma assinatura que não está ativa.'],
                ]);
            }

            $scheduledAt = $this->resolvePeriodEnd($subscription);

            if ($scheduledAt === null) {
                throw ValidationException::withMessages([
                    'current_period_end' => ['Não foi possível determinar o fim do período vigente.'],
                ]);
            }

            $previous = [
                'downgrade_plan_id' => $subscription->downgrade_plan_id,
                'downgrade_scheduled_at' => optional($subscription->downgrade_scheduled_at)->toIso8601String(),
            ];

            $subscription->update([
                'downgrade_plan_id' => $newPlan->id,
                'downgrade_scheduled_at' => $scheduledAt,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::DowngradeScheduled,
                'previous_state' => $previous,
                'new_state' => [
                    'downgrade_plan_id' => $newPlan->id,
                    'downgrade_scheduled_at' => $scheduledAt->toIso8601String(),
                ],
                'origin' => $origin,
                'user_id' => $user?->id,
                'user_master_id' => $master?->id,
                'justification' => $justification,
            ]);

            return $subscription->fresh();
        });
    }

    public function cancelScheduledDowngrade(
        CompanySubscription $subscription,
        AuditOrigin $origin,
        ?User $user = null,
        ?UserMaster $master = null,
        ?string $justification = null,
    ): CompanySubscription {
        return DB::transaction(function () use (
            $subscription,
            $origin,
            $user,
            $master,
            $justification
        ) {
            if ($subscription->downgrade_plan_id === null) {
                throw ValidationException::withMessages([
                    'downgrade_plan_id' => ['Não há downgrade agendado para cancelar.'],
                ]);
            }

            $previous = [
                'downgrade_plan_id' => $subscription->downgrade_plan_id,
                'downgrade_scheduled_at' => optional($subscription->downgrade_scheduled_at)->toIso8601String(),
            ];

            $subscription->update([
                'downgrade_plan_id' => null,
                'downgrade_scheduled_at' => null,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::DowngradeCanceled,
                'previous_state' => $previous,
                'new_state' => [
                    'downgrade_plan_id' => null,
                    'downgrade_scheduled_at' => null,
                ],
                'origin' => $origin,
                'user_id' => $user?->id,
                'user_master_id' => $master?->id,
                'justification' => $justification,
            ]);

            return $subscription->fresh();
        });
    }

    public function applyScheduledDowngrade(
        CompanySubscription $subscription,
    ): CompanySubscription {
        return DB::transaction(function () use ($subscription) {
            if ($subscription->downgrade_plan_id === null) {
                return $subscription;
            }

            $newPlan = $this->resolvePlan($subscription->downgrade_plan_id);
            $newFeatures = $newPlan->features;

            $newPrice = PlanPrice::query()
                ->where('plan_id', $newPlan->id)
                ->where('currency', $subscription->currency)
                ->where('billing_interval', $subscription->billing_interval)
                ->where('is_active', true)
                ->first();

            if (! $newPrice) {
                throw ValidationException::withMessages([
                    'downgrade_plan_id' => [
                        'Não há preço ativo para o plano de downgrade na mesma moeda e periodicidade.',
                    ],
                ]);
            }

            $previous = [
                'plan_id' => $subscription->plan_id,
                'amount' => $subscription->amount,
            ];

            $subscription->update([
                'plan_id' => $newPlan->id,
                'amount' => $newPrice->amount,
                'max_exams' => (int) ($newFeatures?->max_exams ?? 0),
                'max_laboratories' => (int) ($newFeatures?->max_laboratories ?? 0),
                'max_users' => (int) ($newFeatures?->max_users ?? 0),
                'max_branches' => (int) ($newFeatures?->max_branches ?? 0),
                'reports' => (bool) ($newFeatures?->reports ?? false),
                'financial_management' => (bool) ($newFeatures?->financial_management ?? false),
                'custom_branding' => (bool) ($newFeatures?->custom_branding ?? false),
                'data_export' => (bool) ($newFeatures?->data_export ?? false),
                'downgrade_plan_id' => null,
                'downgrade_scheduled_at' => null,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::SubscriptionDowngraded,
                'previous_state' => $previous,
                'new_state' => [
                    'plan_id' => $newPlan->id,
                    'amount' => $newPrice->amount,
                ],
                'origin' => AuditOrigin::System,
                'justification' => 'Downgrade agendado aplicado no fim do período vigente.',
            ]);

            return $subscription->fresh();
        });
    }

    private function calculateProration(
        CompanySubscription $subscription,
        PlanPrice $newPrice
    ): array {
        $now = Carbon::now();
        $periodStart = $subscription->current_period_start ?? $now;
        $periodEnd = $subscription->current_period_end ?? $now;

        $diasDoCiclo = max(1, $periodStart->diffInDays($periodEnd));
        $diasRestantes = max(0, $now->diffInDays($periodEnd, false));

        $creditoAtual = (int) round(
            $subscription->amount * $diasRestantes / $diasDoCiclo
        );

        $valorNovoProporcional = (int) round(
            $newPrice->amount * $diasRestantes / $diasDoCiclo
        );

        $amountDue = $valorNovoProporcional - $creditoAtual;

        return [
            'dias_do_ciclo' => $diasDoCiclo,
            'dias_restantes' => $diasRestantes,
            'credito_atual' => $creditoAtual,
            'valor_novo_proporcional' => $valorNovoProporcional,
            'amount_due' => $amountDue,
        ];
    }

    private function resolvePeriodEnd(CompanySubscription $subscription): ?Carbon
    {
        if ($subscription->current_period_end !== null
            && $subscription->current_period_end->isFuture()
        ) {
            return $subscription->current_period_end->copy();
        }

        if ($subscription->trial_ends_at !== null
            && $subscription->trial_ends_at->isFuture()
        ) {
            return $subscription->trial_ends_at->copy();
        }

        if ($subscription->courtesy_ends_at !== null
            && $subscription->courtesy_ends_at->isFuture()
        ) {
            return $subscription->courtesy_ends_at->copy();
        }

        if ($subscription->courtesy_granted_by !== null
            && $subscription->courtesy_ends_at === null
        ) {
            return Carbon::now()->addMonthNoOverflow();
        }

        return null;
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