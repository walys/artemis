<script>
    import { _ } from "$lib/lang/lang.js";

    let {
        billingInterval,
        onSelect
    } = $props();
</script>

<div class="billing-selector">
    <button
        type="button"
        class:active={billingInterval === "monthly"}
        onclick={() => onSelect("monthly")}
    >
        {_("Mensal")}
    </button>

    <button
        type="button"
        class:active={billingInterval === "yearly"}
        onclick={() => onSelect("yearly")}
    >
        {_("Anual")}
        <span class="billing-discount">{_("Economize")}</span>
    </button>
</div>