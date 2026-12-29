<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\PaymentStatus;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Enums\Subscriptions\SubscriptionStatus;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Subscriptions\SubscriptionPayment;
use App\Services\Subscriptions\Support\CycleCalendar;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Subscriptions\ConsumptionService;
use App\Services\Subscriptions\PaymentService;
use App\Services\Subscriptions\NotificationService;
use App\Services\Subscriptions\PlanChangeService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RenewalService
{
    public function __construct(
        private PaymentService $payment,
        private SubscriptionActivationService $activation,
        private PaymentGateway $gateway,
        private PlanChangeService $planChange,
        private ConsumptionService $consumption,
        private NotificationService $notifications,
    ) {}

    /**
     * Ponto de entrada do job diário.
     * Retorna um resumo do que foi processado.
     */
    public function process(): array
    {
        $today = Carbon::today();

        $summary = [
            'trials_expired' => 0,
            'courtesies_expired' => 0,
            'renewals_attempted' => 0,
            'retries_attempted' => 0,
            'grace_expired' => 0,
            'notifications_sent' => 0,
        ];

        // Avisos de antecedência (P12) — antes de expirar/renovar
        $summary['notifications_sent'] = $this->sendUpcomingNotifications($today);

        $summary['trials_expired'] = $this->expireTrials($today);
        $summary['courtesies_expired'] = $this->expireCourtesies($today);
        $summary['renewals_attempted'] = $this->renewDueSubscriptions($today);
        $summary['retries_attempted'] = $this->retryPendingPayments($today);
        $summary['grace_expired'] = $this->expireGracePeriods($today);

        return $summary;
    }

    /**
     * Regra 11: fim do teste sem pagamento → expired.
     * Só expira se não houver pagamento confirmado cobrindo o período.
     */
    private function expireTrials(Carbon $today): int
    {
        $count = 0;

        CompanySubscription::query()
            ->where('status', SubscriptionStatus::Trialing)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', $today)
            ->each(function (CompanySubscription $subscription) use (&$count) {
                // Se já existe pagamento confirmado, não expira (vai para active)
                $hasConfirmedPayment = $subscription->payments()
                    ->where('status', PaymentStatus::Confirmed)
                    ->exists();

                if ($hasConfirmedPayment) {
                    return;
                }

                $this->markExpired(
                    $subscription,
                    SubscriptionEventType::SubscriptionExpired,
                    'Fim do período de teste sem pagamento confirmado.',
                    ['trial_ends_at' => $subscription->trial_ends_at->toIso8601String()]
                );

                $count++;
            });

        return $count;
    }

    /**
     * Regra 12: fim da cortesia → expired.
     * Só expira se não houver período pago vigente (current_period_end futuro).
     */
    private function expireCourtesies(Carbon $today): int
    {
        $count = 0;

        CompanySubscription::query()
            ->whereNotNull('courtesy_granted_by')
            ->whereNotNull('courtesy_ends_at')
            ->where('courtesy_ends_at', '<=', $today)
            ->whereIn('status', [
                SubscriptionStatus::Active,
                SubscriptionStatus::Trialing,
            ])
            ->each(function (CompanySubscription $subscription) use (&$count) {
                // Se há período pago vigente, não expira por cortesia
                if ($subscription->current_period_end !== null
                    && $subscription->current_period_end->isFuture()
                ) {
                    return;
                }

                $this->markExpired(
                    $subscription,
                    SubscriptionEventType::SubscriptionExpired,
                    'Fim da cortesia sem período pago vigente.',
                    ['courtesy_ends_at' => $subscription->courtesy_ends_at->toIso8601String()]
                );

                $count++;
            });

        return $count;
    }

    /**
     * Regras 23–24: renovação na data de referência.
     * Cria cobrança do próximo ciclo e tenta no gateway.
     * Se não confirmar, entra em past_due com tolerância de 5 dias (regra 19).
     */
    private function renewDueSubscriptions(Carbon $today): int
    {
        $count = 0;

        CompanySubscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', $today)
            ->each(function (CompanySubscription $subscription) use (&$count) {
                $this->renew($subscription);
                $count++;
            });

        return $count;
    }

    private function renew(CompanySubscription $subscription): void
    {
        DB::transaction(function () use ($subscription) {
            $now = Carbon::now();

            // Próximo ciclo
            $nextPeriodStart = $subscription->current_period_end;

            // Downgrade agendado para este vencimento? Aplica antes de renovar (P2)
            if ($subscription->downgrade_plan_id !== null
                && $subscription->downgrade_scheduled_at !== null
                && $subscription->downgrade_scheduled_at->lte($now)
            ) {
                $subscription = $this->planChange->applyScheduledDowngrade($subscription);
            }


            // Calcula o fim do próximo ciclo (regras 23–24, 57–58).
            $nextPeriodEnd = CycleCalendar::nextCycleEnd(
                $nextPeriodStart,
                $subscription->billing_interval,
                $subscription->billing_day ?? $nextPeriodStart->day
            );

            $operationId = 'renewal:'.$subscription->id.':'.$nextPeriodStart->timestamp;

            // Cria cobrança do próximo ciclo (valor cheio — regra 24)
            $payment = $this->payment->createCharge(
                subscription: $subscription,
                operationId: $operationId,
                dueAt: $nextPeriodStart,
                periodStart: $nextPeriodStart,
                periodEnd: $nextPeriodEnd,
                isFirstBilling: false,
                billingAdjustmentDays: 0,
                metadata: [
                    'renewal' => true,
                    'next_period_start' => $nextPeriodStart->toIso8601String(),
                    'next_period_end' => $nextPeriodEnd->toIso8601String(),
                ],
            );

            // Tenta processar no gateway
            $payment = $this->payment->attemptCharge($payment);

            if ($payment->status === PaymentStatus::Confirmed) {
                // Renovação confirmada: estende o período
                $subscription->update([
                    'current_period_start' => $nextPeriodStart,
                    'current_period_end' => $nextPeriodEnd,
                ]);

                return;
            }

            // Ciclo de consumo vira com o novo período (regra 94)
            $this->consumption->resetForNewCycle($subscription);

            // Gateway nulo (sem gateway real): não aplica past_due.
            // Mantém a assinatura active com cobrança pending aguardando
            // confirmação manual do Master (regra 5). Sem tolerância correndo.
            if ($this->gateway->name() === 'null') {
                SubscriptionAuditLog::create([
                    'company_id' => $subscription->company_id,
                    'company_subscription_id' => $subscription->id,
                    'event_type' => SubscriptionEventType::PaymentCreated,
                    'previous_state' => ['status' => $subscription->status->value],
                    'new_state' => [
                        'status' => $subscription->status->value,
                        'pending_payment_id' => $payment->id,
                    ],
                    'origin' => AuditOrigin::System,
                    'justification' => 'Renovação aguardando confirmação manual do Master (gateway não configurado).',
                    'metadata' => [
                        'payment_id' => $payment->id,
                        'operation_id' => $operationId,
                        'gateway' => 'null',
                    ],
                ]);

                return;
            }

            // Gateway real: não confirmou → past_due + tolerância de 5 dias (regras 19–20)
            $subscription->update([
                'status' => SubscriptionStatus::PastDue,
                'grace_period_ends_at' => $now->copy()->addDays(5),
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::SubscriptionPastDue,
                'previous_state' => ['status' => SubscriptionStatus::Active->value],
                'new_state' => [
                    'status' => SubscriptionStatus::PastDue->value,
                    'grace_period_ends_at' => $subscription->grace_period_ends_at->toIso8601String(),
                ],
                'origin' => AuditOrigin::System,
                'justification' => 'Renovação não confirmada. Assinatura em tolerância de pagamento.',
                'metadata' => [
                    'payment_id' => $payment->id,
                    'operation_id' => $operationId,
                ],
            ]);
        });
    }

    /**
     * Regra 40: retry dia 0, 2 e 4.
     * Pagamentos pending com due_at em D+0, D+2 ou D+4.
     */
    private function retryPendingPayments(Carbon $today): int
    {
        $count = 0;

        $candidates = SubscriptionPayment::query()
            ->where('status', PaymentStatus::Pending)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', $today)
            ->get()
            ->filter(function (SubscriptionPayment $payment) use ($today) {
                $daysSinceDue = (int) $payment->due_at->copy()->startOfDay()
                    ->diffInDays($today->copy()->startOfDay(), false);

                return in_array($daysSinceDue, [0, 2, 4], true);
            });

        foreach ($candidates as $payment) {
            $this->payment->attemptCharge($payment);
            $count++;
        }

        return $count;
    }

    /**
     * Regra 21: fim da tolerância sem pagamento → expired.
     */
    private function expireGracePeriods(Carbon $today): int
    {
        $count = 0;

        CompanySubscription::query()
            ->where('status', SubscriptionStatus::PastDue)
            ->whereNotNull('grace_period_ends_at')
            ->where('grace_period_ends_at', '<=', $today)
            ->each(function (CompanySubscription $subscription) use (&$count) {
                // Se houve pagamento confirmado durante a tolerância, não expira
                $hasConfirmedPayment = $subscription->payments()
                    ->where('status', PaymentStatus::Confirmed)
                    ->where('paid_at', '>=', $subscription->grace_period_ends_at->copy()->subDays(5))
                    ->exists();

                if ($hasConfirmedPayment) {
                    return;
                }

                $this->markExpired(
                    $subscription,
                    SubscriptionEventType::SubscriptionExpired,
                    'Fim da tolerância de pagamento sem confirmação.',
                    ['grace_period_ends_at' => $subscription->grace_period_ends_at->toIso8601String()]
                );

                $count++;
            });

        return $count;
    }

    /**
     * Marca assinatura como expired e audita.
     */
    private function markExpired(
        CompanySubscription $subscription,
        SubscriptionEventType $eventType,
        string $justification,
        array $metadata = []
    ): void {
        DB::transaction(function () use (
            $subscription,
            $eventType,
            $justification,
            $metadata
        ) {
            $previous = $subscription->status->value;

            $subscription->update([
                'status' => SubscriptionStatus::Expired,
                'ended_at' => Carbon::now(),
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => $eventType,
                'previous_state' => ['status' => $previous],
                'new_state' => ['status' => SubscriptionStatus::Expired->value],
                'origin' => AuditOrigin::System,
                'justification' => $justification,
                'metadata' => $metadata,
            ]);
        });
    }

    /**
     * Dispara os avisos de antecedência (P12).
     * Evita duplicidade: só notifica se ainda não houver notificação
     * do mesmo event_type para a assinatura hoje.
     */
    private function sendUpcomingNotifications(Carbon $today): int
    {
        $count = 0;

        // Vencimento: 7 dias, 1 dia, hoje
        CompanySubscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->whereNotNull('current_period_end')
            ->whereBetween('current_period_end', [
                $today->copy(),
                $today->copy()->addDays(7)->endOfDay(),
            ])
            ->each(function (CompanySubscription $subscription) use (&$count) {
                if ($this->alreadyNotifiedToday($subscription, 'subscription.renewal_upcoming')) {
                    return;
                }
                $this->notifications->notifyUpcomingRenewal($subscription);
                $count++;
            });

        // Tolerância: 1 dia antes, no fim
        CompanySubscription::query()
            ->where('status', SubscriptionStatus::PastDue)
            ->whereNotNull('grace_period_ends_at')
            ->whereBetween('grace_period_ends_at', [
                $today->copy(),
                $today->copy()->addDay()->endOfDay(),
            ])
            ->each(function (CompanySubscription $subscription) use (&$count) {
                if ($this->alreadyNotifiedToday($subscription, 'subscription.grace_period_ending')) {
                    return;
                }
                $this->notifications->notifyGracePeriod($subscription);
                $count++;
            });

        // Teste: 7 dias, 1 dia
        CompanySubscription::query()
            ->where('status', SubscriptionStatus::Trialing)
            ->whereNotNull('trial_ends_at')
            ->whereBetween('trial_ends_at', [
                $today->copy(),
                $today->copy()->addDays(7)->endOfDay(),
            ])
            ->each(function (CompanySubscription $subscription) use (&$count) {
                if ($this->alreadyNotifiedToday($subscription, 'subscription.trial_ending')) {
                    return;
                }
                $this->notifications->notifyTrialEnding($subscription);
                $count++;
            });

        // Cortesia (com prazo): 7 dias, 1 dia
        CompanySubscription::query()
            ->whereNotNull('courtesy_granted_by')
            ->whereNotNull('courtesy_ends_at')
            ->whereBetween('courtesy_ends_at', [
                $today->copy(),
                $today->copy()->addDays(7)->endOfDay(),
            ])
            ->each(function (CompanySubscription $subscription) use (&$count) {
                if ($this->alreadyNotifiedToday($subscription, 'subscription.courtesy_ending')) {
                    return;
                }
                $this->notifications->notifyCourtesyEnding($subscription);
                $count++;
            });

        return $count;
    }

    /**
     * Evita notificar o mesmo evento duas vezes no mesmo dia.
     */
    private function alreadyNotifiedToday(
        CompanySubscription $subscription,
        string $eventType
    ): bool {
        return \App\Models\Subscriptions\SubscriptionNotification::query()
            ->where('company_subscription_id', $subscription->id)
            ->where('event_type', $eventType)
            ->whereDate('created_at', today())
            ->exists();
    }
}