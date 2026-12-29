<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\PaymentStatus;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Enums\Subscriptions\SubscriptionStatus;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Subscriptions\SubscriptionPayment;
use App\Models\Users\UserMaster;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Subscriptions\Support\CycleCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private PaymentGateway $gateway,
        private SubscriptionActivationService $activation,
    ) {}

    /**
     * Cria uma cobrança para a assinatura (regras 39, 40, 43, 45).
     * Não ativa a assinatura — apenas registra a cobrança pending.
     */
    public function createCharge(
        CompanySubscription $subscription,
        string $operationId,
        ?Carbon $dueAt = null,
        ?int $amount = null,
        ?Carbon $periodStart = null,
        ?Carbon $periodEnd = null,
        bool $isFirstBilling = false,
        int $billingAdjustmentDays = 0,
        array $metadata = [],
    ): SubscriptionPayment {
        return DB::transaction(function () use (
            $subscription,
            $operationId,
            $dueAt,
            $amount,
            $periodStart,
            $periodEnd,
            $isFirstBilling,
            $billingAdjustmentDays,
            $metadata
        ) {
            // Idempotência: já existe cobrança com este operation_id?
            $existing = SubscriptionPayment::query()
                ->where('operation_id', $operationId)
                ->first();

            if ($existing) {
                return $existing;
            }

            $now = Carbon::now();
            $dueAt = $dueAt ?? $subscription->current_period_end ?? $now;
            $amount = $amount ?? $subscription->amount;
            $periodStart = $periodStart ?? $subscription->current_period_start;
            $periodEnd = $periodEnd ?? $subscription->current_period_end;

            $payment = SubscriptionPayment::create([
                'company_subscription_id' => $subscription->id,
                'amount' => $amount,
                'amount_refunded' => 0,
                'currency' => $subscription->currency,
                'payment_method' => 'manual',
                'gateway' => $this->gateway->name(),
                'operation_id' => $operationId,
                'status' => PaymentStatus::Pending,
                'attempt_number' => 1,
                'due_at' => $dueAt,
                'issued_at' => $now,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'is_first_billing' => $isFirstBilling,
                'billing_adjustment_days' => $billingAdjustmentDays,
                'metadata' => $metadata,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::PaymentCreated,
                'previous_state' => null,
                'new_state' => [
                    'payment_id' => $payment->id,
                    'status' => $payment->status->value,
                    'amount' => $payment->amount,
                    'due_at' => optional($payment->due_at)->toIso8601String(),
                    'is_first_billing' => $isFirstBilling,
                    'billing_adjustment_days' => $billingAdjustmentDays,
                ],
                'origin' => AuditOrigin::System,
                'metadata' => [
                    'operation_id' => $operationId,
                ],
            ]);

            return $payment;
        });
    }

    /**
     * Tenta processar a cobrança no gateway (regra 40).
     * Chamado pelo job de retry (B4.2) ou manualmente.
     */
    public function attemptCharge(SubscriptionPayment $payment): SubscriptionPayment
    {
        return DB::transaction(function () use ($payment) {
            if ($payment->status->isFinal()) {
                return $payment;
            }

            $result = $this->gateway->charge($payment);

            if ($result->gatewayPaymentId !== null) {
                $payment->gateway_payment_id = $result->gatewayPaymentId;
            }

            if ($result->status === PaymentStatus::Confirmed) {
                return $this->confirm($payment);
            }

            if ($result->status === PaymentStatus::Failed) {
                return $this->fail($payment, $result->message);
            }

            // Pending: só atualiza metadata
            $payment->metadata = array_merge(
                $payment->metadata ?? [],
                ['last_attempt' => $result->raw]
            );
            $payment->save();

            return $payment->fresh();
        });
    }

    /**
     * Confirma um pagamento manualmente (Master — regra 5) ou via gateway (regra 4).
     * Ativa a assinatura de forma idempotente.
     */
    public function confirm(
        SubscriptionPayment $payment,
        ?UserMaster $master = null,
        ?string $justification = null,
    ): SubscriptionPayment {
        return DB::transaction(function () use ($payment, $master, $justification) {
            // Idempotência: já confirmado?
            if ($payment->status === PaymentStatus::Confirmed) {
                return $payment;
            }

            // Só confirma pagamento pending
            if ($payment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => [
                        'Somente pagamentos pendentes podem ser confirmados.',
                    ],
                ]);
            }

            $now = Carbon::now();

            $payment->update([
                'status' => PaymentStatus::Confirmed,
                'paid_at' => $now,
            ]);

            $subscription = $payment->subscription;

            // Aplica crédito a favor, se houver (decisão P1 — regra 27/55)
            $creditUsed = 0;
            if ($subscription->credit_balance > 0) {
                $creditUsed = min($subscription->credit_balance, $payment->amount);
                $subscription->credit_balance -= $creditUsed;
                $subscription->save();

                if ($creditUsed > 0) {
                    SubscriptionAuditLog::create([
                        'company_id' => $subscription->company_id,
                        'company_subscription_id' => $subscription->id,
                        'event_type' => SubscriptionEventType::CreditApplied,
                        'previous_state' => [
                            'credit_balance' => $subscription->credit_balance + $creditUsed,
                        ],
                        'new_state' => [
                            'credit_balance' => $subscription->credit_balance,
                        ],
                        'origin' => AuditOrigin::System,
                        'metadata' => [
                            'payment_id' => $payment->id,
                            'credit_used' => $creditUsed,
                        ],
                    ]);
                }
            }

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::PaymentConfirmed,
                'previous_state' => [
                    'status' => PaymentStatus::Pending->value,
                ],
                'new_state' => [
                    'status' => PaymentStatus::Confirmed->value,
                    'paid_at' => $now->toIso8601String(),
                ],
                'origin' => $master ? AuditOrigin::Master : AuditOrigin::Gateway,
                'user_master_id' => $master?->id,
                'justification' => $justification,
                'metadata' => [
                    'payment_id' => $payment->id,
                    'credit_used' => $creditUsed,
                    'operation_id' => $payment->operation_id,
                ],
            ]);

            // Ativa a assinatura (regra 4 / regra 5) — idempotente
            $operationId = 'payment-confirm:'.$payment->id;

            // Regra 22: pagamento após expiração → novo período de vigência
            if ($subscription->status === SubscriptionStatus::Expired) {
                $now = Carbon::now();
                // Calcula o fim do próximo ciclo (regras 23–24, 57–58).
                $newPeriodEnd = CycleCalendar::nextCycleEnd(
                    $now,
                    $subscription->billing_interval,
                    $subscription->billing_day ?? $now->day
                );

                $subscription->update([
                    'current_period_start' => $now,
                    'current_period_end' => $newPeriodEnd,
                    'ended_at' => null,
                ]);

                SubscriptionAuditLog::create([
                    'company_id' => $subscription->company_id,
                    'company_subscription_id' => $subscription->id,
                    'event_type' => SubscriptionEventType::SubscriptionReactivated,
                    'previous_state' => ['status' => SubscriptionStatus::Expired->value],
                    'new_state' => [
                        'status' => SubscriptionStatus::Active->value,
                        'current_period_start' => $now->toIso8601String(),
                        'current_period_end' => $newPeriodEnd->toIso8601String(),
                    ],
                    'origin' => $master ? AuditOrigin::Master : AuditOrigin::Gateway,
                    'user_master_id' => $master?->id,
                    'justification' => $justification ?? 'Reativação após pagamento.',
                    'metadata' => ['payment_id' => $payment->id],
                ]);
            }

            // Renovação confirmada manualmente: estende o período
            $isRenewal = ($payment->metadata['renewal'] ?? false) === true;

            if ($isRenewal
                && $payment->period_start !== null
                && $payment->period_end !== null
                && $subscription->current_period_end !== null
                && $subscription->current_period_end->lte($payment->period_start)
            ) {
                $subscription->update([
                    'current_period_start' => $payment->period_start,
                    'current_period_end' => $payment->period_end,
                ]);
            }

            $this->activation->activate(
                subscription: $subscription,
                operationId: $operationId,
                origin: $master ? AuditOrigin::Master : AuditOrigin::Gateway,
                userMaster: $master,
                justification: $justification ?? 'Ativação após confirmação de pagamento.',
            );

            return $payment->fresh();
        });
    }

    /**
     * Marca pagamento como falho (regra 41–42).
     * $definitive = true → falha definitiva (notifica admin)
     * $definitive = false → falha temporária (permite retry)
     */
    public function fail(
        SubscriptionPayment $payment,
        ?string $message = null,
        bool $definitive = false,
    ): SubscriptionPayment {
        return DB::transaction(function () use ($payment, $message, $definitive) {
            $previous = $payment->status->value;

            $payment->update([
                'status' => PaymentStatus::Failed,
                'metadata' => array_merge($payment->metadata ?? [], [
                    'failure' => [
                        'message' => $message,
                        'definitive' => $definitive,
                        'at' => now()->toIso8601String(),
                    ],
                ]),
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $payment->subscription->company_id,
                'company_subscription_id' => $payment->subscription->id,
                'event_type' => SubscriptionEventType::PaymentFailed,
                'previous_state' => ['status' => $previous],
                'new_state' => ['status' => PaymentStatus::Failed->value],
                'origin' => AuditOrigin::Gateway,
                'justification' => $message,
                'metadata' => [
                    'payment_id' => $payment->id,
                    'definitive' => $definitive,
                ],
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Registra pagamento duplicado (P7 — regra 44).
     * Não ativa assinatura nem gera período.
     */
    public function registerDuplicate(
        SubscriptionPayment $duplicate,
        SubscriptionPayment $original,
    ): SubscriptionPayment {
        return DB::transaction(function () use ($duplicate, $original) {
            $duplicate->update([
                'status' => PaymentStatus::Duplicate,
                'duplicate_of_payment_id' => $original->id,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $duplicate->subscription->company_id,
                'company_subscription_id' => $duplicate->subscription->id,
                'event_type' => SubscriptionEventType::PaymentDuplicate,
                'previous_state' => [
                    'status' => PaymentStatus::Pending->value,
                ],
                'new_state' => [
                    'status' => PaymentStatus::Duplicate->value,
                    'duplicate_of_payment_id' => $original->id,
                ],
                'origin' => AuditOrigin::System,
                'metadata' => [
                    'duplicate_payment_id' => $duplicate->id,
                    'original_payment_id' => $original->id,
                ],
            ]);

            return $duplicate->fresh();
        });
    }

    /**
     * Master decide sobre pagamento duplicado (P7): estornar ou manter como crédito.
     */
    public function resolveDuplicate(
        SubscriptionPayment $duplicate,
        UserMaster $master,
        string $decision, // 'refund' | 'credit'
        string $justification,
    ): SubscriptionPayment {
        return DB::transaction(function () use (
            $duplicate,
            $master,
            $decision,
            $justification
        ) {
            if (! in_array($decision, ['refund', 'credit'], true)) {
                throw ValidationException::withMessages([
                    'decision' => ['Decisão inválida. Use refund ou credit.'],
                ]);
            }

            if ($decision === 'refund') {
                return $this->refund(
                    payment: $duplicate,
                    amount: $duplicate->amount,
                    master: $master,
                    justification: $justification,
                );
            }

            // credit: adiciona saldo a favor na assinatura
            $subscription = $duplicate->subscription;
            $subscription->credit_balance += $duplicate->amount;
            $subscription->save();

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::CreditGenerated,
                'previous_state' => [
                    'credit_balance' => $subscription->credit_balance - $duplicate->amount,
                ],
                'new_state' => [
                    'credit_balance' => $subscription->credit_balance,
                ],
                'origin' => AuditOrigin::Master,
                'user_master_id' => $master->id,
                'justification' => $justification,
                'metadata' => [
                    'duplicate_payment_id' => $duplicate->id,
                    'amount' => $duplicate->amount,
                ],
            ]);

            return $duplicate->fresh();
        });
    }

    /**
     * Estorna pagamento — total ou parcial (regras 48, 50, P8).
     */
    public function refund(
        SubscriptionPayment $payment,
        int $amount,
        ?UserMaster $master = null,
        ?string $justification = null,
    ): SubscriptionPayment {
        return DB::transaction(function () use (
            $payment,
            $amount,
            $master,
            $justification
        ) {
            $refundable = $payment->amount - $payment->amount_refunded;

            if ($amount <= 0 || $amount > $refundable) {
                throw ValidationException::withMessages([
                    'amount' => [
                        'O valor do estorno deve ser maior que zero e não pode exceder o valor reembolsável.',
                    ],
                ]);
            }

            $now = Carbon::now();

            // Chama o gateway (NullGateway só registra)
            $this->gateway->refund($payment, $amount);

            $payment->update([
                'amount_refunded' => $payment->amount_refunded + $amount,
                'refunded_at' => $now,
                'status' => $payment->amount_refunded + $amount >= $payment->amount
                    ? PaymentStatus::Refunded
                    : $payment->status,
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $payment->subscription->company_id,
                'company_subscription_id' => $payment->subscription->id,
                'event_type' => SubscriptionEventType::PaymentRefunded,
                'previous_state' => [
                    'status' => $payment->status->value,
                    'amount_refunded' => $payment->amount_refunded - $amount,
                ],
                'new_state' => [
                    'status' => $payment->status->value,
                    'amount_refunded' => $payment->amount_refunded,
                ],
                'origin' => $master ? AuditOrigin::Master : AuditOrigin::System,
                'user_master_id' => $master?->id,
                'justification' => $justification,
                'metadata' => [
                    'payment_id' => $payment->id,
                    'amount' => $amount,
                ],
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Registra chargeback (regra 49).
     */
    public function registerChargeback(
        SubscriptionPayment $payment,
        ?string $message = null,
    ): SubscriptionPayment {
        return DB::transaction(function () use ($payment, $message) {
            $previous = $payment->status->value;

            $payment->update([
                'status' => PaymentStatus::Chargeback,
                'metadata' => array_merge($payment->metadata ?? [], [
                    'chargeback' => [
                        'message' => $message,
                        'at' => now()->toIso8601String(),
                    ],
                ]),
            ]);

            SubscriptionAuditLog::create([
                'company_id' => $payment->subscription->company_id,
                'company_subscription_id' => $payment->subscription->id,
                'event_type' => SubscriptionEventType::PaymentChargeback,
                'previous_state' => ['status' => $previous],
                'new_state' => ['status' => PaymentStatus::Chargeback->value],
                'origin' => AuditOrigin::Gateway,
                'justification' => $message,
                'metadata' => [
                    'payment_id' => $payment->id,
                ],
            ]);

            return $payment->fresh();
        });
    }
}