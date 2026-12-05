
<script>
    import { _ } from "$lib/lang/lang.js";

    let {
        plan,
        billingInterval,
        selectedPlanId,
        onSelect,
        formatPrice
    } = $props();

    let selectedPrice = $derived(
        plan.prices?.find(price =>
            price.billing_interval === billingInterval &&
            price.is_active
        ) ?? null
    );

    let isSelected = $derived(
        selectedPlanId === plan.id
    );
</script>

<div
    class="plan-card"
    class:selected={isSelected}
    class:disabled={!selectedPrice}
    role="button"
    tabindex={selectedPrice ? 0 : -1}
    aria-pressed={isSelected}
    aria-disabled={!selectedPrice}
    onclick={() => selectedPrice && onSelect(plan)}
    onkeydown={(event) => {
        if (selectedPrice && (event.key === "Enter" || event.key === " ")) {
            event.preventDefault();
            onSelect(plan);
        }
    }}
>
    <div class="plan-card-header">
        <h3>{plan.name}</h3>

        {#if isSelected}
            <span class="plan-selected">
                <i class="bi bi-check-circle-fill"></i>
                {_("Selecionado")}
            </span>
        {/if}
    </div>

    <div class="plan-price">
        {#if selectedPrice}
            <strong>
                {formatPrice(selectedPrice.amount, selectedPrice.currency)}
            </strong>

            <span>
                {billingInterval === "monthly"
                    ? _("por mês")
                    : _("por ano")}
            </span>
        {:else}
            <strong>{_("Indisponível")}</strong>
        {/if}
    </div>

    <div class="plan-card-footer">
        <span>
            {isSelected
                ? _("Plano selecionado")
                : _("Selecionar plano")}
        </span>

        <i class="bi bi-arrow-right"></i>
    </div>
</div>
