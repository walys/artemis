<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link, router, page } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Layout from "$components/landing-admin/Layout.svelte";
    import StatusBadge from "$components/subscription/StatusBadge.svelte";
    import UsageCard from "$components/subscription/UsageCard.svelte";
    import ConfirmModal from "$components/subscription/ConfirmModal.svelte";
    import Alert from "$components/subscription/Alert.svelte";
    import { adminSubscriptionService } from "$lib/services/admin/subscription.service.js";

    let { subscription = null, payments = [], usage = {}, plans = [] } = $props();

    let breadcrumb = _("Minha assinatura");
    let icon = 'bi-credit-card-2-front';

    // ===== Estado dos modais =====
    let confirmCancelOpen = $state(false);
    let confirmReactivateOpen = $state(false);
    let confirmCancelDowngradeOpen = $state(false);
    let actionLoading = $state(false);
    let actionError = $state('');
    let actionSuccess = $state('');

    // ===== Helpers de formatação =====
    function formatMoney(amount, currency = 'BRL') {
        if (amount === null || amount === undefined) return '-';
        const value = amount / 100;
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency,
        }).format(value);
    }

    function formatDate(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleDateString('pt-BR');
    }

    function formatDateTime(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleString('pt-BR');
    }

    function daysUntil(iso) {
        if (!iso) return null;
        const d = new Date(iso);
        if (isNaN(d.getTime())) return null;
        const diff = Math.ceil((d.getTime() - Date.now()) / (1000 * 60 * 60 * 24));
        return diff;
    }

    // ===== Derivados =====
    let isBlocked = $derived(page?.props?.auth?.company?.is_blocked ?? false);
    let isAccessible = $derived(
        subscription &&
        ['active', 'trialing', 'past_due'].includes(subscription.status)
    );
    let isPending = $derived(subscription?.status === 'pending');
    let isExpired = $derived(subscription?.status === 'expired');
    let isSuspended = $derived(subscription?.status === 'suspended');

    let canUpgrade = $derived(
        subscription &&
        ['active', 'trialing', 'past_due', 'pending'].includes(subscription.status)
    );
    let canDowngrade = $derived(
        subscription &&
        ['active', 'trialing', 'past_due', 'pending'].includes(subscription.status)
    );
    let canCancel = $derived(
        subscription &&
        ['active', 'trialing', 'past_due', 'pending'].includes(subscription.status) &&
        !subscription.cancel_at_period_end
    );
    let canReactivate = $derived(
        subscription && subscription.cancel_at_period_end
    );
    let hasScheduledDowngrade = $derived(
        subscription && subscription.downgrade_plan
    );

    let statusAlert = $derived.by(() => {
        if (!subscription) return null;

        switch (subscription.status) {
            case 'past_due':
                return {
                    type: 'warning',
                    message: _('Sua assinatura está em atraso. Regularize o pagamento para evitar a expiração.'),
                };
            case 'expired':
                return {
                    type: 'danger',
                    message: _('Sua assinatura expirou. Regularize o pagamento para reativar o acesso aos recursos.'),
                };
            case 'suspended':
                return {
                    type: 'danger',
                    message: _('Sua assinatura foi suspensa. Entre em contato com o suporte.'),
                };
            case 'pending':
                return {
                    type: 'info',
                    message: _('Sua assinatura está pendente de confirmação de pagamento.'),
                };
            case 'trialing':
                return {
                    type: 'info',
                    message: _('Você está no período de teste. Aproveite os recursos contratados.'),
                };
            default:
                return null;
        }
    });

    let trialDaysLeft = $derived(
        subscription?.trial_ends_at ? daysUntil(subscription.trial_ends_at) : null
    );

    let courtesyDaysLeft = $derived(
        subscription?.courtesy_ends_at ? daysUntil(subscription.courtesy_ends_at) : null
    );

    let hasPendingPayment = $derived(
        payments.some(p => p.status === 'pending')
    );

    // ===== Ações =====
    async function handleCancel() {
        actionLoading = true;
        actionError = '';
        actionSuccess = '';

        try {
            await adminSubscriptionService.cancel();
            actionSuccess = _('Cancelamento agendado para o fim do período pago.');
            confirmCancelOpen = false;
            router.reload({ only: ['subscription'] });
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao cancelar assinatura.');
        } finally {
            actionLoading = false;
        }
    }

    async function handleReactivate() {
        actionLoading = true;
        actionError = '';
        actionSuccess = '';

        try {
            await adminSubscriptionService.reactivate();
            actionSuccess = _('Cancelamento revertido com sucesso.');
            confirmReactivateOpen = false;
            router.reload({ only: ['subscription'] });
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao reativar assinatura.');
        } finally {
            actionLoading = false;
        }
    }

    async function handleCancelDowngrade() {
        actionLoading = true;
        actionError = '';
        actionSuccess = '';

        try {
            await adminSubscriptionService.cancelScheduledDowngrade();
            actionSuccess = _('Downgrade agendado cancelado com sucesso.');
            confirmCancelDowngradeOpen = false;
            router.reload({ only: ['subscription'] });
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao cancelar downgrade.');
        } finally {
            actionLoading = false;
        }
    }

    function clearMessages() {
        actionError = '';
        actionSuccess = '';
    }
</script>

<svelte:head>
    <title>{breadcrumb} | Artemis</title>
</svelte:head>

<Layout {breadcrumb}>
    <section class="dashboard-section">

        <!-- Cabeçalho do módulo -->
        <div class="row g-3">
            <div class="col-12">
                <article class="shortcut-card">
                    <div class="shortcut-icon">
                        <i class={icon}></i>
                    </div>

                    <div class="shortcut-content">
                        <h3>{_("Minha assinatura")}</h3>
                        <p>
                            {_("Consulte o plano atual, o consumo de recursos e o histórico de pagamentos.")}
                        </p>
                    </div>
                </article>
            </div>
        </div>

        <!-- Mensagens de ação -->
        {#if actionError}
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <Alert type="danger" message={actionError} />
                </div>
            </div>
        {/if}

        {#if actionSuccess}
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <Alert type="success" message={actionSuccess} />
                </div>
            </div>
        {/if}

        {#if statusAlert}
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <Alert type={statusAlert.type} message={statusAlert.message} />
                </div>
            </div>
        {/if}

        {#if !subscription}
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <div class="card p-4 text-center">
                        <i class="bi bi-credit-card-2-front fs-1 text-muted mb-2"></i>
                        <h5>{_("Nenhuma assinatura encontrada")}</h5>
                        <p class="text-muted mb-0">
                            {_("Entre em contato com o suporte para regularizar sua assinatura.")}
                        </p>
                    </div>
                </div>
            </div>
        {:else}

            <!-- Plano atual -->
            <div class="row g-3 mt-2">
                <div class="col-12 col-lg-7">
                    <div class="card p-3 h-100">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                            <h5 class="mb-0 d-flex align-items-center gap-2">
                                <div class="shortcut-icon">
                                    <i class="bi bi-award"></i>
                                </div>
                                {_("Plano atual")}
                            </h5>

                            <StatusBadge status={subscription.status} size="lg" />
                        </div>

                        <div class="plan-info">
                            <h3 class="mb-1">{subscription.plan?.name ?? '-'}</h3>
                            <p class="text-muted mb-3">
                                {subscription.plan?.code ? `#${subscription.plan.code}` : ''}
                            </p>

                            <div class="row g-3">
                                <div class="col-6 col-md-4">
                                    <div class="info-item">
                                        <span class="info-label">{_("Valor")}</span>
                                        <strong class="info-value">
                                            {formatMoney(subscription.amount, subscription.currency)}
                                        </strong>
                                        <span class="info-sub">
                                            {subscription.billing_interval === 'yearly'
                                                ? _("por ano")
                                                : _("por mês")}
                                        </span>
                                    </div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <div class="info-item">
                                        <span class="info-label">{_("Período vigente")}</span>
                                        <strong class="info-value">
                                            {formatDate(subscription.current_period_start)}
                                        </strong>
                                        <span class="info-sub">
                                            até {formatDate(subscription.current_period_end)}
                                        </span>
                                    </div>
                                </div>

                                {#if subscription.trial_ends_at}
                                    <div class="col-6 col-md-4">
                                        <div class="info-item">
                                            <span class="info-label">{_("Teste")}</span>
                                            <strong class="info-value">
                                                {formatDate(subscription.trial_ends_at)}
                                            </strong>
                                            {#if trialDaysLeft !== null}
                                                <span class="info-sub">
                                                    {trialDaysLeft > 0
                                                        ? `${trialDaysLeft} ${_('dias restantes')}`
                                                        : _('Encerrado')}
                                                </span>
                                            {/if}
                                        </div>
                                    </div>
                                {/if}

                                {#if subscription.courtesy_ends_at}
                                    <div class="col-6 col-md-4">
                                        <div class="info-item">
                                            <span class="info-label">{_("Cortesia")}</span>
                                            <strong class="info-value">
                                                {formatDate(subscription.courtesy_ends_at)}
                                            </strong>
                                            {#if courtesyDaysLeft !== null}
                                                <span class="info-sub">
                                                    {courtesyDaysLeft > 0
                                                        ? `${courtesyDaysLeft} ${_('dias restantes')}`
                                                        : _('Encerrada')}
                                                </span>
                                            {/if}
                                        </div>
                                    </div>
                                {/if}

                                {#if subscription.credit_balance > 0}
                                    <div class="col-6 col-md-4">
                                        <div class="info-item">
                                            <span class="info-label">{_("Crédito a favor")}</span>
                                            <strong class="info-value text-success">
                                                {formatMoney(subscription.credit_balance, subscription.currency)}
                                            </strong>
                                            <span class="info-sub">
                                                {_("abatido nas próximas renovações")}
                                            </span>
                                        </div>
                                    </div>
                                {/if}

                                {#if subscription.grace_period_ends_at}
                                    <div class="col-6 col-md-4">
                                        <div class="info-item">
                                            <span class="info-label">{_("Tolerância até")}</span>
                                            <strong class="info-value text-warning">
                                                {formatDate(subscription.grace_period_ends_at)}
                                            </strong>
                                        </div>
                                    </div>
                                {/if}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="card p-3 h-100">
                        <h5 class="mb-3 d-flex align-items-center gap-2">
                            <div class="shortcut-icon">
                                <i class="bi bi-lightning-charge"></i>
                            </div>
                            {_("Ações")}
                        </h5>

                        <div class="d-grid gap-2">
                            {#if isPending}
                                <div class="alert alert-info mb-0">
                                    <i class="bi bi-hourglass-split me-1"></i>
                                    {_("Sua assinatura está pendente de confirmação de pagamento. Assim que o pagamento for confirmado, os recursos serão liberados.")}
                                </div>

                                {#if hasPendingPayment}
                                    <div class="alert alert-warning mb-0">
                                        <i class="bi bi-exclamation-triangle me-1"></i>
                                        {_("Existe um pagamento pendente. Entre em contato com o suporte para confirmar.")}
                                    </div>
                                {/if}
                            {/if}

                            {#if isExpired}
                                <div class="alert alert-danger mb-0">
                                    <i class="bi bi-exclamation-circle me-1"></i>
                                    {_("Sua assinatura expirou. Regularize o pagamento para reativar o acesso aos recursos.")}
                                </div>
                            {/if}

                            {#if isSuspended}
                                <div class="alert alert-danger mb-0">
                                    <i class="bi bi-pause-circle me-1"></i>
                                    {_("Sua assinatura foi suspensa. Entre em contato com o suporte.")}
                                </div>
                            {/if}

                            {#if canUpgrade}
                                <Link
                                    href={route('admin.subscription.upgrade')}
                                    class="btn btn-primary"
                                >
                                    <i class="bi bi-arrow-up-circle me-1"></i>
                                    {_("Fazer upgrade")}
                                </Link>
                            {/if}

                            {#if canDowngrade}
                                <Link
                                    href={route('admin.subscription.downgrade')}
                                    class="btn btn-outline-primary"
                                >
                                    <i class="bi bi-arrow-down-circle me-1"></i>
                                    {_("Agendar downgrade")}
                                </Link>
                            {/if}

                            {#if hasScheduledDowngrade}
                                <div class="alert alert-info mb-0">
                                    <i class="bi bi-info-circle me-1"></i>
                                    {_("Downgrade agendado para")}
                                    <strong>{subscription.downgrade_plan?.name}</strong>
                                    {#if subscription.downgrade_scheduled_at}
                                        {_("em")} {formatDate(subscription.downgrade_scheduled_at)}
                                    {/if}
                                </div>

                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    onclick={() => { clearMessages(); confirmCancelDowngradeOpen = true; }}
                                >
                                    <i class="bi bi-x-circle me-1"></i>
                                    {_("Cancelar downgrade agendado")}
                                </button>
                            {/if}

                            {#if canCancel}
                                <button
                                    type="button"
                                    class="btn btn-outline-danger"
                                    onclick={() => { clearMessages(); confirmCancelOpen = true; }}
                                >
                                    <i class="bi bi-x-octagon me-1"></i>
                                    {_("Cancelar assinatura")}
                                </button>
                            {/if}

                            {#if canReactivate}
                                <div class="alert alert-warning mb-0">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    {_("Cancelamento agendado para o fim do período.")}
                                </div>

                                <button
                                    type="button"
                                    class="btn btn-success"
                                    onclick={() => { clearMessages(); confirmReactivateOpen = true; }}
                                >
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                                    {_("Reverter cancelamento")}
                                </button>
                            {/if}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Uso / limites -->
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <div class="card p-3">
                        <h5 class="mb-3 d-flex align-items-center gap-2">
                            <div class="shortcut-icon">
                                <i class="bi bi-bar-chart"></i>
                            </div>
                            {_("Uso e limites do ciclo")}
                        </h5>

                        <div class="row g-3">
                            <div class="col-12 col-sm-6 col-lg-3">
                                <UsageCard
                                    metric="max_exams"
                                    limit={usage?.max_exams?.limit ?? 0}
                                    consumed={usage?.max_exams?.consumed ?? 0}
                                    remaining={usage?.max_exams?.remaining ?? 0}
                                    icon="bi-clipboard2-pulse"
                                />
                            </div>

                            <div class="col-12 col-sm-6 col-lg-3">
                                <UsageCard
                                    metric="max_users"
                                    limit={usage?.max_users?.limit ?? 0}
                                    consumed={usage?.max_users?.consumed ?? 0}
                                    remaining={usage?.max_users?.remaining ?? 0}
                                    icon="bi-people"
                                />
                            </div>

                            <div class="col-12 col-sm-6 col-lg-3">
                                <UsageCard
                                    metric="max_branches"
                                    limit={usage?.max_branches?.limit ?? 0}
                                    consumed={usage?.max_branches?.consumed ?? 0}
                                    remaining={usage?.max_branches?.remaining ?? 0}
                                    icon="bi-building"
                                />
                            </div>

                            <div class="col-12 col-sm-6 col-lg-3">
                                <UsageCard
                                    metric="max_laboratories"
                                    limit={usage?.max_laboratories?.limit ?? 0}
                                    consumed={usage?.max_laboratories?.consumed ?? 0}
                                    remaining={usage?.max_laboratories?.remaining ?? 0}
                                    icon="bi-eyedropper"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Histórico de pagamentos -->
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <div class="card p-3">
                        <h5 class="mb-3 d-flex align-items-center gap-2">
                            <div class="shortcut-icon">
                                <i class="bi bi-receipt"></i>
                            </div>
                            {_("Histórico de pagamentos")}
                        </h5>

                        {#if payments.length === 0}
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-receipt fs-3 d-block mb-2"></i>
                                {_("Nenhum pagamento registrado.")}
                            </div>
                        {:else}
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>{_("Data")}</th>
                                            <th>{_("Valor")}</th>
                                            <th>{_("Período")}</th>
                                            <th>{_("Status")}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {#each payments as payment (payment.id)}
                                            <tr>
                                                <td>
                                                    <div>{formatDate(payment.due_at)}</div>
                                                    {#if payment.paid_at}
                                                        <small class="text-muted">
                                                            {_("pago em")} {formatDate(payment.paid_at)}
                                                        </small>
                                                    {/if}
                                                </td>
                                                <td>
                                                    <strong>{formatMoney(payment.amount, payment.currency)}</strong>
                                                    {#if payment.amount_refunded > 0}
                                                        <div>
                                                            <small class="text-danger">
                                                                {_("estornado")} {formatMoney(payment.amount_refunded, payment.currency)}
                                                            </small>
                                                        </div>
                                                    {/if}
                                                </td>
                                                <td>
                                                    {#if payment.period_start && payment.period_end}
                                                        <small>
                                                            {formatDate(payment.period_start)}
                                                            <i class="bi bi-arrow-right mx-1"></i>
                                                            {formatDate(payment.period_end)}
                                                        </small>
                                                    {:else}
                                                        -
                                                    {/if}
                                                </td>
                                                <td>
                                                    <span class="badge payment-status status-{payment.status}">
                                                        {payment.status}
                                                    </span>
                                                </td>
                                            </tr>
                                        {/each}
                                    </tbody>
                                </table>
                            </div>
                        {/if}
                    </div>
                </div>
            </div>

        {/if}

    </section>
</Layout>

<!-- Modais de confirmação -->
<ConfirmModal
    bind:open={confirmCancelOpen}
    title={_("Cancelar assinatura")}
    message={_("O acesso será mantido até o fim do período pago. Após esse prazo, a assinatura será encerrada. Deseja continuar?")}
    confirmLabel={_("Sim, cancelar")}
    confirmClass="btn-danger"
    loading={actionLoading}
    onConfirm={handleCancel}
/>

<ConfirmModal
    bind:open={confirmReactivateOpen}
    title={_("Reverter cancelamento")}
    message={_("A assinatura voltará a ser renovada automaticamente ao fim do período. Deseja continuar?")}
    confirmLabel={_("Sim, reverter")}
    confirmClass="btn-success"
    loading={actionLoading}
    onConfirm={handleReactivate}
/>

<ConfirmModal
    bind:open={confirmCancelDowngradeOpen}
    title={_("Cancelar downgrade agendado")}
    message={_("O plano atual continuará sendo renovado. Deseja continuar?")}
    confirmLabel={_("Sim, cancelar downgrade")}
    confirmClass="btn-secondary"
    loading={actionLoading}
    onConfirm={handleCancelDowngrade}
/>

<style>
    .shortcut-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.5rem;
        border: 1px solid #d5e3ed;
        border-radius: 16px;
        background: #fff;
    }

    .shortcut-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: #e8f0f8;
        color: #2e6b8a;
        font-size: 1.4rem;
        flex-shrink: 0;
    }

    .shortcut-content h3 {
        margin: 0 0 0.25rem;
        color: #1f3442;
        font-size: 1.15rem;
        font-weight: 700;
    }

    .shortcut-content p {
        margin: 0;
        color: #63798a;
        font-size: 0.9rem;
    }

    .plan-info h3 {
        color: #1f3442;
        font-weight: 700;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }

    .info-label {
        font-size: 0.75rem;
        color: #63798a;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 600;
    }

    .info-value {
        font-size: 1rem;
        color: #1f3442;
    }

    .info-sub {
        font-size: 0.75rem;
        color: #63798a;
    }

    .payment-status {
        font-size: 0.7rem;
        padding: 0.3rem 0.6rem;
        border-radius: 999px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .payment-status.status-confirmed { background: #e2f3e9; color: #216b45; }
    .payment-status.status-pending { background: #fff0d7; color: #865b12; }
    .payment-status.status-failed { background: #fde2e2; color: #9b1c1c; }
    .payment-status.status-duplicate { background: #e8f0f8; color: #1f3442; }
    .payment-status.status-refunded { background: #e8f0f8; color: #1f3442; }
    .payment-status.status-chargeback { background: #fde2e2; color: #9b1c1c; }
</style>