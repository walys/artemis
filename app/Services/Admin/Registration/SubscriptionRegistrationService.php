<?php

namespace App\Services\Admin\Registration;

use App\Models\Plans\Plan;
use App\Models\Plans\PlanPrice;
use App\Models\Companies\Company;
use App\Models\Subscriptions\CompanySubscription;
use Illuminate\Validation\ValidationException;

class SubscriptionRegistrationService
{
    public function create(
        Company $company,
        int $planId,
        int $planPriceId,
        \DateTimeInterface $registeredAt
    ): CompanySubscription {
        $plan = Plan::query()
            ->whereKey($planId)
            ->where('is_active', true)
            ->first();

        if (!$plan) {
            throw ValidationException::withMessages([
                'plan_id' => ['O plano selecionado não está disponível.'],
            ]);
        }

        $price = PlanPrice::query()
            ->whereKey($planPriceId)
            ->where('plan_id', $plan->id)
            ->where('is_active', true)
            ->first();

        if (!$price) {
            throw ValidationException::withMessages([
                'plan_price_id' => [
                    'O preço selecionado não está disponível para este plano.',
                ],
            ]);
        }

        $isFree = strtolower($plan->code) === 'free';

        $trialEndsAt = $isFree
            ? null
            : \Illuminate\Support\Carbon::instance(
                \DateTime::createFromInterface($registeredAt)
            )->addDays(14);

        return CompanySubscription::create([
            'company_id' => $company->id,
            'plan_id' => $plan->id,

            'currency' => $price->currency,
            'billing_interval' => $price->billing_interval,
            'amount' => $price->amount,

            'status' => $isFree ? 'active' : 'pending',

            'started_at' => $registeredAt,
            'trial_ends_at' => $trialEndsAt,

            'first_billing_adjustment_applied' => false,
            'billing_day' => null,
            'billing_day_defined_at' => null,
        ]);
    }
}
