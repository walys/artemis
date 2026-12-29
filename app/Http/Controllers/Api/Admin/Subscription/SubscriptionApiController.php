<?php

namespace App\Http\Controllers\Api\Admin\Subscription;

use App\Enums\Subscriptions\AuditOrigin;
use App\Http\Controllers\Controller;
use App\Models\Plans\PlanPrice;
use App\Models\Subscriptions\CompanySubscription;
use App\Services\Subscriptions\PlanChangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SubscriptionApiController extends Controller
{
    public function __construct(
        private PlanChangeService $planChange,
    ) {}

    /**
     * Upgrade de plano (regras 25–28, 53–59, P1).
     */
    public function upgrade(Request $request): JsonResponse
    {
        $company = $request->attributes->get('company');
        $user = Auth::guard('admin')->user();

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'plan_price_id' => ['required', 'integer', 'exists:plan_prices,id'],
        ]);

        $subscription = $this->currentSubscription($company);

        if (! $subscription) {
            return response()->json([
                'message' => __('Não há assinatura ativa para esta empresa.'),
            ], 422);
        }

        $updated = $this->planChange->upgrade(
            subscription: $subscription,
            newPlanId: (int) $validated['plan_id'],
            newPlanPriceId: (int) $validated['plan_price_id'],
            origin: AuditOrigin::User,
            user: $user,
            justification: $request->input('justification'),
        );

        return response()->json([
            'message' => __('Upgrade solicitado com sucesso.'),
            'subscription' => $this->serialize($updated),
        ]);
    }

    /**
     * Downgrade de plano (regras 29–31, P2).
     */
    public function downgrade(Request $request): JsonResponse
    {
        $company = $request->attributes->get('company');
        $user = Auth::guard('admin')->user();

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $subscription = $this->currentSubscription($company);

        if (! $subscription) {
            return response()->json([
                'message' => __('Não há assinatura ativa para esta empresa.'),
            ], 422);
        }

        $updated = $this->planChange->downgrade(
            subscription: $subscription,
            newPlanId: (int) $validated['plan_id'],
            origin: AuditOrigin::User,
            user: $user,
            justification: $request->input('justification'),
        );

        return response()->json([
            'message' => __('Downgrade agendado com sucesso.'),
            'subscription' => $this->serialize($updated),
        ]);
    }

    /**
     * Cancela downgrade agendado (regra 18 / 29.2).
     */
    public function cancelScheduledDowngrade(Request $request): JsonResponse
    {
        $company = $request->attributes->get('company');
        $user = Auth::guard('admin')->user();

        $subscription = $this->currentSubscription($company);

        if (! $subscription) {
            return response()->json([
                'message' => __('Não há assinatura ativa para esta empresa.'),
            ], 422);
        }

        $updated = $this->planChange->cancelScheduledDowngrade(
            subscription: $subscription,
            origin: AuditOrigin::User,
            user: $user,
            justification: $request->input('justification'),
        );

        return response()->json([
            'message' => __('Downgrade agendado cancelado com sucesso.'),
            'subscription' => $this->serialize($updated),
        ]);
    }

    /**
     * Cancelamento solicitado pela empresa (regra 16).
     * Acesso até o final do período pago (cancel_at_period_end = true).
     */
    public function cancel(Request $request): JsonResponse
    {
        $company = $request->attributes->get('company');
        $user = Auth::guard('admin')->user();

        $subscription = $this->currentSubscription($company);

        if (! $subscription) {
            return response()->json([
                'message' => __('Não há assinatura ativa para esta empresa.'),
            ], 422);
        }

        if ($subscription->cancel_at_period_end) {
            return response()->json([
                'message' => __('O cancelamento já está agendado para o fim do período.'),
            ], 422);
        }

        $previous = [
            'cancel_at_period_end' => $subscription->cancel_at_period_end,
        ];

        $subscription->update([
            'cancel_at_period_end' => true,
        ]);

        \App\Models\Subscriptions\SubscriptionAuditLog::create([
            'company_id' => $subscription->company_id,
            'company_subscription_id' => $subscription->id,
            'event_type' => \App\Enums\Subscriptions\SubscriptionEventType::SubscriptionCanceled,
            'previous_state' => $previous,
            'new_state' => ['cancel_at_period_end' => true],
            'origin' => AuditOrigin::User,
            'user_id' => $user?->id,
            'justification' => $request->input('justification'),
        ]);

        return response()->json([
            'message' => __('Cancelamento agendado para o fim do período pago.'),
            'subscription' => $this->serialize($subscription->fresh()),
        ]);
    }

    /**
     * Reversão do cancelamento (regra 18) — antes do vencimento.
     */
    public function reactivate(Request $request): JsonResponse
    {
        $company = $request->attributes->get('company');
        $user = Auth::guard('admin')->user();

        $subscription = $this->currentSubscription($company);

        if (! $subscription) {
            return response()->json([
                'message' => __('Não há assinatura ativa para esta empresa.'),
            ], 422);
        }

        if (! $subscription->cancel_at_period_end) {
            return response()->json([
                'message' => __('A assinatura não está com cancelamento agendado.'),
            ], 422);
        }

        $previous = [
            'cancel_at_period_end' => $subscription->cancel_at_period_end,
        ];

        $subscription->update([
            'cancel_at_period_end' => false,
        ]);

        \App\Models\Subscriptions\SubscriptionAuditLog::create([
            'company_id' => $subscription->company_id,
            'company_subscription_id' => $subscription->id,
            'event_type' => \App\Enums\Subscriptions\SubscriptionEventType::SubscriptionReactivated,
            'previous_state' => $previous,
            'new_state' => ['cancel_at_period_end' => false],
            'origin' => AuditOrigin::User,
            'user_id' => $user?->id,
            'justification' => $request->input('justification') ?? 'Reversão de cancelamento.',
        ]);

        return response()->json([
            'message' => __('Cancelamento revertido com sucesso.'),
            'subscription' => $this->serialize($subscription->fresh()),
        ]);
    }

    /**
     * Histórico de pagamentos (regra 73 — proprietário consulta).
     */
    public function payments(Request $request): JsonResponse
    {
        $company = $request->attributes->get('company');

        $subscription = $this->currentSubscription($company);

        if (! $subscription) {
            return response()->json(['payments' => []]);
        }

        $payments = $subscription->payments()
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'amount' => $p->amount,
                'amount_refunded' => $p->amount_refunded,
                'currency' => $p->currency,
                'status' => $p->status->value,
                'payment_method' => $p->payment_method,
                'due_at' => optional($p->due_at)->toIso8601String(),
                'paid_at' => optional($p->paid_at)->toIso8601String(),
                'refunded_at' => optional($p->refunded_at)->toIso8601String(),
                'period_start' => optional($p->period_start)->toDateString(),
                'period_end' => optional($p->period_end)->toDateString(),
                'is_first_billing' => (bool) $p->is_first_billing,
            ]);

        return response()->json([
            'payments' => $payments,
        ]);
    }

    private function currentSubscription($company): ?CompanySubscription
    {
        return $company->subscriptions()
            ->orderByDesc('id')
            ->first();
    }

    private function serialize(CompanySubscription $subscription): array
    {
        return [
            'id' => $subscription->id,
            'status' => $subscription->status->value,
            'plan_id' => $subscription->plan_id,
            'amount' => $subscription->amount,
            'currency' => $subscription->currency,
            'billing_interval' => $subscription->billing_interval,
            'current_period_start' => optional($subscription->current_period_start)->toIso8601String(),
            'current_period_end' => optional($subscription->current_period_end)->toIso8601String(),
            'trial_ends_at' => optional($subscription->trial_ends_at)->toIso8601String(),
            'courtesy_ends_at' => optional($subscription->courtesy_ends_at)->toIso8601String(),
            'grace_period_ends_at' => optional($subscription->grace_period_ends_at)->toIso8601String(),
            'credit_balance' => $subscription->credit_balance,
            'cancel_at_period_end' => (bool) $subscription->cancel_at_period_end,
            'downgrade_plan_id' => $subscription->downgrade_plan_id,
            'downgrade_scheduled_at' => optional($subscription->downgrade_scheduled_at)->toIso8601String(),
        ];
    }
}