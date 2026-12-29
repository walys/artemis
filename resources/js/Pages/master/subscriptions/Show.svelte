<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link, router } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Layout from "$components/landing-master/Layout.svelte";
    import StatusBadge from "$components/subscription/StatusBadge.svelte";
    import Alert from "$components/subscription/Alert.svelte";
    import ConfirmModal from "$components/subscription/ConfirmModal.svelte";
    import { masterSubscriptionService } from "$lib/services/master/subscription.service.js";

    let { subscription = null, payments = [] } = $props();

    let breadcrumb = _("Detalhes da assinatura");
    let icon = 'bi-credit-card-2-front';

    let actionLoading = $state(false);
    let actionError = $state('');
    let actionSuccess = $state('');

    // Modais
    let courtesyOpen = $state(false);
    let courtesyDays = $state(30);
    let courtesyIndefinite = $state(false);
    let courtesyJustification = $state('');

    let suspendOpen = $state(false);
    let suspendJustification = $state('');

    let unsuspendOpen = $state(false);
    let unsuspendJustification = $state('');

    let confirmPaymentId = $state(null);
    let confirmPaymentOpen = $state(false);
    let confirmPaymentJustification = $state('');

    let swapOpen = $state(false);
    let swapPlanId = $state(null);
    let swapPlanPriceId = $state(null);
    let swapJustification = $state('');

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

    function formatDateTime(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleString('pt-BR');
    }

    function clearMessages() {
        actionError = '';
        actionSuccess = '';
    }

    // ===== Ações =====
    async function handleGrantCourtesy() {
        actionLoading = true;
        actionError = '';
        actionSuccess = '';

        try {
            const payload = {
                justification: courtesyJustification,
            };
            if (!courtesyIndefinite) {
                payload.days = courtesyDays;
            }

            const response = await masterSubscriptionService.grantCourtesy(
                subscription.id,
                payload
            );

            actionSuccess = response.message ?? _('Cortesia concedida.');
            courtesyOpen = false;
            courtesyDays = 30;
            courtesyIndefinite = false;
            courtesyJustification = '';
            router.reload({ only: ['subscription'] });
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao conceder cortesia.');
        } finally {
            actionLoading = false;
        }
    }

    async function handleSuspend() {
        actionLoading = true;
        actionError = '';
        actionSuccess = '';

        try {
            const response = await masterSubscriptionService.suspend(
                subscription.id,
                { justification: suspendJustification }
            );

            actionSuccess = response.message ?? _('Assinatura suspensa.');
            suspendOpen = false;
            suspendJustification = '';
            router.reload({ only: ['subscription'] });
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao suspender.');
        } finally {
            actionLoading = false;
        }
    }

    async function handleUnsuspend() {
        actionLoading = true;
        actionError = '';
        actionSuccess = '';

        try {
            const response = await masterSubscriptionService.unsuspend(
                subscription.id,
                { justification: unsuspendJustification }
            );

            actionSuccess = response.message ?? _('Assinatura reativada.');
            unsuspendOpen = false;
            unsuspendJustification = '';
            router.reload({ only: ['subscription'] });
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao reativar.');
        } finally {
            actionLoading = false;
        }
    }

    function openConfirmPayment(paymentId) {
        clearMessages();
        confirmPaymentId = paymentId;
        confirmPaymentJustification = '';
        confirmPaymentOpen = true;
    }

    async function handleConfirmPayment() {
        actionLoading = true;
        actionError = '';
        actionSuccess = '';

        try {
            const response = await masterSubscriptionService.confirmPayment(
                subscription.id,
                confirmPaymentId,
                { justification: confirmPaymentJustification }
            );

            actionSuccess = response.message ?? _('Pagamento confirmado.');
            confirmPaymentOpen = false;
            confirmPaymentId = null;
            confirmPaymentJustification = '';
            router.reload({ only: ['subscription', 'payments'] });
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao confirmar pagamento.');
        } finally {
            actionLoading = false;
        }
    }

    async function handleSwap() {
        actionLoading = true;
        actionError = '';
        actionSuccess = '';

        try {
            const response = await masterSubscriptionService.swap(
                subscription.id,
                {
                    plan_id: swapPlanId,
                    plan_price_id: swapPlanPriceId,
                    justification: swapJustification,
                }
            );

            actionSuccess = response.message ?? _('Assinatura trocada.');
            swapOpen = false;
            swapJustification = '';
            router.visit(route('master.subscriptions.index'));
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao trocar assinatura.');
        } finally {
            actionLoading = false;
        }
    }

    let canGrantCourtesy = $derived(
        subscription && ['active', 'trialing', 'past_due', 'pending', 'expired', 'suspended', 'canceled'].includes(subscription.status)
    );
    let canSuspend = $derived(
        subscription && ['active', 'trialing', 'past_due'].includes(subscription.status)
    );
    let canUnsuspend = $derived(
        subscription && subscription.status === 'suspended'
    );
</script>

<svelte:head>
    <title>{breadcrumb} | Artemis</title>
</svelte:head>

<Layout {breadcrumb}>
    <section class="dashboard-section">

        <!-- Cabeçalho -->
        <div class="row g-3">
            <div class="col-12">
                <article class="shortcut-card">
                    <div class="shortcut-icon">
                        <i class={icon}></i>
                    </div>
                    <div class="shortcut-content">
                        <h3>{_("Detalhes da assinatura")} #{subscription?.id}</h3>
                        <p>{subscription?.company?.name ?? '-'} — {subscription?.plan?.name ?? '-'}</p>
                    </div>
                    <div class="ms-auto d-flex gap-2">
                        <Link href={route('master.subscriptions.audit', subscription?.id)} class="btn btn-light">
                            <i class="bi bi-shield-check me-1"></i>
                            {_("Auditoria")}
                        </Link>
                        <Link href={route('master.subscriptions.index')} class="btn btn-light">
                            <i class="bi bi-arrow-left me-1"></i>
                            {_("Voltar")}
                        </Link>
                    </div>
                </article>
            </div>
        </div>

        {#if actionError}
            <div class="row g-3 mt-2"><div class="col-12"><Alert type="danger" message={actionError} /></div></div>
        {/if}
        {#if actionSuccess}
            <div class="row g-3 mt-2"><div class="col-12"><Alert type="success" message={actionSuccess} /></div></div>
        {/if}

        {#if !subscription}
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <div class="card p-4 text-center">
                        <h5>{_("Assinatura não encontrada")}</h5>
                    </div>
                </div>
            </div>
        {:else}

            <!-- Dados da assinatura -->
            <div class="row g-3 mt-2">
                <div class="col-12 col-lg-7">
                    <div class="card p-3 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="mb-0">{_("Assinatura")}</h5>
                            <StatusBadge status={subscription.status} size="lg" />
                        </div>

                        <div class="row g-3">
                            <div class="col-6 col-md-4">
                                <div class="info-item">
                                    <span class="info-label">{_("Plano")}</span>
                                    <strong class="info-value">{subscription.plan?.name ?? '-'}</strong>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="info-item">
                                    <span class="info-label">{_("Valor")}</span>
                                    <strong class="info-value">{formatMoney(subscription.amount, subscription.currency)}</strong>
                                    <span class="info-sub">{subscription.billing_interval === 'yearly' ? _('por ano') : _('por mês')}</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="info-item">
                                    <span class="info-label">{_("Crédito a favor")}</span>
                                    <strong class="info-value">{formatMoney(subscription.credit_balance, subscription.currency)}</strong>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="info-item">
                                    <span class="info-label">{_("Início")}</span>
                                    <strong class="info-value">{formatDate(subscription.started_at)}</strong>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="info-item">
                                    <span class="info-label">{_("Período vigente")}</span>
                                    <strong class="info-value">{formatDate(subscription.current_period_start)}</strong>
                                    <span class="info-sub">até {formatDate(subscription.current_period_end)}</span>
                                </div>
                            </div>
                            {#if subscription.trial_ends_at}
                                <div class="col-6 col-md-4">
                                    <div class="info-item">
                                        <span class="info-label">{_("Teste até")}</span>
                                        <strong class="info-value">{formatDate(subscription.trial_ends_at)}</strong>
                                    </div>
                                </div>
                            {/if}
                            {#if subscription.courtesy_ends_at}
                                <div class="col-6 col-md-4">
                                    <div class="info-item">
                                        <span class="info-label">{_("Cortesia até")}</span>
                                        <strong class="info-value">{formatDate(subscription.courtesy_ends_at)}</strong>
                                    </div>
                                </div>
                            {/if}
                            {#if subscription.grace_period_ends_at}
                                <div class="col-6 col-md-4">
                                    <div class="info-item">
                                        <span class="info-label">{_("Tolerância até")}</span>
                                        <strong class="info-value text-warning">{formatDate(subscription.grace_period_ends_at)}</strong>
                                    </div>
                                </div>
                            {/if}
                            {#if subscription.cancel_at_period_end}
                                <div class="col-12">
                                    <div class="alert alert-warning mb-0">
                                        <i class="bi bi-exclamation-triangle me-1"></i>
                                        {_("Cancelamento agendado para o fim do período.")}
                                    </div>
                                </div>
                            {/if}
                        </div>
                    </div>
                </div>

                <!-- Ações -->
                <div class="col-12 col-lg-5">
                    <div class="card p-3 h-100">
                        <h5 class="mb-3">{_("Ações")}</h5>
                        <div class="d-grid gap-2">
                            {#if canGrantCourtesy}
                                <button type="button" class="btn btn-primary" onclick={() => { clearMessages(); courtesyOpen = true; }}>
                                    <i class="bi bi-gift me-1"></i>
                                    {_("Conceder cortesia")}
                                </button>
                            {/if}

                            {#if canSuspend}
                                <button type="button" class="btn btn-outline-danger" onclick={() => { clearMessages(); suspendOpen = true; }}>
                                    <i class="bi bi-pause-circle me-1"></i>
                                    {_("Suspender assinatura")}
                                </button>
                            {/if}

                            {#if canUnsuspend}
                                <button type="button" class="btn btn-outline-success" onclick={() => { clearMessages(); unsuspendOpen = true; }}>
                                    <i class="bi bi-play-circle me-1"></i>
                                    {_("Reativar assinatura")}
                                </button>
                            {/if}

                            <button type="button" class="btn btn-outline-secondary" onclick={() => { clearMessages(); swapOpen = true; }}>
                                <i class="bi bi-arrow-left-right me-1"></i>
                                {_("Trocar assinatura")}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagamentos -->
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <div class="card p-3">
                        <h5 class="mb-3">{_("Pagamentos")}</h5>
                        {#if payments.length === 0}
                            <div class="text-center text-muted py-4">{_("Nenhum pagamento registrado.")}</div>
                        {:else}
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>{_("Data")}</th>
                                            <th>{_("Valor")}</th>
                                            <th>{_("Status")}</th>
                                            <th>{_("Ações")}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {#each payments as p (p.id)}
                                            <tr>
                                                <td>{formatDate(p.due_at)}</td>
                                                <td>{formatMoney(p.amount, p.currency)}</td>
                                                <td><StatusBadge status={p.status} size="sm" /></td>
                                                <td>
                                                    {#if p.status === 'pending'}
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-success"
                                                            onclick={() => openConfirmPayment(p.id)}
                                                        >
                                                            <i class="bi bi-check-circle me-1"></i>
                                                            {_("Confirmar")}
                                                        </button>
                                                    {/if}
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

<!-- Modal: conceder cortesia -->
{#if courtesyOpen}
    <div class="modal show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{_("Conceder cortesia")}</h5>
                    <button type="button" class="btn-close" onclick={() => courtesyOpen = false}></button>
                </div>
                <div class="modal-body">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="courtesyIndefinite" bind:checked={courtesyIndefinite} />
                        <label class="form-check-label" for="courtesyIndefinite">{_("Cortesia indeterminada")}</label>
                    </div>
                    {#if !courtesyIndefinite}
                        <div class="mb-2">
                            <label class="form-label">{_("Dias")}</label>
                            <input type="number" class="form-control" min="1" bind:value={courtesyDays} />
                        </div>
                    {/if}
                    <div class="mb-2">
                        <label class="form-label">{_("Justificativa")}</label>
                        <textarea class="form-control" rows="3" bind:value={courtesyJustification}></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" onclick={() => courtesyOpen = false} disabled={actionLoading}>{_("Cancelar")}</button>
                    <button type="button" class="btn btn-primary" onclick={handleGrantCourtesy} disabled={actionLoading}>
                        {#if actionLoading}<span class="spinner-border spinner-border-sm me-1"></span>{/if}
                        {_("Conceder")}
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

<!-- Modal: suspender -->
{#if suspendOpen}
    <div class="modal show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{_("Suspender assinatura")}</h5>
                    <button type="button" class="btn-close" onclick={() => suspendOpen = false}></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">{_("Justificativa")}</label>
                        <textarea class="form-control" rows="3" bind:value={suspendJustification}></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" onclick={() => suspendOpen = false} disabled={actionLoading}>{_("Cancelar")}</button>
                    <button type="button" class="btn btn-danger" onclick={handleSuspend} disabled={actionLoading}>
                        {#if actionLoading}<span class="spinner-border spinner-border-sm me-1"></span>{/if}
                        {_("Suspender")}
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

<!-- Modal: reativar -->
{#if unsuspendOpen}
    <div class="modal show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{_("Reativar assinatura")}</h5>
                    <button type="button" class="btn-close" onclick={() => unsuspendOpen = false}></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">{_("Justificativa")}</label>
                        <textarea class="form-control" rows="3" bind:value={unsuspendJustification}></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" onclick={() => unsuspendOpen = false} disabled={actionLoading}>{_("Cancelar")}</button>
                    <button type="button" class="btn btn-success" onclick={handleUnsuspend} disabled={actionLoading}>
                        {#if actionLoading}<span class="spinner-border spinner-border-sm me-1"></span>{/if}
                        {_("Reativar")}
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

<!-- Modal: confirmar pagamento -->
{#if confirmPaymentOpen}
    <div class="modal show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{_("Confirmar pagamento")}</h5>
                    <button type="button" class="btn-close" onclick={() => confirmPaymentOpen = false}></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">{_("Justificativa (opcional)")}</label>
                        <textarea class="form-control" rows="3" bind:value={confirmPaymentJustification}></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" onclick={() => confirmPaymentOpen = false} disabled={actionLoading}>{_("Cancelar")}</button>
                    <button type="button" class="btn btn-success" onclick={handleConfirmPayment} disabled={actionLoading}>
                        {#if actionLoading}<span class="spinner-border spinner-border-sm me-1"></span>{/if}
                        {_("Confirmar")}
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

<!-- Modal: trocar assinatura -->
{#if swapOpen}
    <div class="modal show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{_("Trocar assinatura")}</h5>
                    <button type="button" class="btn-close" onclick={() => swapOpen = false}></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">{_("Plan ID")}</label>
                        <input type="number" class="form-control" bind:value={swapPlanId} />
                    </div>
                    <div class="mb-2">
                        <label class="form-label">{_("Plan Price ID")}</label>
                        <input type="number" class="form-control" bind:value={swapPlanPriceId} />
                    </div>
                    <div class="mb-2">
                        <label class="form-label">{_("Justificativa")}</label>
                        <textarea class="form-control" rows="3" bind:value={swapJustification}></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" onclick={() => swapOpen = false} disabled={actionLoading}>{_("Cancelar")}</button>
                    <button type="button" class="btn btn-primary" onclick={handleSwap} disabled={actionLoading}>
                        {#if actionLoading}<span class="spinner-border spinner-border-sm me-1"></span>{/if}
                        {_("Trocar")}
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}

<style>
    .shortcut-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.5rem;
        border: 1px solid #d5e3ed;
        border-radius: 16px;
        background: #fff;
        flex-wrap: wrap;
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
</style>