<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Layout from "$components/landing-admin/Layout.svelte";

    let { subscription = null } = $props();

    let breadcrumb = _("Assinatura expirada");

    function formatDate(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleDateString('pt-BR');
    }

    function formatMoney(amount, currency = 'BRL') {
        if (amount === null || amount === undefined) return '-';
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency,
        }).format(amount / 100);
    }
</script>

<svelte:head>
    <title>{breadcrumb} | Artemis</title>
</svelte:head>

<Layout {breadcrumb}>
    <section class="dashboard-section">
        <div class="row g-3">
            <div class="col-12">
                <div class="card p-4 text-center expired-card">
                    <div class="expired-icon">
                        <i class="bi bi-exclamation-circle"></i>
                    </div>

                    <h3 class="mt-3">{_("Sua assinatura expirou")}</h3>

                    <p class="text-muted mb-4">
                        {_("Para continuar usando os recursos contratados, regularize sua assinatura.")}
                    </p>

                    {#if subscription}
                        <div class="expired-summary">
                            <div class="summary-item">
                                <span class="summary-label">{_("Plano")}</span>
                                <strong class="summary-value">{subscription.plan?.name ?? '-'}</strong>
                            </div>

                            {#if subscription.ended_at}
                                <div class="summary-item">
                                    <span class="summary-label">{_("Expirou em")}</span>
                                    <strong class="summary-value">{formatDate(subscription.ended_at)}</strong>
                                </div>
                            {/if}

                            {#if subscription.current_period_end}
                                <div class="summary-item">
                                    <span class="summary-label">{_("Último período")}</span>
                                    <strong class="summary-value">até {formatDate(subscription.current_period_end)}</strong>
                                </div>
                            {/if}

                            {#if subscription.amount}
                                <div class="summary-item">
                                    <span class="summary-label">{_("Valor")}</span>
                                    <strong class="summary-value">
                                        {formatMoney(subscription.amount, subscription.currency)}
                                        {subscription.billing_interval === 'yearly' ? _('por ano') : _('por mês')}
                                    </strong>
                                </div>
                            {/if}
                        </div>
                    {/if}

                    <div class="d-flex justify-content-center gap-2 mt-4 flex-wrap">
                        <Link href={route('admin.subscription.index')} class="btn btn-primary">
                            <i class="bi bi-arrow-clockwise me-1"></i>
                            {_("Regularizar assinatura")}
                        </Link>

                        <Link href={route('admin.dashboard')} class="btn btn-light">
                            <i class="bi bi-house me-1"></i>
                            {_("Voltar ao dashboard")}
                        </Link>
                    </div>

                    <p class="text-muted small mt-3 mb-0">
                        {_("Em caso de dúvidas, entre em contato com o suporte.")}
                    </p>
                </div>
            </div>
        </div>
    </section>
</Layout>

<style>
    .expired-card {
        max-width: 640px;
        margin: 0 auto;
    }

    .expired-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: #fde2e2;
        color: #9b1c1c;
        font-size: 2rem;
    }

    .expired-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 1rem;
        text-align: left;
        padding: 1rem;
        border: 1px solid #e8f0f8;
        border-radius: 12px;
        background: #f8fafc;
    }

    .summary-item {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }

    .summary-label {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #63798a;
        font-weight: 600;
    }

    .summary-value {
        font-size: 0.95rem;
        color: #1f3442;
    }
</style>