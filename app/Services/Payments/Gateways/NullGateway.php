<?php

namespace App\Services\Payments\Gateways;

use App\Models\Subscriptions\SubscriptionPayment;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Contracts\PaymentGatewayResult;

/**
 * Gateway nulo: não processa cobrança de verdade.
 * Deixa o pagamento como pending para confirmação manual do Master (regra 5).
 * Quando um gateway real for plugado, basta implementar PaymentGateway
 * e trocar o binding no AppServiceProvider.
 */
class NullGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'null';
    }

    public function charge(SubscriptionPayment $payment): PaymentGatewayResult
    {
        return PaymentGatewayResult::pending(
            message: 'Gateway não configurado. Aguardando confirmação manual do Master.',
            raw: ['gateway' => 'null'],
        );
    }

    public function refund(SubscriptionPayment $payment, int $amount): PaymentGatewayResult
    {
        return PaymentGatewayResult::pending(
            message: 'Estorno registrado. Aguardando processamento manual do Master.',
            raw: ['gateway' => 'null', 'amount' => $amount],
        );
    }

    public function status(SubscriptionPayment $payment): PaymentGatewayResult
    {
        return PaymentGatewayResult::pending(
            message: 'Gateway não configurado.',
            raw: ['gateway' => 'null'],
        );
    }
}