<script>
    let { type = 'info', message = '', dismissible = true } = $props();

    let visible = $state(true);

    const icons = {
        success: 'bi-check-circle',
        danger: 'bi-exclamation-circle',
        warning: 'bi-exclamation-triangle',
        info: 'bi-info-circle',
    };

    let icon = $derived(icons[type] ?? icons.info);
</script>

{#if visible && message}
    <div class="alert alert-{type} d-flex align-items-center gap-2" role="alert">
        <i class={`bi ${icon}`}></i>
        <span class="flex-grow-1">{message}</span>
        {#if dismissible}
            <button
                type="button"
                class="btn-close"
                aria-label="Close"
                onclick={() => (visible = false)}
            ></button>
        {/if}
    </div>
{/if}