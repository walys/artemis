<?php

namespace App\Enums\Subscriptions;

enum SubscriptionStatus: string
{
    case Pending = 'pending';
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Expired = 'expired';
    case Canceled = 'canceled';
    case Suspended = 'suspended';

    public function isAccessible(): bool
    {
        return in_array($this, [
            self::Trialing,
            self::Active,
            self::PastDue,
        ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Expired,
            self::Canceled,
        ], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pendente'),
            self::Trialing => __('Em teste'),
            self::Active => __('Ativa'),
            self::PastDue => __('Pagamento em atraso'),
            self::Expired => __('Expirada'),
            self::Canceled => __('Cancelada'),
            self::Suspended => __('Suspensa'),
        };
    }
}