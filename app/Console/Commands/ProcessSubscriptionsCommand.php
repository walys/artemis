<?php

namespace App\Console\Commands;

use App\Services\Subscriptions\RenewalService;
use Illuminate\Console\Command;

class ProcessSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:process';

    protected $description = 'Processa renovações, tolerâncias, expirações e retries de assinaturas.';

    public function handle(RenewalService $renewal): int
    {
        $this->info('Iniciando processamento de assinaturas...');

        $summary = $renewal->process();

        $this->table(
            ['Ação', 'Quantidade'],
            [
                ['Testes expirados', $summary['trials_expired']],
                ['Cortesias expiradas', $summary['courtesies_expired']],
                ['Renovações tentadas', $summary['renewals_attempted']],
                ['Retries tentados', $summary['retries_attempted']],
                ['Tolerâncias expiradas', $summary['grace_expired']],
            ]
        );

        $this->info('Processamento concluído.');

        return self::SUCCESS;
    }
}