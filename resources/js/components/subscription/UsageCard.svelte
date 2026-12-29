<script>
    import { _ } from "$lib/lang/lang.js";

    let {
        metric = 'max_exams',
        label = '',
        limit = 0,
        consumed = 0,
        remaining = 0,
        icon = 'bi-bar-chart',
    } = $props();

    const metricLabels = {
        max_exams: _('Exames/mês'),
        max_users: _('Usuários'),
        max_branches: _('Filiais'),
        max_laboratories: _('Laboratórios'),
    };

    let metricLabel = $derived(label || metricLabels[metric] || metric);
    let isUnlimited = $derived(limit === -1);
    let percent = $derived(
        isUnlimited || limit <= 0
            ? 0
            : Math.min(100, Math.round((consumed / limit) * 100))
    );
    let isWarning = $derived(!isUnlimited && percent >= 80 && percent < 100);
    let isFull = $derived(!isUnlimited && percent >= 100);
</script>

<div class="usage-card" class:warning={isWarning} class:full={isFull}>
    <div class="usage-header">
        <span class="usage-icon">
            <i class={`bi ${icon}`}></i>
        </span>
        <div class="usage-info">
            <span class="usage-label">{metricLabel}</span>
            <span class="usage-values">
                {#if isUnlimited}
                    {consumed} / ∞
                {:else}
                    {consumed} / {limit}
                {/if}
            </span>
        </div>
    </div>

    {#if !isUnlimited}
        <div class="usage-bar">
            <div
                class="usage-bar-fill"
                class:warning={isWarning}
                class:full={isFull}
                style="width: {percent}%"
            ></div>
        </div>

        <div class="usage-footer">
            {#if isFull}
                <span class="text-danger">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    {_('Limite atingido')}
                </span>
            {:else}
                <span>
                    {_('Restam')} <strong>{remaining}</strong>
                </span>
                <span>{percent}%</span>
            {/if}
        </div>
    {/if}
</div>

<style>
    .usage-card {
        padding: 1rem;
        border: 1px solid #d5e3ed;
        border-radius: 12px;
        background: #fff;
    }

    .usage-card.warning { border-color: #f0c674; }
    .usage-card.full { border-color: #e57373; background: #fff8f8; }

    .usage-header {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.75rem;
    }

    .usage-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        background: #e8f0f8;
        color: #2e6b8a;
        font-size: 1rem;
    }

    .usage-info {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }

    .usage-label {
        font-size: 0.8rem;
        color: #63798a;
        font-weight: 500;
    }

    .usage-values {
        font-size: 0.95rem;
        font-weight: 700;
        color: #1f3442;
    }

    .usage-bar {
        height: 8px;
        border-radius: 999px;
        background: #e8f0f8;
        overflow: hidden;
        margin-bottom: 0.5rem;
    }

    .usage-bar-fill {
        height: 100%;
        background: #2e6b8a;
        border-radius: 999px;
        transition: width 0.3s ease;
    }

    .usage-bar-fill.warning { background: #e0a800; }
    .usage-bar-fill.full { background: #dc3545; }

    .usage-footer {
        display: flex;
        justify-content: space-between;
        font-size: 0.75rem;
        color: #63798a;
    }

    .usage-footer strong { color: #1f3442; }
    .text-danger { color: #9b1c1c !important; }
</style>