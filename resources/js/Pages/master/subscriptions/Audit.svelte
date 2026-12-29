<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Layout from "$components/landing-master/Layout.svelte";

    let { subscription = null, logs = [] } = $props();

    let breadcrumb = _("Auditoria da assinatura");
    let icon = 'bi-shield-check';

    function formatDateTime(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleString('pt-BR');
    }

    function jsonSummary(obj) {
        if (!obj) return '-';
        try {
            return JSON.stringify(obj);
        } catch {
            return '-';
        }
    }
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
                        <h3>{_("Auditoria da assinatura")} #{subscription?.id}</h3>
                        <p>{subscription?.company?.name ?? '-'} — {subscription?.plan?.name ?? '-'}</p>
                    </div>
                    <div class="ms-auto">
                        <Link href={route('master.subscriptions.show', subscription?.id)} class="btn btn-light">
                            <i class="bi bi-arrow-left me-1"></i>
                            {_("Voltar")}
                        </Link>
                    </div>
                </article>
            </div>
        </div>

        <!-- Logs -->
        <div class="row g-3 mt-2">
            <div class="col-12">
                <div class="card p-3">
                    {#if logs.length === 0}
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-shield-check fs-3 d-block mb-2"></i>
                            {_("Nenhum evento de auditoria registrado.")}
                        </div>
                    {:else}
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{_("Data")}</th>
                                        <th>{_("Evento")}</th>
                                        <th>{_("Origem")}</th>
                                        <th>{_("Responsável")}</th>
                                        <th>{_("Justificativa")}</th>
                                        <th>{_("Detalhes")}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {#each logs as log (log.id)}
                                        <tr>
                                            <td class="small text-nowrap">{formatDateTime(log.created_at)}</td>
                                            <td>
                                                <span class="badge bg-light text-dark">
                                                    {log.event_type}
                                                </span>
                                            </td>
                                            <td class="small">{log.origin}</td>
                                            <td class="small">
                                                {#if log.user_master_id}
                                                    Master #{log.user_master_id}
                                                {:else if log.user_id}
                                                    User #{log.user_id}
                                                {:else}
                                                    -
                                                {/if}
                                            </td>
                                            <td class="small">{log.justification ?? '-'}</td>
                                            <td class="small">
                                                <details>
                                                    <summary>{_("Ver")}</summary>
                                                    <pre class="mb-0 small">{jsonSummary(log.metadata)}</pre>
                                                </details>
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