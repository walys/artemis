<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\AuditOrigin;
use App\Enums\Subscriptions\SubscriptionEventType;
use App\Models\Plans\CompanyPlanOverride;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionAuditLog;
use App\Models\Subscriptions\SubscriptionConsumption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsumptionService
{
    /**
     * Métricas suportadas (regras 86–89).
     */
    public const METRICS = [
        'max_exams',
        'max_users',
        'max_branches',
        'max_laboratories',
    ];

    /**
     * Retorna o limite efetivo da métrica para a assinatura,
     * considerando o plano e os overrides (regra 84).
     *
     * -1 = ilimitado (convenção do seu schema de plan_features).
     */
    public function effectiveLimit(
        CompanySubscription $subscription,
        string $metric
    ): int {
        $this->assertMetric($metric);

        // Override tem prioridade sobre o plano (regra 84)
        $override = CompanyPlanOverride::query()
            ->where('company_subscription_id', $subscription->id)
            ->where('override_key', $metric)
            ->first();

        if ($override !== null) {
            $value = $override->override_value;

            // override_value é JSON; pode ser int direto ou array com 'value'
            if (is_array($value) && array_key_exists('value', $value)) {
                return (int) $value['value'];
            }

            return (int) $value;
        }

        // Limite do plano
        $features = $subscription->plan->features;

        if ($features === null) {
            return 0;
        }

        return (int) ($features->{$metric} ?? 0);
    }

    /**
     * Retorna o consumo atual da métrica no ciclo vigente (regra 94).
     */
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

    /**
     * Retorna quanto ainda resta da franquia no ciclo vigente.
     * -1 = ilimitado.
     */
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

    /**
     * Verifica se a assinatura pode consumir +1 da métrica (regra 81, 85).
     * Lança ValidationException se não puder.
     */
    public function assertCanConsume(
        CompanySubscription $subscription,
        string $metric,
        int $amount = 1
    ): void {
        $limit = $this->effectiveLimit($subscription, $metric);

        if ($limit === -1) {
            return; // ilimitado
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

    /**
     * Consome +amount da métrica (regra 81, 85).
     * Valida antes; se não puder, lança ValidationException.
     */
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

    /**
     * Libera -amount da métrica (regra 90 — inativação deixa de consumir).
     * Não deixa o contador negativo.
     */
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

    /**
     * Reseta o consumo de todas as métricas no início de um novo ciclo
     * (regra 93 — sem acúmulo). Chamado pelo RenewalService quando
     * o ciclo mensal vira.
     */
    public function resetForNewCycle(CompanySubscription $subscription): void
    {
        // Não apaga histórico (regra 91); apenas garante que o novo ciclo
        // comece do zero (o registro do novo ciclo é criado sob demanda
        // no primeiro consume()). Nada a fazer aqui além de registrar
        // o evento de auditoria, se desejado.
        //
        // Mantido como método explícito para o RenewalService chamar
        // e para deixar claro o ponto de virada de ciclo.
    }

    /**
     * Lista o histórico de consumo de uma métrica (regra 91).
     */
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

    /**
     * Retorna o ciclo vigente da assinatura (regra 94).
     * Mensal, ancorado no dia de início da vigência (current_period_start).
     *
     * Ex.: vigência começou em 16/12 → ciclos: 16/12–15/01, 16/01–15/02, ...
     */
    public function currentCycle(CompanySubscription $subscription): array
    {
        $anchor = $subscription->current_period_start
            ?? $subscription->started_at
            ?? Carbon::now();

        $now = Carbon::now();

        // Se o now é anterior ao anchor (não deveria acontecer), usa o anchor
        if ($now->lt($anchor)) {
            $cycleStart = $anchor->copy();
        } else {
            // Quantos meses se passaram desde o anchor
            $monthsDiff = $anchor->diffInMonths($now);

            $cycleStart = $anchor->copy()->addMonthsNoOverflow($monthsDiff);

            // Se o cycleStart calculado for depois do now (por causa de
            // arredondamento de mês), volta um mês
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