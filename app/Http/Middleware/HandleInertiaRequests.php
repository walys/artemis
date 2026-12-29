<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Illuminate\Support\Facades\Auth;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        if($this->AuthMaster($request)['master'] && $this->AuthMaster($request)['master']->is_active) {
            return array_merge(parent::share($request), [
                'auth' => $this->AuthMaster($request),
            ]);
        } else {
            return array_merge(parent::share($request), [
                'auth' => $this->AuthUser($request),
            ]);
        }
    }

    public function AuthMaster(Request $request): array
    {
        $guard = Auth::guard('master');
        $user = $guard->user();
        $userSettings = $user ? $user->settings : null;
        return [
            'master' => $user,
            'userSettings' => $userSettings,
        ];
    }

    public function AuthUser(Request $request): array
    {
        $user = $request->user();
        $company = null;
        $companyUser = null;
        $subscription = null;
        $permissions = [];
        $notificationsUnread = 0;


        if ($user) {
            $companyUser = \App\Models\Companies\CompanyUser::query()
                ->where('user_id', $user->id)
                ->with('company')
                ->first();

            if ($companyUser) {
                $company = $companyUser->company;

                $subscription = $company->subscriptions()
                    ->whereIn('status', [
                        \App\Enums\Subscriptions\SubscriptionStatus::Active,
                        \App\Enums\Subscriptions\SubscriptionStatus::Trialing,
                        \App\Enums\Subscriptions\SubscriptionStatus::Pending,
                        \App\Enums\Subscriptions\SubscriptionStatus::PastDue,
                        \App\Enums\Subscriptions\SubscriptionStatus::Suspended,
                    ])
                    ->orderByDesc('id')
                    ->with(['plan', 'downgradePlan'])
                    ->first();

                $permissions = $companyUser->effectivePermissionCodes();

                $notificationsUnread = \App\Models\Subscriptions\SubscriptionNotification::query()
                    ->where('user_id', $user->id)
                    ->whereNull('read_at')
                    ->count();
            }
        }

        return [
            'user' => $user,
            'company' => $company ? [
                'id' => $company->id,
                'name' => $company->name,
                'is_blocked' => (bool) $company->is_blocked,
                'is_owner' => (bool) ($companyUser?->is_owner ?? false),
            ] : null,
            'subscription' => $subscription ? [
                'id' => $subscription->id,
                'status' => $subscription->status->value,
                'plan' => $subscription->plan ? [
                    'id' => $subscription->plan->id,
                    'name' => $subscription->plan->name,
                    'code' => $subscription->plan->code,
                ] : null,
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
                'downgrade_plan' => $subscription->downgradePlan ? [
                    'id' => $subscription->downgradePlan->id,
                    'name' => $subscription->downgradePlan->name,
                ] : null,
            ] : null,
            'permissions' => $permissions,
            'notifications_unread_count' => $notificationsUnread,
        ];
    }
}
