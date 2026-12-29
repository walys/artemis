<?php

namespace App\Http\Controllers\Admin\Subscription;

use App\Http\Controllers\Controller;
use App\Models\Plans\Plan;
use App\Services\Subscriptions\ConsumptionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function __construct(
        private ConsumptionService $consumption,
    ) {}

    /**
     * Página "Minha assinatura".
     */
    public function index(Request $request): Response
    {
        $company = $request->attributes->get('company');

        $subscription = $company->subscriptions()
            ->orderByDesc('id')
            ->with(['plan.features', 'downgradePlan'])
            ->first();

        $payments = $subscription
            ? $subscription->payments()->orderByDesc('id')->limit(20)->get()
            : collect();

        $usage = [];

        if ($subscription) {
            foreach (ConsumptionService::METRICS as $metric) {
                $usage[$metric] = [
                    'limit' => $this->consumption->effectiveLimit($subscription, $metric),
                    'consumed' => $this->consumption->currentConsumption($subscription, $metric),
                    'remaining' => $this->consumption->remaining($subscription, $metric),
                ];
            }
        }

        $plans = Plan::query()
            ->where('is_active', true)
            ->with(['features', 'prices' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('admin/subscription/Index', [
            'subscription' => $subscription,
            'payments' => $payments,
            'usage' => $usage,
            'plans' => $plans,
        ]);
    }

    /**
     * Página de upgrade.
     */
    public function upgradeForm(Request $request): Response
    {
        $company = $request->attributes->get('company');

        $subscription = $company->subscriptions()
            ->orderByDesc('id')
            ->with(['plan.features'])
            ->first();

        $plans = Plan::query()
            ->where('is_active', true)
            ->where('id', '!=', $subscription?->plan_id)
            ->with(['features', 'prices' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('admin/subscription/Upgrade', [
            'subscription' => $subscription,
            'plans' => $plans,
        ]);
    }

    /**
     * Página de downgrade.
     */
    public function downgradeForm(Request $request): Response
    {
        $company = $request->attributes->get('company');

        $subscription = $company->subscriptions()
            ->orderByDesc('id')
            ->with(['plan.features', 'downgradePlan'])
            ->first();

        $plans = Plan::query()
            ->where('is_active', true)
            ->where('id', '!=', $subscription?->plan_id)
            ->with(['features', 'prices' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('admin/subscription/Downgrade', [
            'subscription' => $subscription,
            'plans' => $plans,
        ]);
    }

    /**
     * Página de assinatura expirada.
     */
    public function expired(Request $request): Response
    {
        $company = $request->attributes->get('company');

        $subscription = $company->subscriptions()
            ->orderByDesc('id')
            ->with('plan')
            ->first();

        return Inertia::render('admin/subscription/Expired', [
            'subscription' => $subscription,
        ]);
    }
}