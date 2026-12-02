<script>
    import { _ } from "$lib/lang/lang.js";

    let { row, column } = $props();

    let isPeriodicity = $derived(row[column.id]);
</script>

{#if isPeriodicity == 'monthly'}
    <span class="badge artemis-badge-success">{_('Mensal')}</span>
{:else}
    <span class="badge artemis-badge-neutral">{_('Anual')}</span>
{/if}
<style>
    .artemis-badge-success {
        background: #e2f3e9;
        color: #216b45;
    }

    .artemis-badge-pending {
        background: #fff0d7;
        color: #865b12;
    }

    .artemis-badge-neutral {
        background: #e8f0f8;
        color: #1f3442;
    }
</style>