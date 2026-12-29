<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Layout from "$components/landing-master/Layout.svelte";
    import StatusBadge from "$components/subscription/StatusBadge.svelte";

    let { subscriptions = { data: [], current_page: 1, last_page: 1, total: 0, per_page: 20 } } = $props();

    let breadcrumb = _("Assinaturas");
    let icon = 'bi-credit-card-2-front';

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

    let statusLabels = {
        pending: _('Pendente'),
        trialing: _('Em teste'),
        active: _('Ativa'),
        past_due: _('Em atraso'),
        expired: _('Expirada'),
        canceled: _('Cancelada'),
        suspended: _('Suspensa'),
    };
    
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
                        <h3>{_("Assinaturas")}</h3>
                        <p>{_("Gerencie as assinaturas das empresas cadastradas: cortesia, suspensão, pagamentos e trocas.")}</p>
                    </div>
                </article>
            </div>
        </div>

        <!-- Tabela -->
        <div class="row g-3 mt-2">
            <div class="col-12">
                <div class="card p-3">
                    {#if subscriptions.data.length === 0}
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-credit-card-2-front fs-3 d-block mb-2"></i>
                            {_("Nenhuma assinatura encontrada.")}
                        </div>
                    {:else}
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{_("#")}</th>
                                        <th>{_("Empresa")}</th>
                                        <th>{_("Plano")}</th>
                                        <th>{_("Status")}</th>
                                        <th>{_("Valor")}</th>
                                        <th>{_("Vigência")}</th>
                                        <th>{_("Ações")}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {#each subscriptions.data as s (s.id)}
                                        <tr>
                                            <td class="text-muted">#{s.id}</td>
                                            <td>
                                                <strong>{s.company?.name ?? '-'}</strong>
                                                {#if s.is_blocked}
                                                    <span class="badge bg-danger ms-1">
                                                        <i class="bi bi-shield-x"></i>
                                                        {_("Bloqueada")}
                                                    </span>
                                                {/if}
                                            </td>
                                            <td>
                                                {s.plan?.name ?? '-'}
                                                <div class="text-muted small">
                                                    {formatMoney(s.amount, s.currency)}
                                                    {s.billing_interval === 'yearly' ? _('por ano') : _('por mês')}
                                                </div>
                                            </td>
                                            <td><StatusBadge status={s.status} /></td>
                                            <td>{formatMoney(s.amount, s.currency)}</td>
                                            <td>
                                                {#if s.current_period_end}
                                                    <div class="small">
                                                        {_("até")} <strong>{formatDate(s.current_period_end)}</strong>
                                                    </div>
                                                {/if}
                                                {#if s.trial_ends_at}
                                                    <div class="small text-muted">
                                                        {_("teste até")} {formatDate(s.trial_ends_at)}
                                                    </div>
                                                {/if}
                                            </td>
                                            <td>
                                                <Link
                                                    href={route('master.subscriptions.show', s.id)}
                                                    class="btn btn-sm btn-light"
                                                >
                                                    <i class="bi bi-eye"></i>
                                                    {_("Detalhes")}
                                                </Link>
                                            </td>
                                        </tr>
                                    {/each}
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginação simples -->
                        {#if subscriptions.last_page > 1}
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="text-muted small">
                                    {_("Página")} {subscriptions.current_page} {_("de")} {subscriptions.last_page}
                                    — {subscriptions.total} {_("registros")}
                                </span>
                            </div>
                        {/if}
                    {/if}
                </div>
            </div>
        </div>

    </section>
</Layout>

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
</style>