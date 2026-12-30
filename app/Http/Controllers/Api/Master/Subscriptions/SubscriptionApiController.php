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
use App\Services\Subscriptions\PlanCustomizationService;

class SubscriptionApiController extends Controller
{
    public function __construct(
        private CourtesyService $courtesy,
        private PaymentService $payment,
        private PlanChangeService $planChange,
        private SubscriptionSwapService $swap,
        private PlanCustomizationService $customization,
    ) {}

    /**
     * Lista de assinaturas (JSON — para o GridTable).
     */
    public function index(Request $request): JsonResponse
    {
        // Uma linha por empresa: a assinatura responsável (acessível)
        // (active, trialing, past_due, pending). Se a empresa não tiver
        // nenhuma acessível, pega a mais recente (para não sumir da lista).
        $query = CompanySubscription::query()
            ->with(['company:id,name,is_blocked', 'plan:id,name,code'])
            ->whereIn('id', function ($sub) {
                // Para cada company_id, o id da assinatura responsável
                // (maior id entre as acessíveis; se não houver, o maior id geral)
                $sub->selectRaw('MAX(id)')
                    ->from('company_subscriptions as cs2')
                    ->whereColumn('cs2.company_id', 'company_subscriptions.company_id')
                    ->whereIn('cs2.status', ['active', 'trialing', 'past_due', 'pending'])
                    ->groupBy('cs2.company_id');
            });

        // Fallback: empresas sem assinatura acessível (pega a mais recente geral)
        $companiesWithAccessible = (clone $query)->pluck('company_id')->all();

        $fallbackIds = CompanySubscription::query()
            ->selectRaw('MAX(id) as id')
            ->whereNotIn('company_id', $companiesWithAccessible)
            ->groupBy('company_id')
            ->pluck('id')
            ->all();

        if (! empty($fallbackIds)) {
            $query = CompanySubscription::query()
                ->with(['company:id,name,is_blocked', 'plan:id,name,code'])
                ->whereIn('id', array_merge(
                    (clone $query)->pluck('id')->all(),
                    $fallbackIds
                ));
        }

        // Filtros (aplicados na assinatura responsável)
        if ($request->filled('company_name')) {
            $query->whereHas('company', function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->input('company_name').'%');
            });
        }

        if ($request->filled('plan_id')) {
            $query->where('plan_id', $request->input('plan_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('is_blocked')) {
            $isBlocked = filter_var($request->input('is_blocked'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isBlocked !== null) {
                $query->whereHas('company', function ($q) use ($isBlocked) {
                    $q->where('is_blocked', $isBlocked);
                });
            }
        }

        $subscriptions = $query
            ->orderByDesc('id')
            ->get()
            ->map(fn (CompanySubscription $s) => [
                'id' => $s->id,
                'company_id' => $s->company_id,
                'company_name' => $s->company?->name ?? '-',
                'company_is_blocked' => (bool) ($s->company?->is_blocked ?? false),
                'plan_id' => $s->plan_id,
                'plan_name' => $s->plan?->name ?? '-',
                'status' => $s->status->value,
                'amount' => $s->amount,
                'amount_formatted' => number_format($s->amount / 100, 2, ',', '.'),
                'currency' => $s->currency,
                'billing_interval' => $s->billing_interval,
                'current_period_end' => optional($s->current_period_end)->toIso8601String(),
                'current_period_end_formatted' => optional($s->current_period_end)->format('d/m/Y'),
                'trial_ends_at' => optional($s->trial_ends_at)->toIso8601String(),
                'courtesy_ends_at' => optional($s->courtesy_ends_at)->toIso8601String(),
                'is_blocked' => (bool) ($s->company?->is_blocked ?? false),
            ]);

        return response()->json([
            'subscriptions' => $subscriptions,
        ]);
    }

    /**
     * Detalhe de uma assinatura (JSON — para o Form do Master).
     */
    public function show(CompanySubscription $subscription): JsonResponse
    {
        $subscription->load([
            'company:id,name,is_blocked',
            'plan:id,name,code',
            'plan.features',
            'plan.prices' => fn ($q) => $q->where('is_active', true),
            'downgradePlan:id,name',
            'overrides',
        ]);

        $payments = SubscriptionPayment::query()
            ->where('company_subscription_id', $subscription->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (SubscriptionPayment $p) => [
                'id' => $p->id,
                'amount' => $p->amount,
                'billing_interval' => $p->billing_interval,
                'amount_formatted' => number_format($p->amount / 100, 2, ',', '.'),
                'currency' => $p->currency,
                'status' => $p->status->value,
                'due_at' => optional($p->due_at)->toIso8601String(),
                'due_at_formatted' => optional($p->due_at)->format('d/m/Y'),
                'paid_at' => optional($p->paid_at)->toIso8601String(),
                'paid_at_formatted' => optional($p->paid_at)->format('d/m/Y'),
            ]);

        // Overrides (lista simples override_key => override_value)
        $overrides = [];
        foreach ($subscription->overrides as $override) {
            $value = $override->override_value;
            if (is_array($value) && array_key_exists('value', $value)) {
                $value = $value['value'];
            }
            $overrides[$override->override_key] = (int) $value;
        }

        // Limites efetivos (override > snapshot da assinatura > plan_features)
        $effectiveLimits = [];
        $features = $subscription->plan?->features;

        foreach (['max_exams', 'max_laboratories', 'max_users', 'max_branches'] as $metric) {
            $effectiveLimits[$metric] = $overrides[$metric]
                ?? $subscription->{$metric}
                ?? (int) ($features?->{$metric} ?? 0);
        }

        // Histórico: assinaturas encerradas da mesma empresa
        $history = CompanySubscription::query()
            ->where('company_id', $subscription->company_id)
            ->where('id', '!=', $subscription->id)
            ->whereIn('status', ['expired', 'canceled', 'suspended'])
            ->with(['plan:id,name,code'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (CompanySubscription $s) => [
                'id' => $s->id,
                'plan_name' => $s->plan?->name ?? '-',
                'plan_code' => $s->plan?->code ?? null,
                'amount' => $s->amount,
                'amount_formatted' => number_format($s->amount / 100, 2, ',', '.'),
                'currency' => $s->currency,
                'billing_interval' => $s->billing_interval,
                'status' => $s->status->value,
                'started_at' => optional($s->started_at)->toIso8601String(),
                'current_period_start' => optional($s->current_period_start)->toIso8601String(),
                'current_period_end' => optional($s->current_period_end)->toIso8601String(),
                'ended_at' => optional($s->ended_at)->toIso8601String(),
                'replaces_subscription_id' => $s->replaces_subscription_id,
                'replaced_by_subscription_id' => $s->replaced_by_subscription_id,
            ]);

        return response()->json([
            'subscription' => array_merge($this->serialize($subscription), [
                'company' => $subscription->company ? [
                    'id' => $subscription->company->id,
                    'name' => $subscription->company->name,
                    'is_blocked' => (bool) $subscription->company->is_blocked,
                ] : null,
                'plan' => $subscription->plan ? [
                    'id' => $subscription->plan->id,
                    'name' => $subscription->plan->name,
                    'code' => $subscription->plan->code,
                    'features' => $features ? [
                        'max_exams' => (int) $features->max_exams,
                        'max_laboratories' => (int) $features->max_laboratories,
                        'max_users' => (int) $features->max_users,
                        'max_branches' => (int) $features->max_branches,
                    ] : null,
                    'prices' => $subscription->plan->prices->map(fn ($p) => [
                        'id' => $p->id,
                        'currency' => $p->currency,
                        'billing_interval' => $p->billing_interval,
                        'amount' => $p->amount,
                    ])->values()->all(),
                ] : null,
                'downgrade_plan' => $subscription->downgradePlan ? [
                    'id' => $subscription->downgradePlan->id,
                    'name' => $subscription->downgradePlan->name,
                ] : null,
                'overrides' => $overrides,
                'effective_limits' => $effectiveLimits,
            ]),
            'payments' => $payments,
            'history' => $history,
        ]);
    }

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
            'billing_interval' => ['nullable', 'string', 'in:monthly,yearly'],
            'justification' => ['required', 'string', 'min:3'],
            'grant_trial' => ['sometimes', 'boolean'],
        ]);

        $new = $this->swap->swap(
            current: $subscription,
            newPlanId: (int) $validated['plan_id'],
            billingInterval: $validated['billing_interval'] ?? null,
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
            'max_exams' => (int) $subscription->max_exams,
            'max_laboratories' => (int) $subscription->max_laboratories,
            'max_users' => (int) $subscription->max_users,
            'max_branches' => (int) $subscription->max_branches,
            'reports' => (bool) $subscription->reports,
            'financial_management' => (bool) $subscription->financial_management,
            'custom_branding' => (bool) $subscription->custom_branding,
            'data_export' => (bool) $subscription->data_export,
        ];
    }


    public function customize(Request $request, CompanySubscription $subscription): JsonResponse
    {
        $master = Auth::guard('master')->user();

        $validated = $request->validate([
            'amount' => ['nullable', 'integer', 'min:0'],
            'billing_interval' => ['nullable', 'string', 'in:monthly,yearly'],
            'max_exams' => ['nullable', 'integer', 'min:-1'],
            'max_laboratories' => ['nullable', 'integer', 'min:-1'],
            'max_users' => ['nullable', 'integer', 'min:-1'],
            'max_branches' => ['nullable', 'integer', 'min:-1'],
            'reports' => ['nullable', 'boolean'],
            'financial_management' => ['nullable', 'boolean'],
            'custom_branding' => ['nullable', 'boolean'],
            'data_export' => ['nullable', 'boolean'],
            'justification' => ['required', 'string', 'min:3'],
        ]);

        $updated = $this->customization->customize(
            subscription: $subscription,
            data: $validated,
            origin: AuditOrigin::Master,
            master: $master,
            justification: $validated['justification'],
        );

        return response()->json([
            'message' => __('Assinatura personalizada com sucesso.'),
            'subscription' => $this->serialize($updated),
        ]);
    }
}