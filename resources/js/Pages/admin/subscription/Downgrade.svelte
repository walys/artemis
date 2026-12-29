<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link, router } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';
    import Layout from "$components/landing-admin/Layout.svelte";
    import StatusBadge from "$components/subscription/StatusBadge.svelte";
    import Alert from "$components/subscription/Alert.svelte";
    import { adminSubscriptionService } from "$lib/services/admin/subscription.service.js";

    let { subscription = null, plans = [] } = $props();

    let breadcrumb = _("Agendar downgrade");
    let icon = 'bi-arrow-down-circle';

    let selectedPlanId = $state(null);
    let submitting = $state(false);
    let actionError = $state('');
    let actionSuccess = $state('');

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

    function priceForPlan(plan) {
        if (!plan.prices || !subscription) return null;
        return plan.prices.find(
            (p) =>
                p.is_active &&
                p.currency === subscription.currency &&
                p.billing_interval === subscription.billing_interval
        ) ?? null;
    }

    // ===== Filtro: só planos mais baratos que o atual =====
    let downgradePlans = $derived.by(() => {
        if (!subscription) return plans;

        return plans.filter((plan) => {
            const price = priceForPlan(plan);
            return price && price.amount < subscription.amount;
        });
    });

    function selectPlan(plan) {
        const price = priceForPlan(plan);
        if (!price) return;

        selectedPlanId = plan.id;
        actionError = '';
        actionSuccess = '';
    }

    let selectedPlan = $derived(
        downgradePlans.find((p) => p.id === selectedPlanId) ?? null
    );

    // Fim do período vigente (pago, teste ou cortesia) — P2
    let scheduledDate = $derived.by(() => {
        if (!subscription) return null;

        const candidates = [
            subscription.current_period_end,
            subscription.trial_ends_at,
            subscription.courtesy_ends_at,
        ].filter(Boolean);

        if (candidates.length === 0) {
            return null;
        }

        // Pega a data mais distante (fim do período vigente)
        return candidates.sort().pop();
    });

    async function handleDowngrade() {
        if (!selectedPlanId || submitting) return;

        submitting = true;
        actionError = '';
        actionSuccess = '';

        try {
            const response = await adminSubscriptionService.downgrade({
                plan_id: selectedPlanId,
            });

            actionSuccess = response.message ?? _('Downgrade agendado com sucesso.');

            setTimeout(() => {
                router.visit(route('admin.subscription.index'));
            }, 1500);
        } catch (err) {
            actionError = err?.response?.data?.message ?? _('Erro ao agendar downgrade.');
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
                        <h3>{_("Agendar downgrade")}</h3>
                        <p>{_("Escolha o plano para o qual deseja fazer downgrade. A alteração será aplicada no fim do período vigente.")}</p>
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
                        <p class="text-muted mb-0">{_("Não é possível agendar downgrade sem uma assinatura ativa.")}</p>
                    </div>
                </div>
            </div>
        {:else}

            <!-- Aviso de agendamento -->
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <Alert
                        type="info"
                        message={scheduledDate
                            ? `${_('O downgrade será agendado para o fim do período vigente')} (${formatDate(scheduledDate)}). ${_('Até lá, você mantém os recursos do plano atual.')}`
                            : _('O downgrade será agendado para o fim do período vigente. Até lá, você mantém os recursos do plano atual.')}
                    />
                </div>
            </div>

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

                        {#if scheduledDate}
                            <div class="mt-2 text-muted small">
                                {_("Período vigente até")} <strong>{formatDate(scheduledDate)}</strong>
                            </div>
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Lista de planos (só mais baratos que o atual) -->
            {#if downgradePlans.length === 0}
                <div class="row g-3 mt-2">
                    <div class="col-12">
                        <div class="card p-4 text-center">
                            <i class="bi bi-check-circle fs-1 text-success mb-2"></i>
                            <h5>{_("Você já está no plano mais básico")}</h5>
                            <p class="text-muted mb-0">{_("Não há planos inferiores disponíveis para downgrade.")}</p>
                        </div>
                    </div>
                </div>
            {:else}
                <div class="row g-3 mt-2">
                    {#each downgradePlans as plan (plan.id)}
                        {@const price = priceForPlan(plan)}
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
                            </div>
                        </div>
                    {/each}
                </div>
            {/if}

            <!-- Resumo + botão -->
            {#if selectedPlan}
                <div class="row g-3 mt-2">
                    <div class="col-12">
                        <div class="card p-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div>
                                    <h5 class="mb-1">{_("Resumo do downgrade")}</h5>
                                    <p class="text-muted mb-0">
                                        {_("Novo plano")}: <strong>{selectedPlan.name}</strong>
                                        {#if scheduledDate}
                                            — {_("aplicado em")} <strong>{formatDate(scheduledDate)}</strong>
                                        {/if}
                                    </p>
                                    <p class="text-muted mb-0 small">
                                        {_("Dados e registros acima do novo limite serão preservados. Novos cadastros que aumentem o consumo serão bloqueados até o próximo ciclo.")}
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
                                        onclick={handleDowngrade}
                                        disabled={submitting}
                                    >
                                        {#if submitting}
                                            <span class="spinner-border spinner-border-sm me-1"></span>
                                        {:else}
                                            <i class="bi bi-calendar-check me-1"></i>
                                        {/if}
                                        {_("Agendar downgrade")}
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
</style>