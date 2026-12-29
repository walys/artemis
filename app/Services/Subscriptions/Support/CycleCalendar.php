<?php

namespace App\Services\Subscriptions\Support;

use Illuminate\Support\Carbon;

/**
 * Cálculo de fim de ciclo de assinatura (regras 23–24, 57–59).
 *
 * - Mensal: preserva o dia de referência (regra 58) e trata meses curtos (regra 57).
 * - Anual: preserva o dia de referência e trata anos bissextos (regra 59).
 * - Sempre usa NoOverflow para evitar que 31/01 + 1 mês vire 03/03.
 */
class CycleCalendar
{
    public static function nextCycleEnd(
        Carbon $start,
        string $billingInterval,
        int $referenceDay
    ): Carbon {
        $end = $billingInterval === 'yearly'
            ? $start->copy()->addYearNoOverflow()
            : $start->copy()->addMonthNoOverflow();

        if ($referenceDay > $end->daysInMonth) {
            $end->day($end->daysInMonth);
        } else {
            $end->day($referenceDay);
        }

        return $end;
    }
}