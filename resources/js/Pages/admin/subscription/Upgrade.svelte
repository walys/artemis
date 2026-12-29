<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link, router } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Layout from "$components/landing-admin/Layout.svelte";
    import StatusBadge from "$components/subscription/StatusBadge.svelte";
    import Alert from "$components/subscription/Alert.svelte";
    import { adminSubscriptionService } from "$lib/services/admin/subscription.service.js";

    let { subscription = null, plans = [] } = $props();

    let breadcrumb = _("Fazer upgrade");
    let icon = 'bi-arrow-up-circle';

    let selectedPlanId = $state(null);
    let selectedPriceId = $state(null);
    let submitting = $state(false);
    let actionError = $state('');
    let actionSuccess = $state('');

    // ===== Helpers =====
    function formatMoney(amount, currency = 'BRL') {
        if (amount === null || amount === undefined) return '-';
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency,
        }).format(amount / 100);
    }

    function formatDate(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleDateString('pt-BR');
    }

    // Preço do plano na mesma moeda/periodicidade da assinatura atual
    function priceForPlan(plan) {
        if (!plan.prices || !subscription) return null;
        return plan.prices.find(
            (p) =>
                p.is_active &&
                p.currency === subscription.currency &&
                p.billing_interval === subscription.billing_interval
        ) ?? null;
    }

    // Cálculo proporcional (espelha PlanChangeService::calculateProration)
    function calculateProration(plan) {
        const price = priceForPlan(plan);
        if (!price || !subscription) return null;

        const now = new Date();
        const periodStart = subscription.current_period_start
            ? new Date(subscription.current_period_start)
            : now;
        const periodEnd = subscription.current_period_end
            ? new Date(subscription.current_period_end)
            : now;

        const msPerDay = 1000 * 60 * 60 * 24;
        const diasDoCiclo = Math.max(1, Math.round((periodEnd - periodStart) / msPerDay));
        const diasRestantes = Math.max(0, Math.round((periodEnd - now) / msPerDay));

        const creditoAtual = Math.round(
            (subscription.amount * diasRestantes) / diasDoCiclo
        );
        const valorNovoProporcional = Math.round(
            (price.amount * diasRestantes) / diasDoCiclo
        );
        const amountDue = valorNovoProporcional - creditoAtual;

        return {
            dias_do_ciclo: diasDoCiclo,
            dias_restantes: diasRestantes,
            credito_atual: creditoAtual,
            valor_novo_proporcional: valorNovoProporcional,
            amount_due: amountDue,
            price,
        };
    }

    // ===== Filtro: só planos mais caros que o atual =====
    let upgradePlans = $derived.by(() => {
        if (!subscription) return plans;

        return plans.filter((plan) => {
            const price = priceForPlan(plan);
            return price && price.amount > subscription.amount;
        });
    });

    // ===== Seleção =====
    function selectPlan(plan) {
        const price = priceForPlan(plan);
        if (!price) return;

        selectedPlanId = plan.id;
        selectedPriceId = price.id;
        actionError = '';
        actionSuccess = '';
    }

    let selectedPlan = $derived(
        upgradePlans.find((p) => p.id === selectedPlanId) ?? null
    );

    let selectedCalculation = $derived(
        selectedPlan ? calculateProration(selectedPlan) : null
    );

    // ===== Ação =====
    async function handleUpgrade() {
        if (!selectedPlanId || !selectedPriceId || submitting) return;

        submitting = true;
        actionError = '';
        actionSuccess = '';

        try {
            const response = await adminSubscriptionService.upgrade({
                plan_id: selectedPlanId,
                plan_price_id: selectedPriceId,
            });

            actionSuccess = response.message ?? _('Upgrade solicitado com sucesso.');

            if (selectedCalculation && selectedCalculation.amount_due <= 0) {
                // Upgrade imediato (sem cobrança ou com crédito): volta já
                router.visit(route('admin.subscription.index'));
            } else {
                // Cobrança criada: mostra a mensagem e volta depois de 1,5s
                setTimeout(() => {
                    router.visit(route('admin.subscription.index'));
                }, 1500);
            }
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao solicitar upgrade.');
        } finally {
            submitting = false;
        }
    }
</script>

<svelte:head>
    <title>{breadcrumb} | Artemis</title>
</svelte:head>

<Layout {breadcrumb}>
    <section class="dashboard-section">

        <!-- Cabeçalho -->
        <div class="row g-3">
            <div class="col-12">
                <article class="shortcut-card">
                    <div class="shortcut-icon">
                        <i class={icon}></i>
                    </div>
                    <div class="shortcut-content">
                        <h3>{_("Fazer upgrade")}</h3>
                        <p>{_("Escolha o plano para o qual deseja fazer upgrade. O valor é calculado proporcionalmente ao período restante.")}</p>
                    </div>
                    <div class="ms-auto">
                        <Link href={route('admin.subscription.index')} class="btn btn-light">
                            <i class="bi bi-arrow-left me-1"></i>
                            {_("Voltar")}
                        </Link>
                    </div>
                </article>
            </div>
        </div>

        {#if actionError}
            <div class="row g-3 mt-2">
                <div class="col-12"><Alert type="danger" message={actionError} /></div>
            </div>
        {/if}

        {#if actionSuccess}
            <div class="row g-3 mt-2">
                <div class="col-12"><Alert type="success" message={actionSuccess} /></div>
            </div>
        {/if}

        {#if !subscription}
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <div class="card p-4 text-center">
                        <h5>{_("Nenhuma assinatura encontrada")}</h5>
                        <p class="text-muted mb-0">{_("Não é possível fazer upgrade sem uma assinatura ativa.")}</p>
                    </div>
                </div>
            </div>
        {:else}

            <!-- Assinatura atual -->
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <div class="card p-3">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <h5 class="mb-1">{_("Plano atual")}</h5>
                                <span class="text-muted">
                                    {subscription.plan?.name ?? '-'} —
                                    {formatMoney(subscription.amount, subscription.currency)}
                                    {subscription.billing_interval === 'yearly' ? _('por ano') : _('por mês')}
                                </span>
                            </div>
                            <StatusBadge status={subscription.status} size="lg" />
                        </div>

                        {#if subscription.current_period_end}
                            <div class="mt-2 text-muted small">
                                {_("Período vigente até")} <strong>{formatDate(subscription.current_period_end)}</strong>
                            </div>
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Lista de planos (só mais caros que o atual) -->
            {#if upgradePlans.length === 0}
                <div class="row g-3 mt-2">
                    <div class="col-12">
                        <div class="card p-4 text-center">
                            <i class="bi bi-check-circle fs-1 text-success mb-2"></i>
                            <h5>{_("Você já está no plano mais completo")}</h5>
                            <p class="text-muted mb-0">{_("Não há planos superiores disponíveis para upgrade.")}</p>
                        </div>
                    </div>
                </div>
            {:else}
                <div class="row g-3 mt-2">
                    {#each upgradePlans as plan (plan.id)}
                        {@const price = priceForPlan(plan)}
                        {@const calc = calculateProration(plan)}
                        {@const isSelected = selectedPlanId === plan.id}

                        <div class="col-12 col-lg-4">
                            <div
                                class="plan-card"
                                class:selected={isSelected}
                                class:disabled={!price}
                                role="button"
                                tabindex={price ? 0 : -1}
                                aria-pressed={isSelected}
                                aria-disabled={!price}
                                onclick={() => price && selectPlan(plan)}
                                onkeydown={(e) => {
                                    if (price && (e.key === 'Enter' || e.key === ' ')) {
                                        e.preventDefault();
                                        selectPlan(plan);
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
                                    {#if price}
                                        <strong>{formatMoney(price.amount, price.currency)}</strong>
                                        <span>{price.billing_interval === 'yearly' ? _('por ano') : _('por mês')}</span>
                                    {:else}
                                        <strong>{_("Indisponível")}</strong>
                                    {/if}
                                </div>

                                {#if plan.features}
                                    <ul class="plan-features">
                                        <li>{_("Exames/mês")}: <strong>{plan.features.max_exams === -1 ? '∞' : plan.features.max_exams}</strong></li>
                                        <li>{_("Usuários")}: <strong>{plan.features.max_users === -1 ? '∞' : plan.features.max_users}</strong></li>
                                        <li>{_("Filiais")}: <strong>{plan.features.max_branches === -1 ? '∞' : plan.features.max_branches}</strong></li>
                                        <li>{_("Laboratórios")}: <strong>{plan.features.max_laboratories === -1 ? '∞' : plan.features.max_laboratories}</strong></li>
                                    </ul>
                                {/if}

                                {#if calc}
                                    <div class="plan-proration">
                                        {#if calc.amount_due > 0}
                                            <div class="proration-row">
                                                <span>{_("Valor proporcional")}</span>
                                                <strong>{formatMoney(calc.valor_novo_proporcional, price.currency)}</strong>
                                            </div>
                                            <div class="proration-row">
                                                <span>{_("Crédito do plano atual")}</span>
                                                <strong class="text-success">- {formatMoney(calc.credito_atual, price.currency)}</strong>
                                            </div>
                                            <div class="proration-row total">
                                                <span>{_("Total a pagar")}</span>
                                                <strong>{formatMoney(calc.amount_due, price.currency)}</strong>
                                            </div>
                                            <small class="text-muted">
                                                {_("Ativação após confirmação do pagamento")}
                                            </small>
                                        {:else if calc.amount_due === 0}
                                            <div class="proration-row total">
                                                <span>{_("Upgrade sem cobrança")}</span>
                                                <strong class="text-success">{_("Imediato")}</strong>
                                            </div>
                                            <small class="text-muted">
                                                {_("Aplicado imediatamente, sem custo adicional")}
                                            </small>
                                        {:else}
                                            <div class="proration-row total">
                                                <span>{_("Crédito a favor")}</span>
                                                <strong class="text-success">{formatMoney(Math.abs(calc.amount_due), price.currency)}</strong>
                                            </div>
                                            <small class="text-muted">
                                                {_("Upgrade imediato. O crédito será abatido nas próximas renovações.")}
                                            </small>
                                        {/if}
                                    </div>
                                {/if}
                            </div>
                        </div>
                    {/each}
                </div>
            {/if}

            <!-- Resumo + botão -->
            {#if selectedPlan && selectedCalculation}
                <div class="row g-3 mt-2">
                    <div class="col-12">
                        <div class="card p-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div>
                                    <h5 class="mb-1">{_("Resumo do upgrade")}</h5>
                                    <p class="text-muted mb-0">
                                        {_("Plano")} <strong>{selectedPlan.name}</strong>
                                        {#if selectedCalculation.amount_due > 0}
                                            — {_("Total a pagar")}
                                            <strong>{formatMoney(selectedCalculation.amount_due, selectedCalculation.price.currency)}</strong>
                                        {:else if selectedCalculation.amount_due === 0}
                                            — {_("Sem cobrança")}
                                        {:else}
                                            — {_("Crédito a favor")}
                                            <strong>{formatMoney(Math.abs(selectedCalculation.amount_due), selectedCalculation.price.currency)}</strong>
                                        {/if}
                                    </p>
                                </div>

                                <div class="d-flex gap-2">
                                    <Link href={route('admin.subscription.index')} class="btn btn-light">
                                        <i class="bi bi-arrow-left me-1"></i>
                                        {_("Voltar")}
                                    </Link>

                                    <button
                                        type="button"
                                        class="btn btn-primary"
                                        onclick={handleUpgrade}
                                        disabled={submitting}
                                    >
                                        {#if submitting}
                                            <span class="spinner-border spinner-border-sm me-1"></span>
                                        {:else}
                                            <i class="bi bi-arrow-up-circle me-1"></i>
                                        {/if}
                                        {_("Confirmar upgrade")}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            {/if}

        {/if}

    </section>
</Layout>

<style>
    .shortcut-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 1.5rem;
        border: 1px solid #d5e3ed;
        border-radius: 16px;
        background: #fff;
        flex-wrap: wrap;
    }

    .shortcut-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: #e8f0f8;
        color: #2e6b8a;
        font-size: 1.4rem;
        flex-shrink: 0;
    }

    .shortcut-content h3 {
        margin: 0 0 0.25rem;
        color: #1f3442;
        font-size: 1.15rem;
        font-weight: 700;
    }

    .shortcut-content p {
        margin: 0;
        color: #63798a;
        font-size: 0.9rem;
    }

    .plan-card {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        height: 100%;
        padding: 1.25rem;
        border: 1px solid #d5e3ed;
        border-radius: 14px;
        background: #fff;
        cursor: pointer;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .plan-card:hover {
        border-color: #6ba3c8;
        box-shadow: 0 4px 16px rgba(31, 52, 66, 0.06);
    }

    .plan-card.selected {
        border-color: #2e6b8a;
        box-shadow: 0 0 0 2px rgba(46, 107, 138, 0.15);
    }

    .plan-card.disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .plan-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .plan-card-header h3 {
        margin: 0;
        color: #1f3442;
        font-size: 1.15rem;
        font-weight: 700;
    }

    .plan-selected {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        background: #e2f3e9;
        color: #216b45;
        font-size: 0.7rem;
        font-weight: 600;
    }

    .plan-price {
        display: flex;
        align-items: baseline;
        gap: 0.35rem;
    }

    .plan-price strong {
        color: #2e6b8a;
        font-size: 1.4rem;
        font-weight: 700;
    }

    .plan-price span {
        color: #63798a;
        font-size: 0.8rem;
    }

    .plan-features {
        list-style: none;
        padding: 0;
        margin: 0;
        display: grid;
        gap: 0.25rem;
    }

    .plan-features li {
        display: flex;
        justify-content: space-between;
        font-size: 0.8rem;
        color: #63798a;
    }

    .plan-features strong {
        color: #1f3442;
    }

    .plan-proration {
        margin-top: auto;
        padding-top: 0.75rem;
        border-top: 1px solid #e8f0f8;
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
    }

    .proration-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.8rem;
        color: #63798a;
    }

    .proration-row strong {
        color: #1f3442;
    }

    .proration-row.total {
        padding-top: 0.35rem;
        border-top: 1px dashed #d5e3ed;
        font-size: 0.9rem;
    }

    .proration-row.total strong {
        color: #2e6b8a;
        font-size: 1rem;
    }

    .text-success {
        color: #216b45 !important;
    }
</style>