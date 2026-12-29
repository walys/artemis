<?php

namespace App\Services\Payments\Contracts;

use App\Models\Subscriptions\SubscriptionPayment;
use App\Services\Payments\Contracts\PaymentGatewayResult;

interface PaymentGateway
{
    /**
     * Nome do gateway (ex.: 'null', 'stripe', 'mercadopago').
     */
    public function name(): string;

    /**
     * Tenta processar a cobrança.
     * Retorna um PaymentGatewayResult.
     */
    public function charge(SubscriptionPayment $payment): PaymentGatewayResult;

    /**
     * Estorna (total ou parcial) um pagamento já confirmado.
     */
    public function refund(SubscriptionPayment $payment, int $amount): PaymentGatewayResult;

    /**
     * Consulta o status atual de um pagamento no gateway.
     */
    public function status(SubscriptionPayment $payment): PaymentGatewayResult;
}