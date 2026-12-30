<?php

namespace App\Services\Admin\Registration;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Enums\Subscriptions\SubscriptionStatus;
use App\Models\Companies\Company;
use App\Models\Plans\Plan;
use App\Models\Plans\PlanPrice;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Services\Subscriptions\PaymentService;
use App\Services\Subscriptions\SubscriptionActivationService;
use App\Services\Subscriptions\Support\CycleCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class SubscriptionRegistrationService
{
    public function __construct(
        private SubscriptionActivationService $activation,
        private PaymentService $payment,
    ) {}

    public function create(
        Company $company,
        int $planId,
        int $planPriceId,
        \DateTimeInterface $registeredAt
    ): CompanySubscription {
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

        $price = PlanPrice::query()
            ->whereKey($planPriceId)
            ->where('plan_id', $plan->id)
            ->where('is_active', true)
            ->first();

        if (! $price) {
            throw ValidationException::withMessages([
                'plan_price_id' => [
                    'O preço selecionado não está disponível para este plano.',
                ],
            ]);
        }

        $isFree = strtolower($plan->code) === 'free';
        $features = $plan->features;

        $startedAt = Carbon::instance(
            \DateTime::createFromInterface($registeredAt)
        );

        // Plano pago: teste de 14 dias (regra 2)
        $trialEndsAt = $isFree
            ? null
            : $startedAt->copy()->addDays(14);

        // Fim do primeiro ciclo (regras 23–24, 57–58)
        $firstCycleEnd = CycleCalendar::nextCycleEnd(
            $startedAt,
            $price->billing_interval,
            $startedAt->day
        );

        // Período vigente pago:
        // - Free: começa no cadastro, termina no fim do primeiro ciclo
        // - Pago: começa no fim do teste, termina no fim do primeiro ciclo
        $periodStart = $isFree ? $startedAt : $trialEndsAt;
        $periodEnd = $firstCycleEnd;

        $subscription = CompanySubscription::create([
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'currency' => $price->currency,
            'billing_interval' => $price->billing_interval,
            'amount' => $price->amount,

            // Limites e features absorvidos do plan_features (snapshot no cadastro)
            'max_exams' => (int) ($features?->max_exams ?? 0),
            'max_laboratories' => (int) ($features?->max_laboratories ?? 0),
            'max_users' => (int) ($features?->max_users ?? 0),
            'max_branches' => (int) ($features?->max_branches ?? 0),
            'reports' => (bool) ($features?->reports ?? false),
            'financial_management' => (bool) ($features?->financial_management ?? false),
            'custom_branding' => (bool) ($features?->custom_branding ?? false),
            'data_export' => (bool) ($features?->data_export ?? false),

            'status' => $isFree
                ? SubscriptionStatus::Active
                : SubscriptionStatus::Trialing,
            'started_at' => $startedAt,
            'trial_ends_at' => $trialEndsAt,
            'current_period_start' => $periodStart,
            'current_period_end' => $periodEnd,
            'first_billing_adjustment_applied' => false,
            'billing_day' => $startedAt->day,
            'billing_day_defined_at' => $startedAt,
        ]);

        // Auditoria de criação (regra 104)
        SubscriptionAuditLog::create([
            'company_id' => $company->id,
            'company_subscription_id' => $subscription->id,
            'event_type' => SubscriptionEventType::SubscriptionCreated,
            'previous_state' => null,
            'new_state' => [
                'status' => $subscription->status->value,
                'plan_id' => $plan->id,
                'trial_ends_at' => optional($subscription->trial_ends_at)->toIso8601String(),
                'current_period_start' => $subscription->current_period_start->toIso8601String(),
                'current_period_end' => $subscription->current_period_end->toIso8601String(),
            ],
            'origin' => AuditOrigin::User,
            'metadata' => [
                'operation_id' => 'registration:'.$subscription->id,
            ],
        ]);

        // Free: ativa imediatamente (regra 1)
        if ($isFree) {
            $subscription = $this->activation->activate(
                subscription: $subscription,
                operationId: 'registration-free:'.$subscription->id,
                origin: AuditOrigin::System,
                justification: 'Ativação imediata do plano Free.',
            );

            return $subscription;
        }

        // Pago: cria a primeira cobrança proporcional (decisão B4.1)
        // O teste de 14 dias é descontado do primeiro ciclo.
        $this->createFirstProportionalCharge(
            subscription: $subscription,
            startedAt: $startedAt,
            trialEndsAt: $trialEndsAt,
            periodStart: $periodStart,
            periodEnd: $periodEnd,
        );

        return $subscription->fresh();
    }

    /**
     * Cria a primeira cobrança proporcional do plano pago.
     */
    private function createFirstProportionalCharge(
        CompanySubscription $subscription,
        Carbon $startedAt,
        Carbon $trialEndsAt,
        Carbon $periodStart,
        Carbon $periodEnd,
    ): void {
        $diasDoCiclo = $startedAt->diffInDays($periodEnd);
        $diasDeTeste = $startedAt->diffInDays($trialEndsAt);
        $diasPagos = max(0, $diasDoCiclo - $diasDeTeste);

        $amount = $diasDoCiclo > 0
            ? (int) round($subscription->amount * $diasPagos / $diasDoCiclo)
            : $subscription->amount;

        $this->payment->createCharge(
            subscription: $subscription,
            operationId: 'first-charge:'.$subscription->id,
            dueAt: $periodEnd,
            amount: $amount,
            periodStart: $periodStart,
            periodEnd: $periodEnd,
            isFirstBilling: true,
            billingAdjustmentDays: $diasDeTeste,
            metadata: [
                'dias_do_ciclo' => $diasDoCiclo,
                'dias_de_teste' => $diasDeTeste,
                'dias_pagos' => $diasPagos,
                'amount_cheio' => $subscription->amount,
                'amount_proporcional' => $amount,
            ],
        );
    }
}