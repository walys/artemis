<script>
    import { _ } from "$lib/lang/lang.js";

    let { row, column } = $props();

    let isStatus = $derived(row[column.id]);
</script>

{#if isStatus === 'pending'}
    <span class="badge artemis-badge-pending">{_("Pendente")}</span>
{:else if isStatus === 'trialing'}
    <span class="badge artemis-badge-trialing">{_("Em teste")}</span>
{:else if isStatus === 'active'}
    <span class="badge artemis-badge-active">{_("Ativa")}</span>
{:else if isStatus === 'past_due'}
    <span class="badge artemis-badge-past-due">{_("Em atraso")}</span>
{:else if isStatus === 'expired'}
    <span class="badge artemis-badge-expired">{_("Expirada")}</span>
{:else if isStatus === 'canceled'}
    <span class="badge artemis-badge-canceled">{_("Cancelada")}</span>
{:else if isStatus === 'suspended'}
    <span class="badge artemis-badge-suspended">{_("Suspensa")}</span>
{/if}
<style>
    .artemis-badge-pending {
        background: #fff0d7;
        color: #865b12;
    }

    .artemis-badge-trialing {
        background: #e2f3e9;
        color: #216b45;
    }

    .artemis-badge-active {
        background: #e2f3e9;
        color: #216b45;
    }

    .artemis-badge-past-due {
        background: #fff0d7;
        color: #865b12;
    }

    .artemis-badge-expired {
        background: #fff0d7;
        color: #865b12;
    }

    .artemis-badge-canceled {
        background: #fff0d7;
        color: #865b12;
    }

    .artemis-badge-suspended {
        background: #fff0d7;
        color: #865b12;
    }
</style>