<script>
    import { _ } from "$lib/lang/lang.js";
    import Layout from "$components/landing-master/Layout.svelte";
    import { Link } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Form from "$master/subscriptions/Form.svelte";

    let { subscription = null, logs = [] } = $props();

    let breadcrumb = _("Auditoria da assinatura");
    let icon = 'bi bi-shield-check';

    let showModal = $state(false);
    let actionIcon = $state('bi bi-lightning-charge');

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

<Layout {breadcrumb}>
    <section class="dashboard-section">
        <div class="card p-3">

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <h5 class="mb-0 d-flex align-items-center gap-2">
                    <div class="shortcut-icon">
                        <i class={icon}></i>
                    </div>
                    {breadcrumb} #{subscription?.id}
                </h5>

                <div class="d-flex gap-2">
                    <button
                        type="button"
                        class="btn btn-primary"
                        onclick={() => (showModal = true)}
                    >
                        <i class="bi bi-lightning-charge me-1"></i>
                        {_("Ações")}
                    </button>

                    <Link href={route('master.subscriptions.index')} class="btn btn-light">
                        <i class="bi bi-arrow-left me-1"></i>
                        {_("Voltar")}
                    </Link>
                </div>
            </div>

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
                                            {log.event_label ?? log.event_type}
                                        </span>
                                    </td>
                                    <td class="small">{log.origin_label ?? log.origin}</td>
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
    </section>
</Layout>

<Form
    bind:showModal={showModal}
    bind:icon={actionIcon}
    id={subscription?.id ?? null}
    onClosed={() => {}}
/>