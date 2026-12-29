<script>
    import { _ } from "$lib/lang/lang.js";

    let {
        open = $bindable(false),
        title = '',
        message = '',
        confirmLabel = _('Confirmar'),
        cancelLabel = _('Cancelar'),
        confirmClass = 'btn-primary',
        loading = false,
        onConfirm = () => {},
        onCancel = () => {},
    } = $props();

    function handleCancel() {
        if (loading) return;
        open = false;
        onCancel();
    }

    function handleConfirm() {
        if (loading) return;
        onConfirm();
    }
</script>

{#if open}
    <div
        class="modal show d-block"
        tabindex="-1"
        style="background: rgba(0,0,0,0.5);"
        role="dialog"
        aria-modal="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{title}</h5>
                    <button
                        type="button"
                        class="btn-close"
                        aria-label="Close"
                        onclick={handleCancel}
                        disabled={loading}
                    ></button>
                </div>

                <div class="modal-body">
                    <p class="mb-0">{message}</p>
                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-light"
                        onclick={handleCancel}
                        disabled={loading}
                    >
                        {cancelLabel}
                    </button>

                    <button
                        type="button"
                        class="btn {confirmClass}"
                        onclick={handleConfirm}
                        disabled={loading}
                    >
                        {#if loading}
                            <span class="spinner-border spinner-border-sm me-1"></span>
                        {/if}
                        {confirmLabel}
                    </button>
                </div>
            </div>
        </div>
    </div>
{/if}