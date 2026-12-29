<?php

namespace App\Http\Controllers\Master\Subscriptions;

use App\Http\Controllers\Controller;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Subscriptions\SubscriptionPayment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    /**
     * Lista de assinaturas (Master).
     */
    public function index(Request $request): Response
    {
        $subscriptions = CompanySubscription::query()
            ->with(['company:id,name', 'plan:id,name,code'])
            ->orderByDesc('id')
            ->paginate(20)
            ->through(fn (CompanySubscription $s) => [
                'id' => $s->id,
                'company' => $s->company ? [
                    'id' => $s->company->id,
                    'name' => $s->company->name,
                ] : null,
                'plan' => $s->plan ? [
                    'id' => $s->plan->id,
                    'name' => $s->plan->name,
                    'code' => $s->plan->code,
                ] : null,
                'status' => $s->status->value,
                'amount' => $s->amount,
                'currency' => $s->currency,
                'billing_interval' => $s->billing_interval,
                'current_period_end' => optional($s->current_period_end)->toIso8601String(),
                'trial_ends_at' => optional($s->trial_ends_at)->toIso8601String(),
                'courtesy_ends_at' => optional($s->courtesy_ends_at)->toIso8601String(),
                'is_blocked' => (bool) ($s->company?->is_blocked ?? false),
            ]);

        return Inertia::render('master/subscriptions/Index', [
            'subscriptions' => $subscriptions,
        ]);
    }

    /**
     * Detalhe de uma assinatura (Master).
     */
    public function show(CompanySubscription $subscription): Response
    {
        $subscription->load(['company', 'plan', 'downgradePlan']);

        $payments = SubscriptionPayment::query()
            ->where('company_subscription_id', $subscription->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return Inertia::render('master/subscriptions/Show', [
            'subscription' => $subscription,
            'payments' => $payments,
        ]);
    }

    /**
     * Auditoria de uma assinatura (Master).
     */
    public function audit(CompanySubscription $subscription): Response
    {
        $logs = SubscriptionAuditLog::query()
            ->where('company_subscription_id', $subscription->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return Inertia::render('master/subscriptions/Audit', [
            'subscription' => $subscription->load(['company', 'plan']),
            'logs' => $logs,
        ]);
    }
}