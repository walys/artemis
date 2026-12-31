<?php

namespace App\Services\Subscriptions;

use App\Enums\Subscriptions\SubscriptionEventType;
use App\Models\Subscriptions\CompanySubscription;
use App\Models\Subscriptions\SubscriptionNotification;
use App\Models\Users\User;
use App\Models\Users\UserMaster;

class NotificationService
{
    /**
     * Cria uma notificação interna (regra 97).
     */
    public function notify(
        CompanySubscription $subscription,
        string $eventType,
        string $title,
        ?string $message = null,
        ?User $user = null,
        ?UserMaster $userMaster = null,
        bool $isCritical = false,
        array $metadata = [],
    ): SubscriptionNotification {
        return SubscriptionNotification::create([
            'company_id' => $subscription->company_id,
            'company_subscription_id' => $subscription->id,
            'user_id' => $user?->id,
            'user_master_id' => $userMaster?->id,
            'event_type' => $eventType,
            'title' => $title,
            'message' => $message,
            'is_critical' => $isCritical,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Notifica o proprietário da empresa (regra 73).
     * Busca o owner via company_user.is_owner.
     */
    public function notifyOwner(
        CompanySubscription $subscription,
        string $eventType,
        string $title,
        ?string $message = null,
        bool $isCritical = false,
        array $metadata = [],
    ): ?SubscriptionNotification {
        $owner = $subscription->company
            ->users()
            ->wherePivot('is_owner', true)
            ->first();

        if ($owner === null) {
            return null;
        }

        return $this->notify(
            subscription: $subscription,
            eventType: $eventType,
            title: $title,
            message: $message,
            user: $owner,
            isCritical: $isCritical,
            metadata: $metadata,
        );
    }

    /**
     * Notifica o Master (regra 49 — chargeback, regra 42 — falha definitiva, etc.).
     */
    public function notifyMaster(
        CompanySubscription $subscription,
        string $eventType,
        string $title,
        ?string $message = null,
        ?UserMaster $master = null,
        bool $isCritical = false,
        array $metadata = [],
    ): SubscriptionNotification {
        return $this->notify(
            subscription: $subscription,
            eventType: $eventType,
            title: $title,
            message: $message,
            userMaster: $master,
            isCritical: $isCritical,
            metadata: $metadata,
        );
    }

    /**
     * Marca como lida (regra 99).
     */
    public function markAsRead(SubscriptionNotification $notification): SubscriptionNotification
    {
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->fresh();
    }

    /**
     * Lista notificações não lidas de um usuário da empresa.
     */
    public function unreadForUser(User $user, int $limit = 20)
    {
        return SubscriptionNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Lista notificações não lidas de um Master.
     */
    public function unreadForMaster(UserMaster $master, int $limit = 20)
    {
        return SubscriptionNotification::query()
            ->where('user_master_id', $master->id)
            ->whereNull('read_at')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Histórico completo de notificações de uma assinatura (regra 100).
     */
    public function historyForSubscription(CompanySubscription $subscription, int $limit = 50)
    {
        return SubscriptionNotification::query()
            ->where('company_subscription_id', $subscription->id)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    // ------------------------------------------------------------------
    // Avisos de antecedência (P12) — chamados pelo RenewalService
    // ------------------------------------------------------------------

    /**
     * Avisos de vencimento (P12): 7 dias, 1 dia, hoje.
     */
    public function notifyUpcomingRenewal(CompanySubscription $subscription): void
    {
        if ($subscription->current_period_end === null) {
            return;
        }

        $daysUntil = (int) now()->startOfDay()
            ->diffInDays($subscription->current_period_end->copy()->startOfDay(), false);

        if (! in_array($daysUntil, [7, 1, 0], true)) {
            return;
        }

        $title = match ($daysUntil) {
            7 => __('Seu plano vence em 7 dias'),
            1 => __('Seu plano vence amanhã'),
            0 => __('Seu plano vence hoje'),
        };

        $this->notifyOwner(
            subscription: $subscription,
            eventType: 'subscription.renewal_upcoming',
            title: $title,
            message: __('Regularize o pagamento para manter o acesso aos recursos contratados.'),
            isCritical: $daysUntil === 0,
            metadata: ['days_until' => $daysUntil],
        );
    }

    /**
     * Avisos de tolerância (P12): 1 dia antes do fim, no fim.
     */
    public function notifyGracePeriod(CompanySubscription $subscription): void
    {
        if ($subscription->grace_period_ends_at === null) {
            return;
        }

        $daysUntil = (int) now()->startOfDay()
            ->diffInDays($subscription->grace_period_ends_at->copy()->startOfDay(), false);

        if (! in_array($daysUntil, [1, 0], true)) {
            return;
        }

        $title = match ($daysUntil) {
            1 => __('Último dia de tolerância'),
            0 => __('Tolerância encerrada hoje'),
        };

        $this->notifyOwner(
            subscription: $subscription,
            eventType: 'subscription.grace_period_ending',
            title: $title,
            message: __('Confirme o pagamento para evitar a expiração da assinatura.'),
            isCritical: true,
            metadata: ['days_until' => $daysUntil],
        );
    }

    /**
     * Aviso de expiração (P12).
     */
    public function notifyExpired(CompanySubscription $subscription): void
    {
        $this->notifyOwner(
            subscription: $subscription,
            eventType: 'subscription.expired',
            title: __('Assinatura expirada'),
            message: __('Sua assinatura expirou. Regularize o pagamento para reativar o acesso.'),
            isCritical: true,
        );
    }

    /**
     * Avisos de teste (P12): 7 dias, 1 dia.
     */
    public function notifyTrialEnding(CompanySubscription $subscription): void
    {
        if ($subscription->trial_ends_at === null) {
            return;
        }

        $daysUntil = (int) now()->startOfDay()
            ->diffInDays($subscription->trial_ends_at->copy()->startOfDay(), false);

        if (! in_array($daysUntil, [7, 1], true)) {
            return;
        }

        $title = match ($daysUntil) {
            7 => __('Seu período de teste termina em 7 dias'),
            1 => __('Seu período de teste termina amanhã'),
        };

        $this->notifyOwner(
            subscription: $subscription,
            eventType: 'subscription.trial_ending',
            title: $title,
            message: __('Confirme o pagamento para continuar usando os recursos contratados.'),
            isCritical: $daysUntil === 1,
            metadata: ['days_until' => $daysUntil],
        );
    }

    /**
     * Avisos de cortesia (P12): 7 dias, 1 dia (quando houver prazo).
     */
    public function notifyCourtesyEnding(CompanySubscription $subscription): void
    {
        if ($subscription->courtesy_ends_at === null) {
            return;
        }

        $daysUntil = (int) now()->startOfDay()
            ->diffInDays($subscription->courtesy_ends_at->copy()->startOfDay(), false);

        if (! in_array($daysUntil, [7, 1], true)) {
            return;
        }

        $title = match ($daysUntil) {
            7 => __('Sua cortesia termina em 7 dias'),
            1 => __('Sua cortesia termina amanhã'),
        };

        $this->notifyOwner(
            subscription: $subscription,
            eventType: 'subscription.courtesy_ending',
            title: $title,
            message: __('Entre em contato para regularizar a assinatura.'),
            isCritical: $daysUntil === 1,
            metadata: ['days_until' => $daysUntil],
        );
    }
}