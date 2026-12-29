<?php

namespace App\Http\Controllers\Api\Master\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Enums\Subscriptions\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Subscriptions\SubscriptionPayment;
use App\Services\Subscriptions\CourtesyService;
use App\Services\Subscriptions\PaymentService;
use App\Services\Subscriptions\PlanChangeService;
use App\Services\Subscriptions\SubscriptionSwapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SubscriptionApiController extends Controller
{
    public function __construct(
        private CourtesyService $courtesy,
        private PaymentService $payment,
        private PlanChangeService $planChange,
        private SubscriptionSwapService $swap,
    ) {}

    /**
     * Concede cortesia (regras 6–8, 10, 77).
     */
    public function grantCourtesy(Request $request, CompanySubscription $subscription): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:1'],
            'justification' => ['required', 'string', 'min:3'],
        ]);

        $updated = $this->courtesy->grant(
            subscription: $subscription,
            master: $master,
            days: $validated['days'] ?? null,
            justification: $validated['justification'],
        );

        return response()->json([
            'message' => __('Cortesia concedida com sucesso.'),
            'subscription' => $this->serialize($updated),
        ]);
    }

    /**
     * Prorroga cortesia (P6).
     */
    public function extendCourtesy(Request $request, CompanySubscription $subscription): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'days' => ['required', 'integer', 'min:1'],
            'justification' => ['required', 'string', 'min:3'],
        ]);

        $updated = $this->courtesy->extend(
            subscription: $subscription,
            master: $master,
            days: (int) $validated['days'],
            justification: $validated['justification'],
        );

        return response()->json([
            'message' => __('Cortesia prorrogada com sucesso.'),
            'subscription' => $this->serialize($updated),
        ]);
    }

    /**
     * Revoga cortesia.
     */
    public function revokeCourtesy(Request $request, CompanySubscription $subscription): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'justification' => ['required', 'string', 'min:3'],
        ]);

        $updated = $this->courtesy->revoke(
            subscription: $subscription,
            master: $master,
            justification: $validated['justification'],
        );

        return response()->json([
            'message' => __('Cortesia revogada com sucesso.'),
            'subscription' => $this->serialize($updated),
        ]);
    }

    /**
     * Suspensão administrativa (regra 15, 78).
     */
    public function suspend(Request $request, CompanySubscription $subscription): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'justification' => ['required', 'string', 'min:3'],
        ]);

        if ($subscription->status === SubscriptionStatus::Suspended) {
            return response()->json([
                'message' => __('A assinatura já está suspensa.'),
            ], 422);
        }

        $previous = ['status' => $subscription->status->value];

        $subscription->update([
            'status' => SubscriptionStatus::Suspended,
        ]);

        SubscriptionAuditLog::create([
            'company_id' => $subscription->company_id,
            'company_subscription_id' => $subscription->id,
            'event_type' => SubscriptionEventType::SubscriptionSuspended,
            'previous_state' => $previous,
            'new_state' => ['status' => SubscriptionStatus::Suspended->value],
            'origin' => AuditOrigin::Master,
            'user_master_id' => $master?->id,
            'justification' => $validated['justification'],
        ]);

        return response()->json([
            'message' => __('Assinatura suspensa com sucesso.'),
            'subscription' => $this->serialize($subscription->fresh()),
        ]);
    }

    /**
     * Reativa assinatura suspensa (Master).
     */
    public function unsuspend(Request $request, CompanySubscription $subscription): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'justification' => ['required', 'string', 'min:3'],
        ]);

        if ($subscription->status !== SubscriptionStatus::Suspended) {
            return response()->json([
                'message' => __('A assinatura não está suspensa.'),
            ], 422);
        }

        $previous = ['status' => $subscription->status->value];

        // Volta para active (ou trialing, se ainda estiver em teste)
        $newStatus = ($subscription->trial_ends_at !== null
            && $subscription->trial_ends_at->isFuture())
            ? SubscriptionStatus::Trialing
            : SubscriptionStatus::Active;

        $subscription->update([
            'status' => $newStatus,
        ]);

        SubscriptionAuditLog::create([
            'company_id' => $subscription->company_id,
            'company_subscription_id' => $subscription->id,
            'event_type' => SubscriptionEventType::SubscriptionReactivated,
            'previous_state' => $previous,
            'new_state' => ['status' => $newStatus->value],
            'origin' => AuditOrigin::Master,
            'user_master_id' => $master?->id,
            'justification' => $validated['justification'],
        ]);

        return response()->json([
            'message' => __('Assinatura reativada com sucesso.'),
            'subscription' => $this->serialize($subscription->fresh()),
        ]);
    }

    /**
     * Confirma pagamento manualmente (regras 4, 5, 43, 46).
     */
    public function confirmPayment(
        Request $request,
        CompanySubscription $subscription,
        SubscriptionPayment $payment
    ): JsonResponse {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'justification' => ['nullable', 'string'],
        ]);

        if ($payment->company_subscription_id !== $subscription->id) {
            return response()->json([
                'message' => __('O pagamento não pertence a esta assinatura.'),
            ], 422);
        }

        $confirmed = $this->payment->confirm(
            payment: $payment,
            master: $master,
            justification: $validated['justification'] ?? 'Confirmação manual pelo Master.',
        );

        return response()->json([
            'message' => __('Pagamento confirmado com sucesso.'),
            'payment' => [
                'id' => $confirmed->id,
                'status' => $confirmed->status->value,
                'paid_at' => optional($confirmed->paid_at)->toIso8601String(),
            ],
            'subscription' => $this->serialize($confirmed->subscription->fresh()),
        ]);
    }

    /**
     * Troca de assinatura (P4, regra 34.1).
     */
    public function swap(Request $request, CompanySubscription $subscription): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'plan_price_id' => ['required', 'integer', 'exists:plan_prices,id'],
            'justification' => ['required', 'string', 'min:3'],
            'grant_trial' => ['sometimes', 'boolean'],
        ]);

        $new = $this->swap->swap(
            current: $subscription,
            newPlanId: (int) $validated['plan_id'],
            newPlanPriceId: (int) $validated['plan_price_id'],
            origin: AuditOrigin::Master,
            master: $master,
            justification: $validated['justification'],
            grantTrial: (bool) ($validated['grant_trial'] ?? false),
        );

        return response()->json([
            'message' => __('Assinatura trocada com sucesso.'),
            'subscription' => $this->serialize($new),
        ]);
    }

    private function serialize(CompanySubscription $subscription): array
    {
        return [
            'id' => $subscription->id,
            'company_id' => $subscription->company_id,
            'status' => $subscription->status->value,
            'plan_id' => $subscription->plan_id,
            'amount' => $subscription->amount,
            'currency' => $subscription->currency,
            'billing_interval' => $subscription->billing_interval,
            'current_period_start' => optional($subscription->current_period_start)->toIso8601String(),
            'current_period_end' => optional($subscription->current_period_end)->toIso8601String(),
            'trial_ends_at' => optional($subscription->trial_ends_at)->toIso8601String(),
            'courtesy_ends_at' => optional($subscription->courtesy_ends_at)->toIso8601String(),
            'courtesy_granted_by' => $subscription->courtesy_granted_by,
            'grace_period_ends_at' => optional($subscription->grace_period_ends_at)->toIso8601String(),
            'credit_balance' => $subscription->credit_balance,
            'cancel_at_period_end' => (bool) $subscription->cancel_at_period_end,
            'downgrade_plan_id' => $subscription->downgrade_plan_id,
            'downgrade_scheduled_at' => optional($subscription->downgrade_scheduled_at)->toIso8601String(),
        ];
    }
}