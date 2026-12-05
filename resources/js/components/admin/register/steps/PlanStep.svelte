<script>
    import { _ } from "$lib/lang/lang.js";

    import BillingSelector from "$components/admin/register/plan/BillingSelector.svelte";
    import PlanCard from "$components/admin/register/plan/PlanCard.svelte";

    let {
        plans,
        loadingPlans,
        plansError,
        billingInterval,
        selectedPlanId,
        selectedPriceId,
        currentLanguage,
        getPlanDescription,
        formatPrice,
        formatFeature,
        getSelectedPlan,
        getSelectedPrice,
        submitting,
        registrationError,
        onBillingIntervalChange,
        onSelectPlan,
        onBack,
        onRetry,
        onSubmit
    } = $props();

    function getPlanFeatures(plan) {
        const features = plan?.features;

        if (!features) return [];

        return [
            {
                label: _("Exames por mês"),
                value: features.max_exams
            },
            {
                label: _("Laboratórios"),
                value: features.max_laboratories
            },
            {
                label: _("Usuários"),
                value: features.max_users
            },
            {
                label: _("Filiais"),
                value: features.max_branches
            },
            {
                label: _("Relatórios"),
                value: features.reports
            },
            {
                label: _("Gestão financeira"),
                value: features.financial_management
            },
            {
                label: _("Personalização da marca"),
                value: features.custom_branding
            },
            {
                label: _("Exportação de dados"),
                value: features.data_export
            }
        ];
    }
</script>

<div class="register-form-content register-plans-content">

    <div class="form-heading">
        <span class="form-label">{_("ETAPA 03")}</span>

        <h2>{_("Escolha seu plano")}</h2>

        <p>
            {_("Selecione o plano que melhor atende às necessidades do seu laboratório.")}
        </p>
    </div>

    <BillingSelector
        {billingInterval}
        onSelect={onBillingIntervalChange}
    />

    {#if loadingPlans}
        <div class="plans-loading">
            <span class="spinner"></span>
            <span>{_("Carregando planos")}...</span>
        </div>

    {:else if plansError}
        <div class="error-message" role="alert">
            <i class="bi bi-exclamation-circle"></i>
            <span>{plansError}</span>
        </div>

        <button
            type="button"
            class="register-button secondary"
            onclick={onRetry}
        >
            {_("Tentar novamente")}
        </button>

    {:else}
        <div class="plans-list">
            {#each plans as plan (plan.id)}
                <PlanCard
                    {plan}
                    {billingInterval}
                    {selectedPlanId}
                    {formatPrice}
                    onSelect={onSelectPlan}
                />
            {/each}
        </div>
    {/if}

    {#if selectedPriceId && getSelectedPlan() && getSelectedPrice()}
        <div class="selected-plan-summary">
            <div class="selected-plan-header">
                <i class="bi bi-check-circle-fill"></i>

                <div>
                    <strong>{_("Plano selecionado")}</strong>

                    <h3>{getSelectedPlan().name}</h3>

                    <p>
                        {billingInterval === "monthly"
                            ? _("Cobrança mensal")
                            : _("Cobrança anual")}
                        —
                        <strong>
                            {formatPrice(
                                getSelectedPrice().amount,
                                getSelectedPrice().currency
                            )}
                        </strong>
                    </p>
                </div>
            </div>

            <div class="selected-plan-description">
                {getPlanDescription(getSelectedPlan(), currentLanguage)}
            </div>

            {#if getSelectedPlan().features}
                <div class="selected-plan-features">
                    <h4>{_("Funcionalidades incluídas")}</h4>

                    <div class="features-grid">
                        {#each getPlanFeatures(getSelectedPlan()) as feature}
                            <div class="feature-item">
                                <div class="feature-label">
                                    {#if typeof feature.value === "boolean"}
                                        {#if feature.value}
                                            <i class="bi bi-check-circle-fill text-success"></i>
                                        {:else}
                                            <i class="bi bi-x-circle text-secondary"></i>
                                        {/if}
                                    {:else}
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                    {/if}

                                    <span>{feature.label}</span>
                                </div>

                                <strong>
                                    {#if typeof feature.value === "boolean"}
                                        {feature.value ? _("Sim") : _("Não")}
                                    {:else}
                                        {formatFeature(feature.value)}
                                    {/if}
                                </strong>
                            </div>
                        {/each}
                    </div>
                </div>
            {/if}
        </div>
    {/if}
    <br/>
    <div class="register-actions">
        <button
            type="button"
            class="register-button secondary"
            onclick={onBack}
            disabled={submitting}
        >
            <i class="bi bi-arrow-left"></i>
            {_("Voltar")}
        </button>
    </div>
    <div class="register-actions">
        {#if selectedPriceId && getSelectedPlan() && getSelectedPrice()}
            <button
                type="button"
                class="register-button"
                onclick={onSubmit}
                disabled={submitting || loadingPlans}
            >
                <span>
                    {submitting
                        ? _("Finalizando cadastro...")
                        : _("Finalizar cadastro")}
                </span>

                <i
                    class="bi"
                    class:bi-arrow-right={!submitting}
                    class:bi-hourglass-split={submitting}
                ></i>
            </button>
        {/if}
    </div>
</div>
