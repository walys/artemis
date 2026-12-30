<?php

namespace App\Services\Subscriptions;

use App\Models\Plans\CompanyPlanOverride;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionConsumption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsumptionService
{
    public const METRICS = [
        'max_exams',
        'max_users',
        'max_branches',
        'max_laboratories',
    ];

    /**
     * Limite efetivo: override > coluna da assinatura (snapshot) > plan_features.
     */
    public function effectiveLimit(
        CompanySubscription $subscription,
        string $metric
    ): int {
        $this->assertMetric($metric);

        // 1) Override (prioridade máxima — regra 84)
        $override = CompanyPlanOverride::query()
            ->where('company_subscription_id', $subscription->id)
            ->where('override_key', $metric)
            ->first();

        if ($override !== null) {
            $value = $override->override_value;

            if (is_array($value) && array_key_exists('value', $value)) {
                return (int) $value['value'];
            }

            return (int) $value;
        }

        // 2) Snapshot da assinatura (absorvido do plan_features no cadastro/swap)
        $snapshot = $subscription->{$metric} ?? null;

        if ($snapshot !== null) {
            return (int) $snapshot;
        }

        // 3) Fallback: plan_features atual
        $features = $subscription->plan?->features;

        if ($features === null) {
            return 0;
        }

        return (int) ($features->{$metric} ?? 0);
    }

    public function currentConsumption(
        CompanySubscription $subscription,
        string $metric
    ): int {
        $this->assertMetric($metric);

        [$cycleStart, $cycleEnd] = $this->currentCycle($subscription);

        $consumption = SubscriptionConsumption::query()
            ->where('company_subscription_id', $subscription->id)
            ->where('metric', $metric)
            ->where('cycle_start', $cycleStart->toDateString())
            ->first();

        return $consumption?->consumed ?? 0;
    }

    public function remaining(
        CompanySubscription $subscription,
        string $metric
    ): int {
        $limit = $this->effectiveLimit($subscription, $metric);

        if ($limit === -1) {
            return -1;
        }

        $consumed = $this->currentConsumption($subscription, $metric);

        return max(0, $limit - $consumed);
    }

    public function assertCanConsume(
        CompanySubscription $subscription,
        string $metric,
        int $amount = 1
    ): void {
        $limit = $this->effectiveLimit($subscription, $metric);

        if ($limit === -1) {
            return;
        }

        $consumed = $this->currentConsumption($subscription, $metric);

        if ($consumed + $amount > $limit) {
            throw ValidationException::withMessages([
                $metric => [
                    __('Limite do plano atingido para :metric. Não é possível aumentar o consumo neste ciclo.', [
                        'metric' => $metric,
                    ]),
                ],
            ]);
        }
    }

    public function consume(
        CompanySubscription $subscription,
        string $metric,
        int $amount = 1,
        array $metadata = []
    ): SubscriptionConsumption {
        $this->assertMetric($metric);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => ['A quantidade a consumir deve ser maior que zero.'],
            ]);
        }

        return DB::transaction(function () use (
            $subscription,
            $metric,
            $amount,
            $metadata
        ) {
            $this->assertCanConsume($subscription, $metric, $amount);

            [$cycleStart, $cycleEnd] = $this->currentCycle($subscription);

            $consumption = SubscriptionConsumption::query()
                ->where('company_subscription_id', $subscription->id)
                ->where('metric', $metric)
                ->where('cycle_start', $cycleStart->toDateString())
                ->first();

            if ($consumption === null) {
                $consumption = SubscriptionConsumption::create([
                    'company_subscription_id' => $subscription->id,
                    'metric' => $metric,
                    'cycle_start' => $cycleStart->toDateString(),
                    'cycle_end' => $cycleEnd->toDateString(),
                    'consumed' => 0,
                ]);
            }

            $consumption->increment('consumed', $amount);

            return $consumption->fresh();
        });
    }

    public function release(
        CompanySubscription $subscription,
        string $metric,
        int $amount = 1
    ): SubscriptionConsumption {
        $this->assertMetric($metric);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => ['A quantidade a liberar deve ser maior que zero.'],
            ]);
        }

        return DB::transaction(function () use (
            $subscription,
            $metric,
            $amount
        ) {
            [$cycleStart, $cycleEnd] = $this->currentCycle($subscription);

            $consumption = SubscriptionConsumption::query()
                ->where('company_subscription_id', $subscription->id)
                ->where('metric', $metric)
                ->where('cycle_start', $cycleStart->toDateString())
                ->first();

            if ($consumption === null) {
                return SubscriptionConsumption::create([
                    'company_subscription_id' => $subscription->id,
                    'metric' => $metric,
                    'cycle_start' => $cycleStart->toDateString(),
                    'cycle_end' => $cycleEnd->toDateString(),
                    'consumed' => 0,
                ]);
            }

            $consumption->update([
                'consumed' => max(0, $consumption->consumed - $amount),
            ]);

            return $consumption->fresh();
        });
    }

    public function resetForNewCycle(CompanySubscription $subscription): void
    {
        // no-op: o novo ciclo é criado sob demanda no primeiro consume()
    }

    public function history(
        CompanySubscription $subscription,
        string $metric,
        int $limit = 12
    ) {
        $this->assertMetric($metric);

        return SubscriptionConsumption::query()
            ->where('company_subscription_id', $subscription->id)
            ->where('metric', $metric)
            ->orderByDesc('cycle_start')
            ->limit($limit)
            ->get();
    }

    public function currentCycle(CompanySubscription $subscription): array
    {
        $anchor = $subscription->current_period_start
            ?? $subscription->started_at
            ?? Carbon::now();

        $now = Carbon::now();

        if ($now->lt($anchor)) {
            $cycleStart = $anchor->copy();
        } else {
            $monthsDiff = $anchor->diffInMonths($now);

            $cycleStart = $anchor->copy()->addMonthsNoOverflow($monthsDiff);

            if ($cycleStart->gt($now)) {
                $cycleStart = $anchor->copy()->addMonthsNoOverflow($monthsDiff - 1);
            }
        }

        $cycleEnd = $cycleStart->copy()->addMonthNoOverflow()->subDay();

        return [$cycleStart, $cycleEnd];
    }

    private function assertMetric(string $metric): void
    {
        if (! in_array($metric, self::METRICS, true)) {
            throw ValidationException::withMessages([
                'metric' => [
                    __('Métrica inválida. Métricas suportadas: :metrics.', [
                        'metrics' => implode(', ', self::METRICS),
                    ]),
                ],
            ]);
        }
    }
}