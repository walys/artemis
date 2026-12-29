<?php

namespace App\Enums\Subscriptions;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Duplicate = 'duplicate';
    case Refunded = 'refunded';
    case Chargeback = 'chargeback';

    public function isFinal(): bool
    {
        return in_array($this, [
            self::Confirmed,
            self::Failed,
            self::Refunded,
            self::Chargeback,
        ], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pendente'),
            self::Confirmed => __('Confirmado'),
            self::Failed => __('Falhou'),
            self::Duplicate => __('Duplicado'),
            self::Refunded => __('Estornado'),
            self::Chargeback => __('Chargeback'),
        };
    }
}