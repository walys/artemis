<?php

namespace App\Services\Payments\Contracts;

use App\Enums\Subscriptions\PaymentStatus;

class PaymentGatewayResult
{
    public function __construct(
        public readonly PaymentStatus $status,
        public readonly ?string $gatewayPaymentId = null,
        public readonly ?string $message = null,
        public readonly array $raw = [],
    ) {}

    public static function confirmed(?string $gatewayPaymentId = null, array $raw = []): self
    {
        return new self(
            status: PaymentStatus::Confirmed,
            gatewayPaymentId: $gatewayPaymentId,
            raw: $raw,
        );
    }

    public static function failed(?string $message = null, array $raw = []): self
    {
        return new self(
            status: PaymentStatus::Failed,
            message: $message,
            raw: $raw,
        );
    }

    public static function pending(?string $message = null, array $raw = []): self
    {
        return new self(
            status: PaymentStatus::Pending,
            message: $message,
            raw: $raw,
        );
    }
}