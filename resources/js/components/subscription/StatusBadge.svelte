<script>
    import { _ } from "$lib/lang/lang.js";

    let { status = 'pending', size = 'md' } = $props();

    const labels = {
        pending: _('Pendente'),
        trialing: _('Em teste'),
        active: _('Ativa'),
        past_due: _('Em atraso'),
        expired: _('Expirada'),
        canceled: _('Cancelada'),
        suspended: _('Suspensa'),
    };

    const classes = {
        pending: 'badge-pending',
        trialing: 'badge-info',
        active: 'badge-success',
        past_due: 'badge-warning',
        expired: 'badge-danger',
        canceled: 'badge-neutral',
        suspended: 'badge-danger',
    };

    let label = $derived(labels[status] ?? status);
    let badgeClass = $derived(classes[status] ?? 'badge-neutral');
</script>

<span class="badge artemis-badge {badgeClass} size-{size}">
    {label}
</span>

<style>
    .artemis-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.35rem 0.7rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.02em;
    }

    .size-sm { font-size: 0.7rem; padding: 0.25rem 0.55rem; }
    .size-md { font-size: 0.75rem; padding: 0.35rem 0.7rem; }
    .size-lg { font-size: 0.85rem; padding: 0.45rem 0.85rem; }

    .badge-success { background: #e2f3e9; color: #216b45; }
    .badge-pending { background: #fff0d7; color: #865b12; }
    .badge-warning { background: #fff0d7; color: #865b12; }
    .badge-danger { background: #fde2e2; color: #9b1c1c; }
    .badge-info { background: #e8f0f8; color: #1f3442; }
    .badge-neutral { background: #e8f0f8; color: #1f3442; }
</style>