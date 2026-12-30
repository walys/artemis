<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Layout from "$components/landing-master/Layout.svelte";
    import StatusBadge from "$components/subscription/StatusBadge.svelte";
    import Form from "$master/subscriptions/Form.svelte";

    let { subscription = null, payments = [], history = [] } = $props();

    let breadcrumb = _("Detalhes da assinatura");
    let icon = 'bi bi-credit-card-2-front';

    let showModal = $state(false);
    let actionIcon = $state('bi bi-lightning-charge');

    function formatMoney(amount, currency = 'BRL') {
        if (amount === null || amount === undefined) return '-';
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency,
        }).format(amount / 100);
    }

    function formatDate(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleDateString('pt-BR');
    }

    let isBlocked = $derived(subscription?.company?.is_blocked ?? false);

    let hasCourtesy = $derived(
        subscription && (subscription.courtesy_granted_by !== null || subscription.courtesy_ends_at !== null)
    );
    let isCourtesyIndefinite = $derived(
        subscription && subscription.courtesy_granted_by !== null && subscription.courtesy_ends_at === null
    );

    let paymentStatusLabels = {
        pending: _('Pendente'),
        confirmed: _('Confirmado'),
        failed: _('Falhou'),
        duplicate: _('Duplicado'),
        refunded: _('Estornado'),
        chargeback: _('Chargeback'),
    };

    let paymentStatusClasses = {
        pending: 'status-pending',
        confirmed: 'status-confirmed',
        failed: 'status-failed',
        duplicate: 'status-duplicate',
        refunded: 'status-refunded',
        chargeback: 'status-chargeback',
    };
</script>

<Layout {breadcrumb}>
    <section class="dashboard-section">

        <!-- Cabeçalho -->
        <div class="row g-3">
            <div class="col-12">
                <div class="card p-4 subscription-header">
                    <div class="d-flex align-items-center gap-4 flex-wrap">
                        <div class="header-icon">
                            <i class={icon}></i>
                        </div>

                        <div class="header-content flex-grow-1">
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <h4 class="mb-0">
                                    {_("Assinatura")} #{subscription?.id}
                                </h4>

                                {#if subscription}
                                    <StatusBadge status={subscription.status} size="sm" />
                                {/if}

                                {#if hasCourtesy}
                                    <span class="badge bg-info text-dark">
                                        <i class="bi bi-gift me-1"></i>
                                        {isCourtesyIndefinite ? _('Cortesia indeterminada') : _('Cortesia')}
                                    </span>
                                {/if}

                                {#if isBlocked}
                                    <span class="badge bg-danger">
                                        <i class="bi bi-shield-x me-1"></i>
                                        {_("Empresa bloqueada")}
                                    </span>
                                {/if}
                            </div>

                            <p class="text-muted mb-0 mt-2">
                                {subscription?.company?.name ?? '-'}
                                <i class="bi bi-dot"></i>
                                {subscription?.plan?.name ?? '-'}
                            </p>
                        </div>

                        <div class="d-flex gap-2 flex-wrap ms-auto">
                            <button
                                type="button"
                                class="btn btn-primary"
                                onclick={() => (showModal = true)}
                            >
                                <i class="bi bi-lightning-charge me-1"></i>
                                {_("Ações")}
                            </button>

                            <Link
                                href={route('master.subscriptions.audit', subscription?.id)}
                                class="btn btn-light"
                            >
                                <i class="bi bi-shield-check me-1"></i>
                                {_("Auditoria")}
                            </Link>

                            <Link
                                href={route('master.subscriptions.index')}
                                class="btn btn-light"
                            >
                                <i class="bi bi-arrow-left me-1"></i>
                                {_("Voltar")}
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {#if !subscription}
            <div class="row g-3 mt-3">
                <div class="col-12">
                    <div class="card p-5 text-center text-muted">
                        <i class="bi bi-credit-card-2-front fs-1 d-block mb-2"></i>
                        {_("Assinatura não encontrada.")}
                    </div>
                </div>
            </div>
        {:else}
            <div class="row g-3 mt-3">

                <!-- Assinatura -->
                <div class="col-12 col-lg-7">
                    <div class="card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <h5 class="mb-0 d-flex align-items-center gap-2">
                                <span class="section-icon">
                                    <i class="bi bi-card-list"></i>
                                </span>
                                {_("Dados da assinatura")}
                            </h5>
                        </div>

                        <div class="row g-4">
                            <div class="col-12">
                                <div class="info-item">
                                    <span class="info-label">{_("Empresa")}</span>
                                    <strong class="info-value">
                                        {subscription.company?.name ?? '-'}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-6 col-md-4">
                                <div class="info-item">
                                    <span class="info-label">{_("Plano")}</span>
                                    <strong class="info-value">
                                        {subscription.plan?.name ?? '-'}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-6 col-md-4">
                                <div class="info-item">
                                    <span class="info-label">{_("Valor")}</span>
                                    <strong class="info-value">
                                        {formatMoney(subscription.amount, subscription.currency)}
                                    </strong>
                                    <span class="info-sub">
                                        {subscription.billing_interval === 'yearly' ? _('por ano') : _('por mês')}
                                    </span>
                                </div>
                            </div>

                            <div class="col-6 col-md-4">
                                <div class="info-item">
                                    <span class="info-label">{_("Início")}</span>
                                    <strong class="info-value">
                                        {formatDate(subscription.started_at)}
                                    </strong>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <div class="info-item">
                                    <span class="info-label">{_("Período vigente")}</span>
                                    <strong class="info-value">
                                        {formatDate(subscription.current_period_start)}
                                        <span class="text-muted mx-1">→</span>
                                        {formatDate(subscription.current_period_end)}
                                    </strong>
                                </div>
                            </div>

                            {#if subscription.trial_ends_at}
                                <div class="col-6 col-md-3">
                                    <div class="info-item">
                                        <span class="info-label">{_("Teste até")}</span>
                                        <strong class="info-value">
                                            {formatDate(subscription.trial_ends_at)}
                                        </strong>
                                    </div>
                                </div>
                            {/if}

                            {#if subscription.grace_period_ends_at}
                                <div class="col-6 col-md-3">
                                    <div class="info-item">
                                        <span class="info-label">{_("Tolerância até")}</span>
                                        <strong class="info-value text-warning">
                                            {formatDate(subscription.grace_period_ends_at)}
                                        </strong>
                                    </div>
                                </div>
                            {/if}

                            {#if hasCourtesy}
                                <div class="col-12">
                                    <div class="alert alert-info mb-0 d-flex align-items-start gap-2">
                                        <i class="bi bi-gift fs-5"></i>
                                        <div>
                                            <strong>
                                                {isCourtesyIndefinite
                                                    ? _('Cortesia indeterminada')
                                                    : _('Cortesia até') + ' ' + formatDate(subscription.courtesy_ends_at)}
                                            </strong>
                                            {#if subscription.courtesy_reason}
                                                <div class="small text-muted mt-1">
                                                    {_('Justificativa')}: {subscription.courtesy_reason}
                                                </div>
                                            {/if}
                                        </div>
                                    </div>
                                </div>
                            {/if}
                        </div>
                    </div>
                </div>

                <!-- Pagamentos -->
                <div class="col-12 col-lg-5">
                    <div class="card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <h5 class="mb-0 d-flex align-items-center gap-2">
                                <span class="section-icon">
                                    <i class="bi bi-receipt"></i>
                                </span>
                                {_("Pagamentos")}
                            </h5>
                        </div>

                        {#if payments.length === 0}
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-receipt fs-3 d-block mb-2"></i>
                                {_("Nenhum pagamento registrado.")}
                            </div>
                        {:else}
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0 payments-table">
                                    <thead>
                                        <tr>
                                            <th>{_("Data")}</th>
                                            <th class="text-end">{_("Valor")}</th>
                                            <th class="ps-4">{_("Status")}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {#each payments as p (p.id)}
                                            <tr>
                                                <td>{formatDate(p.due_at)}</td>
                                                <td class="text-end">
                                                    <strong>{formatMoney(p.amount, p.currency)}</strong>
                                                </td>
                                                <td class="ps-4">
                                                    <span class="badge payment-status {paymentStatusClasses[p.status] ?? 'status-neutral'}">
                                                        {paymentStatusLabels[p.status] ?? p.status}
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

            <!-- Histórico de assinaturas -->
            {#if history.length > 0}
                <div class="row g-3 mt-3">
                    <div class="col-12">
                        <div class="card p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h5 class="mb-0 d-flex align-items-center gap-2">
                                    <span class="section-icon">
                                        <i class="bi bi-clock-history"></i>
                                    </span>
                                    {_("Histórico de assinaturas")}
                                </h5>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0 payments-table">
                                    <thead>
                                        <tr>
                                            <th>{_("#")}</th>
                                            <th>{_("Plano")}</th>
                                            <th class="text-end">{_("Valor")}</th>
                                            <th class="ps-4">{_("Status")}</th>
                                            <th>{_("Período")}</th>
                                            <th>{_("Encerrada em")}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {#each history as h (h.id)}
                                            <tr>
                                                <td class="text-muted">#{h.id}</td>
                                                <td>
                                                    <strong>{h.plan_name}</strong>
                                                    {#if h.replaces_subscription_id}
                                                        <div class="small text-muted">
                                                            {_("substituiu")} #{h.replaces_subscription_id}
                                                        </div>
                                                    {/if}
                                                </td>
                                                <td class="text-end">
                                                    <strong>{formatMoney(h.amount, h.currency)}</strong>
                                                    <div class="small text-muted">
                                                        {h.billing_interval === 'yearly' ? _('por ano') : _('por mês')}
                                                    </div>
                                                </td>
                                                <td class="ps-4">
                                                    <StatusBadge status={h.status} size="sm" />
                                                </td>
                                                <td class="small">
                                                    {#if h.current_period_start && h.current_period_end}
                                                        {formatDate(h.current_period_start)}
                                                        <span class="text-muted mx-1">→</span>
                                                        {formatDate(h.current_period_end)}
                                                    {:else if h.started_at}
                                                        {formatDate(h.started_at)}
                                                    {:else}
                                                        -
                                                    {/if}
                                                </td>
                                                <td class="small">
                                                    {h.ended_at ? formatDate(h.ended_at) : '-'}
                                                </td>
                                            </tr>
                                        {/each}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            {/if}
        {/if}

    </section>
</Layout>

<Form
    bind:showModal={showModal}
    bind:icon={actionIcon}
    id={subscription?.id ?? null}
    onClosed={() => {}}
/>

<style>
    .subscription-header {
        display: flex;
    }

    .header-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 56px;
        height: 56px;
        border-radius: 14px;
        background: #e8f0f8;
        color: #2e6b8a;
        font-size: 1.6rem;
        flex-shrink: 0;
    }

    .header-content h4 {
        color: #1f3442;
        font-weight: 700;
    }

    .section-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #e8f0f8;
        color: #2e6b8a;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
    }

    .info-label {
        font-size: 0.72rem;
        color: #63798a;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 600;
    }

    .info-value {
        font-size: 1rem;
        color: #1f3442;
        line-height: 1.35;
    }

    .info-sub {
        font-size: 0.75rem;
        color: #63798a;
    }

    .payments-table th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #63798a;
        font-weight: 600;
        white-space: nowrap;
    }

    .payments-table td {
        vertical-align: middle;
    }

    .payment-status {
        display: inline-block;
        font-size: 0.7rem;
        padding: 0.3rem 0.65rem;
        border-radius: 999px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }

    .payment-status.status-confirmed { background: #e2f3e9; color: #216b45; }
    .payment-status.status-pending { background: #fff0d7; color: #865b12; }
    .payment-status.status-failed { background: #fde2e2; color: #9b1c1c; }
    .payment-status.status-duplicate { background: #e8f0f8; color: #1f3442; }
    .payment-status.status-refunded { background: #e8f0f8; color: #1f3442; }
    .payment-status.status-chargeback { background: #fde2e2; color: #9b1c1c; }
    .payment-status.status-neutral { background: #e8f0f8; color: #1f3442; }

    .text-warning {
        color: #865b12 !important;
    }
</style>