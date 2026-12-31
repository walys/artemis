<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\PaymentStatus;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Subscriptions\SubscriptionPayment;
use App\Models\Users\User;
use App\Models\Users\UserMaster;
use Illuminate\Support\Facades\DB;

class PlanCustomizationService
{
    /**
     * Personaliza a assinatura atual: valor (amount), periodicidade (billing_interval)
     * e limites/features (max_exams, max_laboratories, max_users, max_branches,
     * reports, financial_management, custom_branding, data_export).
     *
     * Não troca de plano, não cria nova assinatura, não encerra a atual.
     * Grava direto em company_subscriptions e audita (SubscriptionCustomized).
     *
     * Se o amount mudar, atualiza também os pagamentos pendentes (status = pending)
     * da assinatura para refletir o novo valor (Opção A — decisão de negócio).
     * Pagamentos já confirmados/estornados/etc. não são alterados (histórico).
     * Cada pagamento ajustado é auditado (PaymentUpdated).
     *
     * OBS: subscription_payments NÃO tem coluna billing_interval — o billing_interval
     * efetivo é o da assinatura (company_subscriptions.billing_interval). Por isso
     * o customize só atualiza o amount do pagamento.
     */
    public function customize(
        CompanySubscription $subscription,
        array $data,
        AuditOrigin $origin,
        ?User $user = null,
        ?UserMaster $master = null,
        ?string $justification = null,
    ): CompanySubscription {
        return DB::transaction(function () use (
            $subscription,
            $data,
            $origin,
            $user,
            $master,
            $justification
        ) {
            $previous = [
                'amount' => $subscription->amount,
                'billing_interval' => $subscription->billing_interval,
                'max_exams' => $subscription->max_exams,
                'max_laboratories' => $subscription->max_laboratories,
                'max_users' => $subscription->max_users,
                'max_branches' => $subscription->max_branches,
                'reports' => (bool) $subscription->reports,
                'financial_management' => (bool) $subscription->financial_management,
                'custom_branding' => (bool) $subscription->custom_branding,
                'data_export' => (bool) $subscription->data_export,
            ];

            $updates = [];

            if (array_key_exists('amount', $data) && $data['amount'] !== null) {
                $updates['amount'] = (int) $data['amount'];
            }

            if (array_key_exists('billing_interval', $data) && $data['billing_interval'] !== null) {
                $updates['billing_interval'] = $data['billing_interval'];
            }

            foreach ([
                'max_exams',
                'max_laboratories',
                'max_users',
                'max_branches',
            ] as $metric) {
                if (array_key_exists($metric, $data) && $data[$metric] !== null) {
                    $updates[$metric] = (int) $data[$metric];
                }
            }

            foreach ([
                'reports',
                'financial_management',
                'custom_branding',
                'data_export',
            ] as $feature) {
                if (array_key_exists($feature, $data) && $data[$feature] !== null) {
                    $updates[$feature] = (bool) $data[$feature];
                }
            }

            if (empty($updates)) {
                return $subscription;
            }

            $subscription->update($updates);

            SubscriptionAuditLog::create([
                'company_id' => $subscription->company_id,
                'company_subscription_id' => $subscription->id,
                'event_type' => SubscriptionEventType::SubscriptionCustomized,
                'previous_state' => $previous,
                'new_state' => [
                    'amount' => $subscription->amount,
                    'billing_interval' => $subscription->billing_interval,
                    'max_exams' => $subscription->max_exams,
                    'max_laboratories' => $subscription->max_laboratories,
                    'max_users' => $subscription->max_users,
                    'max_branches' => $subscription->max_branches,
                    'reports' => (bool) $subscription->reports,
                    'financial_management' => (bool) $subscription->financial_management,
                    'custom_branding' => (bool) $subscription->custom_branding,
                    'data_export' => (bool) $subscription->data_export,
                ],
                'origin' => $origin,
                'user_id' => $user?->id,
                'user_master_id' => $master?->id,
                'justification' => $justification,
            ]);

            // Atualiza os pagamentos pendentes da assinatura (Opção A)
            // Só o amount (subscription_payments não tem billing_interval).
            $amountChanged = array_key_exists('amount', $updates);

            if ($amountChanged) {
                $pendingPayments = SubscriptionPayment::query()
                    ->where('company_subscription_id', $subscription->id)
                    ->where('status', PaymentStatus::Pending)
                    ->get();

                foreach ($pendingPayments as $payment) {
                    $paymentPrevious = [
                        'amount' => $payment->amount,
                    ];

                    $payment->update([
                        'amount' => $subscription->amount,
                    ]);

                    SubscriptionAuditLog::create([
                        'company_id' => $subscription->company_id,
                        'company_subscription_id' => $subscription->id,
                        'event_type' => SubscriptionEventType::PaymentUpdated,
                        'previous_state' => $paymentPrevious,
                        'new_state' => [
                            'amount' => $payment->amount,
                        ],
                        'origin' => $origin,
                        'user_id' => $user?->id,
                        'user_master_id' => $master?->id,
                        'justification' => 'Pagamento pendente atualizado por personalização de plano.',
                        'metadata' => [
                            'payment_id' => $payment->id,
                            'operation_id' => $payment->operation_id,
                        ],
                    ]);
                }
            }

            return $subscription->fresh();
        });
    }
}