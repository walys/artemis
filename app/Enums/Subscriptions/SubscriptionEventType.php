<?php

namespace App\Enums\Subscriptions;

enum SubscriptionEventType: string
{
    case SubscriptionCreated = 'subscription.created';
    case SubscriptionActivated = 'subscription.activated';
    case SubscriptionUpgraded = 'subscription.upgraded';
    case SubscriptionDowngraded = 'subscription.downgraded';
    case SubscriptionCanceled = 'subscription.canceled';
    case SubscriptionSuspended = 'subscription.suspended';
    case SubscriptionExpired = 'subscription.expired';
    case SubscriptionReactivated = 'subscription.reactivated';
    case SubscriptionSwapped = 'subscription.swapped';

    case CourtesyGranted = 'courtesy.granted';
    case CourtesyExtended = 'courtesy.extended';
    case CourtesyRevoked = 'courtesy.revoked';

    case PaymentCreated = 'payment.created';
    case PaymentConfirmed = 'payment.confirmed';
    case PaymentFailed = 'payment.failed';
    case PaymentRefunded = 'payment.refunded';
    case PaymentDuplicate = 'payment.duplicate';
    case PaymentChargeback = 'payment.chargeback';

    case BlockApplied = 'block.applied';
    case BlockLifted = 'block.lifted';

    case DowngradeScheduled = 'downgrade.scheduled';
    case DowngradeCanceled = 'downgrade.canceled';

    case CreditApplied = 'credit.applied';
    case CreditGenerated = 'credit.generated';
    case SubscriptionPastDue = 'subscription.past_due';
    case SubscriptionCustomized = 'subscription.customized';

    case PaymentUpdated = 'payment.updated';

    public function label(): string
    {
        return match ($this) {
            self::SubscriptionCreated => __('Assinatura criada'),
            self::SubscriptionActivated => __('Assinatura ativada'),
            self::SubscriptionUpgraded => __('Upgrade de plano'),
            self::SubscriptionDowngraded => __('Downgrade de plano'),
            self::SubscriptionCanceled => __('Assinatura cancelada'),
            self::SubscriptionSuspended => __('Assinatura suspensa'),
            self::SubscriptionExpired => __('Assinatura expirada'),
            self::SubscriptionReactivated => __('Assinatura reativada'),
            self::SubscriptionSwapped => __('Troca de assinatura'),
            self::CourtesyGranted => __('Cortesia concedida'),
            self::CourtesyExtended => __('Cortesia prorrogada'),
            self::CourtesyRevoked => __('Cortesia revogada'),
            self::PaymentCreated => __('Cobrança criada'),
            self::PaymentConfirmed => __('Pagamento confirmado'),
            self::PaymentFailed => __('Falha no pagamento'),
            self::PaymentRefunded => __('Pagamento estornado'),
            self::PaymentDuplicate => __('Pagamento duplicado'),
            self::PaymentChargeback => __('Chargeback'),
            self::BlockApplied => __('Bloqueio aplicado'),
            self::BlockLifted => __('Bloqueio removido'),
            self::DowngradeScheduled => __('Downgrade agendado'),
            self::DowngradeCanceled => __('Downgrade cancelado'),
            self::CreditApplied => __('Crédito aplicado'),
            self::CreditGenerated => __('Crédito gerado'),
            self::SubscriptionPastDue => __('Assinatura em atraso'),
            self::SubscriptionCustomized => __('Assinatura personalizada'),
        };
    }
}