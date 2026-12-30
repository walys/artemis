<script>
    import { _ } from "$lib/lang/lang.js";
    import { route } from 'ziggy-js';
    import { router } from '@inertiajs/svelte';
    import { crud } from "$lib/crud/crud.js";
    import Col from "$components/crud/Col.svelte";
    import Input from "$components/crud/Input.svelte";
    import Select from "$components/crud/Select.svelte";
    import SelectPlan from "$components/crud/SelectPlan.svelte";
    import sweetalert from "$lib/sweet/sweetalert.js";
    import { masterSubscriptionService } from "$lib/services/master/subscription.service.js";
    import StatusBadge from "$components/subscription/StatusBadge.svelte";

    let {
        showModal = $bindable(false),
        icon = $bindable('bi bi-lightning-charge'),
        id = null,
        onClosed = () => {}
    } = $props();

    let errors = $state({});
    let subscription = $state(null);
    let payments = $state([]);
    let loading = $state(false);
    let loadedId = $state(null);

    // Sub-modais
    let courtesyOpen = $state(false);
    let courtesyForm = $state({
        days: 30,
        indefinite: { value: false, label: _('Com prazo') },
        justification: '',
    });

    let suspendOpen = $state(false);
    let suspendForm = $state({
        justification: '',
    });

    let unsuspendOpen = $state(false);
    let unsuspendForm = $state({
        justification: '',
    });

    let confirmPaymentOpen = $state(false);
    let confirmPaymentId = $state(null);
    let confirmPaymentForm = $state({
        justification: '',
    });

    let swapOpen = $state(false);
    let swapForm = $state({
        plan_id: null,
        plan: null,
        billing_interval: null,
        justification: '',
    });

    // Personalização de plano (novo)
    let customizeOpen = $state(false);
    let customizeForm = $state({
        amount: null,
        max_exams: null,
        max_laboratories: null,
        max_users: null,
        max_branches: null,
        reports: null,
        financial_management: null,
        custom_branding: null,
        data_export: null,
        justification: '',
    });

    let periodicity = $state([
        { value: 'monthly', label: _("Mensal") },
        { value: 'yearly', label: _("Anual") }
    ]);

    let booleanOptions = $state([
        { value: true, label: _("Incluído") },
        { value: false, label: _("Não incluído") },
    ]);

    $effect(() => {
        if (showModal && id && loadedId !== id) {
            loadedId = id;
            loadSubscription();
        }
        if (!showModal) {
            loadedId = null;
        }
    });

    // Preenche o swapForm quando o sub-modal de troca abre
    $effect(() => {
        if (swapOpen && subscription) {
            const current = subscription;
            swapForm.plan_id = current.plan_id;
            swapForm.plan = current.plan ? {
                value: current.plan.id,
                label: current.plan.name,
            } : null;
            swapForm.billing_interval = current.billing_interval
                ? {
                    value: current.billing_interval,
                    label: current.billing_interval === 'yearly' ? _('Anual') : _('Mensal'),
                }
                : null;
            swapForm.justification = '';
        }
    });

    // Preenche o customizeForm quando o sub-modal de personalização abre
    $effect(() => {
        if (customizeOpen && subscription) {
            const current = subscription;
            customizeForm.amount = current.amount;
            customizeForm.max_exams = current.max_exams ?? null;
            customizeForm.max_laboratories = current.max_laboratories ?? null;
            customizeForm.max_users = current.max_users ?? null;
            customizeForm.max_branches = current.max_branches ?? null;
            customizeForm.reports = { value: !!current.reports, label: current.reports ? _('Incluído') : _('Não incluído') };
            customizeForm.financial_management = { value: !!current.financial_management, label: current.financial_management ? _('Incluído') : _('Não incluído') };
            customizeForm.custom_branding = { value: !!current.custom_branding, label: current.custom_branding ? _('Incluído') : _('Não incluído') };
            customizeForm.data_export = { value: !!current.data_export, label: current.data_export ? _('Incluído') : _('Não incluído') };
            customizeForm.justification = '';
        }
    });

    // Preenche o courtesyForm quando o sub-modal de cortesia abre
    $effect(() => {
        if (courtesyOpen && subscription) {
            const current = subscription;
            const hasCourtesy = current.courtesy_granted_by !== null || current.courtesy_ends_at !== null;
            const isIndefinite = hasCourtesy
                && current.courtesy_granted_by !== null
                && current.courtesy_ends_at === null;

            courtesyForm.indefinite = isIndefinite
                ? { value: true, label: _('Indeterminada') }
                : { value: false, label: _('Com prazo') };

            if (hasCourtesy && current.courtesy_ends_at) {
                const end = new Date(current.courtesy_ends_at);
                const now = new Date();
                const diff = Math.ceil((end.getTime() - now.getTime()) / (1000 * 60 * 60 * 24));
                courtesyForm.days = diff > 0 ? diff : 30;
            } else {
                courtesyForm.days = 30;
            }

            courtesyForm.justification = current.courtesy_reason ?? '';
        }
    });

    async function loadSubscription() {
        loading = true;
        try {
            const data = await crud.get(`/api/master/subscriptions/${id}`);
            subscription = data.subscription;
            payments = data.payments ?? [];
        } catch (err) {
            console.error('Erro ao carregar assinatura:', err);
        } finally {
            loading = false;
        }
    }

    function resetForm() {
        errors = {};
        courtesyForm = { days: 30, indefinite: false, justification: '' };
        suspendForm = { justification: '' };
        unsuspendForm = { justification: '' };
        confirmPaymentForm = { justification: '' };
        swapForm = { plan_id: null, plan: null, billing_interval: null, justification: '' };
        customizeForm = {
            amount: null, max_exams: null, max_laboratories: null, max_users: null, max_branches: null,
            reports: null, financial_management: null, custom_branding: null, data_export: null,
            justification: '',
        };
    }

    function closeModal() {
        showModal = false;
        subscription = null;
        payments = [];
        loadedId = null;
        courtesyOpen = false;
        suspendOpen = false;
        unsuspendOpen = false;
        confirmPaymentOpen = false;
        swapOpen = false;
        customizeOpen = false;
        resetForm();
        onClosed();
    }

    function handleSuccess(response) {}

    function formatMoney(amount, currency = 'BRL') {
        if (amount === null || amount === undefined) return '-';
        return new Intl.NumberFormat('pt-BR', { style: 'currency', currency }).format(amount / 100);
    }

    function formatDate(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleDateString('pt-BR');
    }

    // ===== Ações =====

    async function handleGrantCourtesy() {
        if (!subscription) return;
        errors = {};
        try {
            const payload = { justification: courtesyForm.justification };
            if (!courtesyForm.indefinite?.value) {
                payload.days = courtesyForm.days;
            }
            const response = await masterSubscriptionService.grantCourtesy(subscription.id, payload);
            sweetalert(_('Sucesso'), response.message ?? _('Cortesia concedida.'), 'success');
            courtesyOpen = false;
            await loadSubscription();
            handleSuccess(response);
            onClosed();
        } catch (err) {
            if (err?.errors) errors = err.errors;
            sweetalert(_('Erro'), err?.message ?? _('Erro ao conceder cortesia.'), 'error');
        }
    }

    async function handleSuspend() {
        if (!subscription) return;
        errors = {};
        try {
            const response = await masterSubscriptionService.suspend(subscription.id, { justification: suspendForm.justification });
            sweetalert(_('Sucesso'), response.message ?? _('Assinatura suspensa.'), 'success');
            suspendOpen = false;
            await loadSubscription();
            handleSuccess(response);
            onClosed();
        } catch (err) {
            if (err?.errors) errors = err.errors;
            sweetalert(_('Erro'), err?.message ?? _('Erro ao suspender.'), 'error');
        }
    }

    async function handleUnsuspend() {
        if (!subscription) return;
        errors = {};
        try {
            const response = await masterSubscriptionService.unsuspend(subscription.id, { justification: unsuspendForm.justification });
            sweetalert(_('Sucesso'), response.message ?? _('Assinatura reativada.'), 'success');
            unsuspendOpen = false;
            await loadSubscription();
            handleSuccess(response);
            onClosed();
        } catch (err) {
            if (err?.errors) errors = err.errors;
            sweetalert(_('Erro'), err?.message ?? _('Erro ao reativar.'), 'error');
        }
    }

    function openConfirmPayment(paymentId) {
        confirmPaymentId = paymentId;
        confirmPaymentForm = { justification: '' };
        confirmPaymentOpen = true;
    }

    async function handleConfirmPayment() {
        if (!subscription || !confirmPaymentId) return;
        errors = {};
        try {
            const response = await masterSubscriptionService.confirmPayment(subscription.id, confirmPaymentId, { justification: confirmPaymentForm.justification });
            sweetalert(_('Sucesso'), response.message ?? _('Pagamento confirmado.'), 'success');
            confirmPaymentOpen = false;
            confirmPaymentId = null;
            await loadSubscription();
            handleSuccess(response);
            onClosed();
        } catch (err) {
            if (err?.errors) errors = err.errors;
            sweetalert(_('Erro'), err?.message ?? _('Erro ao confirmar pagamento.'), 'error');
        }
    }

    async function handleSwap() {
        if (!subscription) return;
        errors = {};
        try {
            const payload = {
                plan_id: swapForm.plan?.value ?? swapForm.plan_id,
                billing_interval: swapForm.billing_interval?.value ?? swapForm.billing_interval ?? null,
                justification: swapForm.justification,
            };

            const response = await masterSubscriptionService.swap(subscription.id, payload);

            sweetalert(_('Sucesso'), response.message ?? _('Assinatura trocada.'), 'success');

            swapOpen = false;

            const newId = response.subscription?.id ?? response.subscription_id ?? null;
            console.log('handleSwap: newId =', newId);

            if (newId) {
                router.visit(route('master.subscriptions.show', newId), { replace: true });
            } else {
                await loadSubscription();
                onClosed();
            }
        } catch (err) {
            if (err?.errors) errors = err.errors;
            sweetalert(_('Erro'), err?.message ?? _('Erro ao trocar assinatura.'), 'error');
        }
    }

    async function handleCustomize() {
        if (!subscription) return;
        errors = {};
        try {
            const payload = {
                amount: customizeForm.amount,
                max_exams: customizeForm.max_exams,
                max_laboratories: customizeForm.max_laboratories,
                max_users: customizeForm.max_users,
                max_branches: customizeForm.max_branches,
                reports: customizeForm.reports?.value ?? customizeForm.reports,
                financial_management: customizeForm.financial_management?.value ?? customizeForm.financial_management,
                custom_branding: customizeForm.custom_branding?.value ?? customizeForm.custom_branding,
                data_export: customizeForm.data_export?.value ?? customizeForm.data_export,
                justification: customizeForm.justification,
            };

            const response = await masterSubscriptionService.customize(subscription.id, payload);

            sweetalert(_('Sucesso'), response.message ?? _('Assinatura personalizada.'), 'success');

            customizeOpen = false;

            router.reload({ only: ['subscription', 'payments', 'history'] });
        } catch (err) {
            if (err?.errors) errors = err.errors;
            sweetalert(_('Erro'), err?.message ?? _('Erro ao personalizar assinatura.'), 'error');
        }
    }

    let canGrantCourtesy = $derived(subscription && ['active', 'trialing', 'past_due', 'pending', 'expired', 'suspended', 'canceled'].includes(subscription.status));
    let canSuspend = $derived(subscription && ['active', 'trialing', 'past_due'].includes(subscription.status));
    let canUnsuspend = $derived(subscription && subscription.status === 'suspended');
    let canSwap = $derived(subscription && !['expired', 'canceled'].includes(subscription.status));
    let canCustomize = $derived(subscription && ['active', 'trialing', 'past_due', 'pending'].includes(subscription.status));
</script>

<div
    class="modal modal-lg {showModal ? 'show d-block' : ''}"
    tabindex="-1"
    style="background: rgba(0,0,0,0.5);"
    role="dialog"
    aria-modal="true"
>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">
                    <i class={icon}></i>
                    {_("Ações da assinatura")} {#if subscription}#{subscription.id}{/if}
                </h5>

                <button type="button" class="btn-close" aria-label="Close" onclick={closeModal}></button>
            </div>

            <div class="modal-body">
                {#if loading}
                    <div class="text-center py-4">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        {_("Carregando...")}
                    </div>
                {:else if !subscription}
                    <div class="text-center text-muted py-4">
                        {_("Assinatura não encontrada.")}
                    </div>
                {:else}
                    <!-- Dados -->
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="info-item">
                                <span class="info-label">{_("Empresa")}</span>
                                <strong class="info-value">{subscription.company?.name ?? '-'}</strong>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="info-item">
                                <span class="info-label">{_("Plano")}</span>
                                <strong class="info-value">{subscription.plan?.name ?? '-'}</strong>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="info-item">
                                <span class="info-label">{_("Status")}</span>
                                <StatusBadge status={subscription.status} size="sm" />
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="info-item">
                                <span class="info-label">{_("Valor")}</span>
                                <strong class="info-value">
                                    {formatMoney(subscription.amount, subscription.currency)}
                                    {subscription.billing_interval === 'yearly' ? _('por ano') : _('por mês')}
                                </strong>
                            </div>
                        </div>
                    </div>

                    <!-- Pagamentos -->
                    <hr class="my-4" />
                    <h6 class="mb-3">{_("Pagamentos")}</h6>

                    {#if payments.length === 0}
                        <div class="text-muted text-center py-2">{_("Nenhum pagamento registrado.")}</div>
                    {:else}
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>{_("Data")}</th>
                                        <th>{_("Valor")}</th>
                                        <th>{_("Status")}</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {#each payments as p (p.id)}
                                        <tr>
                                            <td>{formatDate(p.due_at)}</td>
                                            <td>{formatMoney(p.amount, p.currency)}</td>
                                            <td>{p.status}</td>
                                            <td class="text-end">
                                                {#if p.status === 'pending'}
                                                    <button type="button" class="btn btn-sm btn-success" onclick={() => openConfirmPayment(p.id)}>
                                                        <i class="bi bi-check-circle me-1"></i>
                                                        {_("Confirmar")}
                                                    </button>
                                                {/if}
                                            </td>
                                        </tr>
                                    {/each}
                                </tbody>
                            </table>
                        </div>
                    {/if}

                    <!-- Ações -->
                    <hr class="my-4" />
                    <h6 class="mb-3">{_("Ações")}</h6>

                    <div class="d-flex gap-2 flex-wrap">
                        {#if canGrantCourtesy}
                            <button type="button" class="btn btn-primary btn-sm" onclick={() => courtesyOpen = true}>
                                <i class="bi bi-gift me-1"></i>
                                {_("Conceder cortesia")}
                            </button>
                        {/if}

                        {#if canSuspend}
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick={() => suspendOpen = true}>
                                <i class="bi bi-pause-circle me-1"></i>
                                {_("Suspender")}
                            </button>
                        {/if}

                        {#if canUnsuspend}
                            <button type="button" class="btn btn-outline-success btn-sm" onclick={() => unsuspendOpen = true}>
                                <i class="bi bi-play-circle me-1"></i>
                                {_("Reativar")}
                            </button>
                        {/if}

                        {#if canSwap}
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick={() => swapOpen = true}>
                                <i class="bi bi-arrow-left-right me-1"></i>
                                {_("Trocar assinatura")}
                            </button>
                        {/if}

                        {#if canCustomize}
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick={() => customizeOpen = true}>
                                <i class="bi bi-sliders me-1"></i>
                                {_("Assinatura personalizada")}
                            </button>
                        {/if}
                    </div>
                {/if}
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick={closeModal}>
                    {_("Fechar")}
                </button>
            </div>

        </div>
    </div>
</div>

<!-- Sub-modal: cortesia -->
<div
    class="modal {courtesyOpen ? 'show d-block' : ''}"
    tabindex="-1"
    style="{courtesyOpen ? 'background: rgba(0,0,0,0.5);' : 'display: none;'}"
    role="dialog"
    aria-modal="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{_("Conceder cortesia")}</h5>
                <button type="button" class="btn-close" onclick={() => courtesyOpen = false}></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingCourtesyIndefinite" label={_("Cortesia indeterminada")}>
                        <Select
                            classSelect="form-control"
                            items={[
                                { value: false, label: _("Com prazo") },
                                { value: true, label: _("Indeterminada") },
                            ]}
                            placeholder={_("Selecione")}
                            bind:value={courtesyForm.indefinite}
                            isValid={courtesyForm.indefinite?.value !== undefined}
                            showChevron
                            clearable={false}
                        />
                    </Col>

                    {#if !courtesyForm.indefinite?.value}
                        <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingCourtesyDays" label={_("Dias")}>
                            <Input
                                type="number"
                                class="form-control"
                                id="floatingCourtesyDays"
                                hasError={errors?.days}
                                isValid={courtesyForm.days}
                                placeholder={_("Dias")}
                                bind:value={courtesyForm.days}
                            />
                            {#if errors.days}
                                <div class="text-danger small mt-1">{errors.days[0]}</div>
                            {/if}
                        </Col>
                    {/if}

                    <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingCourtesyJustification" label={_("Justificativa")}>
                        <textarea
                            class="form-control"
                            id="floatingCourtesyJustification"
                            style="height: 100px;"
                            bind:value={courtesyForm.justification}
                        ></textarea>
                        {#if errors.justification}
                            <div class="text-danger small mt-1">{errors.justification[0]}</div>
                        {/if}
                    </Col>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick={() => courtesyOpen = false}>{_("Cancelar")}</button>
                <button type="button" class="btn btn-primary" onclick={handleGrantCourtesy}>{_("Conceder")}</button>
            </div>
        </div>
    </div>
</div>

<!-- Sub-modal: suspender -->
<div
    class="modal {suspendOpen ? 'show d-block' : ''}"
    tabindex="-1"
    style="{suspendOpen ? 'background: rgba(0,0,0,0.5);' : 'display: none;'}"
    role="dialog"
    aria-modal="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{_("Suspender assinatura")}</h5>
                <button type="button" class="btn-close" onclick={() => suspendOpen = false}></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingSuspendJustification" label={_("Justificativa")}>
                        <textarea
                            class="form-control"
                            id="floatingSuspendJustification"
                            style="height: 100px;"
                            bind:value={suspendForm.justification}
                        ></textarea>
                        {#if errors.justification}
                            <div class="text-danger small mt-1">{errors.justification[0]}</div>
                        {/if}
                    </Col>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick={() => suspendOpen = false}>{_("Cancelar")}</button>
                <button type="button" class="btn btn-danger" onclick={handleSuspend}>{_("Suspender")}</button>
            </div>
        </div>
    </div>
</div>

<!-- Sub-modal: reativar -->
<div
    class="modal {unsuspendOpen ? 'show d-block' : ''}"
    tabindex="-1"
    style="{unsuspendOpen ? 'background: rgba(0,0,0,0.5);' : 'display: none;'}"
    role="dialog"
    aria-modal="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{_("Reativar assinatura")}</h5>
                <button type="button" class="btn-close" onclick={() => unsuspendOpen = false}></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingUnsuspendJustification" label={_("Justificativa")}>
                        <textarea
                            class="form-control"
                            id="floatingUnsuspendJustification"
                            style="height: 100px;"
                            bind:value={unsuspendForm.justification}
                        ></textarea>
                        {#if errors.justification}
                            <div class="text-danger small mt-1">{errors.justification[0]}</div>
                        {/if}
                    </Col>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick={() => unsuspendOpen = false}>{_("Cancelar")}</button>
                <button type="button" class="btn btn-success" onclick={handleUnsuspend}>{_("Reativar")}</button>
            </div>
        </div>
    </div>
</div>

<!-- Sub-modal: confirmar pagamento -->
<div
    class="modal {confirmPaymentOpen ? 'show d-block' : ''}"
    tabindex="-1"
    style="{confirmPaymentOpen ? 'background: rgba(0,0,0,0.5);' : 'display: none;'}"
    role="dialog"
    aria-modal="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{_("Confirmar pagamento")}</h5>
                <button type="button" class="btn-close" onclick={() => confirmPaymentOpen = false}></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingConfirmPaymentJustification" label={_("Justificativa (opcional)")}>
                        <textarea
                            class="form-control"
                            id="floatingConfirmPaymentJustification"
                            style="height: 100px;"
                            bind:value={confirmPaymentForm.justification}
                        ></textarea>
                        {#if errors.justification}
                            <div class="text-danger small mt-1">{errors.justification[0]}</div>
                        {/if}
                    </Col>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick={() => confirmPaymentOpen = false}>{_("Cancelar")}</button>
                <button type="button" class="btn btn-success" onclick={handleConfirmPayment}>{_("Confirmar")}</button>
            </div>
        </div>
    </div>
</div>

<!-- Sub-modal: trocar assinatura -->
<div
    class="modal {swapOpen ? 'show d-block' : ''}"
    tabindex="-1"
    style="{swapOpen ? 'background: rgba(0,0,0,0.5);' : 'display: none;'}"
    role="dialog"
    aria-modal="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{_("Trocar assinatura")}</h5>
                <button type="button" class="btn-close" onclick={() => swapOpen = false}></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingSwapPlan" label={_("Plano")}>
                        <SelectPlan
                            classSelect="form-control"
                            hasError={errors?.plan_id}
                            isValid={swapForm.plan?.value}
                            bind:value={swapForm.plan}
                            placeholder={_("Selecione um plano")}
                            showChevron
                            clearable={false}
                        />
                        {#if errors.plan_id}
                            <div class="text-danger small mt-1">{errors.plan_id[0]}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingSwapBillingInterval" label={_("Periodicidade")}>
                        <Select
                            classSelect="form-control"
                            items={periodicity}
                            placeholder={_("Selecione")}
                            bind:value={swapForm.billing_interval}
                            isValid={swapForm.billing_interval?.value}
                            hasError={errors?.billing_interval}
                            showChevron
                            clearable={false}
                        />
                        {#if errors.billing_interval}
                            <div class="text-danger small mt-1">{errors.billing_interval[0]}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingSwapJustification" label={_("Justificativa")}>
                        <textarea
                            class="form-control"
                            id="floatingSwapJustification"
                            style="height: 100px;"
                            bind:value={swapForm.justification}
                        ></textarea>
                        {#if errors.justification}
                            <div class="text-danger small mt-1">{errors.justification[0]}</div>
                        {/if}
                    </Col>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick={() => swapOpen = false}>{_("Cancelar")}</button>
                <button type="button" class="btn btn-primary" onclick={handleSwap}>{_("Trocar")}</button>
            </div>
        </div>
    </div>
</div>

<!-- Sub-modal: personalização de plano -->
<div
    class="modal {customizeOpen ? 'show d-block' : ''}"
    tabindex="-1"
    style="{customizeOpen ? 'background: rgba(0,0,0,0.5);' : 'display: none;'}"
    role="dialog"
    aria-modal="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{_("Assinatura personalizada")}</h5>
                <button type="button" class="btn-close" onclick={() => customizeOpen = false}></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeAmount" label={_("Valor da assinatura")}>
                        <Input
                            type="money"
                            class="form-control"
                            id="floatingCustomizeAmount"
                            hasError={errors?.amount}
                            isValid={customizeForm.amount}
                            placeholder={_("Digite o valor")}
                            bind:value={customizeForm.amount}
                        />
                        {#if errors.amount}
                            <div class="text-danger small mt-1">{errors.amount[0]}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeMaxExams" label={_("Exames/mês")}>
                        <Input
                            type="number"
                            class="form-control"
                            id="floatingCustomizeMaxExams"
                            hasError={errors?.max_exams}
                            isValid={customizeForm.max_exams}
                            placeholder={_("Exames/mês")}
                            bind:value={customizeForm.max_exams}
                        />
                        {#if errors.max_exams}
                            <div class="text-danger small mt-1">{errors.max_exams[0]}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeMaxLaboratories" label={_("Laboratórios")}>
                        <Input
                            type="number"
                            class="form-control"
                            id="floatingCustomizeMaxLaboratories"
                            hasError={errors?.max_laboratories}
                            isValid={customizeForm.max_laboratories}
                            placeholder={_("Laboratórios")}
                            bind:value={customizeForm.max_laboratories}
                        />
                        {#if errors.max_laboratories}
                            <div class="text-danger small mt-1">{errors.max_laboratories[0]}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeMaxUsers" label={_("Usuários")}>
                        <Input
                            type="number"
                            class="form-control"
                            id="floatingCustomizeMaxUsers"
                            hasError={errors?.max_users}
                            isValid={customizeForm.max_users}
                            placeholder={_("Usuários")}
                            bind:value={customizeForm.max_users}
                        />
                        {#if errors.max_users}
                            <div class="text-danger small mt-1">{errors.max_users[0]}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeMaxBranches" label={_("Filiais")}>
                        <Input
                            type="number"
                            class="form-control"
                            id="floatingCustomizeMaxBranches"
                            hasError={errors?.max_branches}
                            isValid={customizeForm.max_branches}
                            placeholder={_("Filiais")}
                            bind:value={customizeForm.max_branches}
                        />
                        {#if errors.max_branches}
                            <div class="text-danger small mt-1">{errors.max_branches[0]}</div>
                        {/if}
                    </Col>

                    <div class="col-12">
                        <hr class="my-2" />
                        <h6 class="mb-3">{_("Funcionalidades")}</h6>
                    </div>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeReports" label={_("Relatórios")}>
                        <Select
                            classSelect="form-control"
                            items={booleanOptions}
                            placeholder={_("Selecione")}
                            bind:value={customizeForm.reports}
                            isValid={customizeForm.reports?.value}
                            hasError={errors?.reports}
                            showChevron
                            clearable={false}
                        />
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeFinancial" label={_("Gestão financeira")}>
                        <Select
                            classSelect="form-control"
                            items={booleanOptions}
                            placeholder={_("Selecione")}
                            bind:value={customizeForm.financial_management}
                            isValid={customizeForm.financial_management?.value}
                            hasError={errors?.financial_management}
                            showChevron
                            clearable={false}
                        />
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeBranding" label={_("Identidade visual personalizada")}>
                        <Select
                            classSelect="form-control"
                            items={booleanOptions}
                            placeholder={_("Selecione")}
                            bind:value={customizeForm.custom_branding}
                            isValid={customizeForm.custom_branding?.value}
                            hasError={errors?.custom_branding}
                            showChevron
                            clearable={false}
                        />
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCustomizeDataExport" label={_("Exportação de dados")}>
                        <Select
                            classSelect="form-control"
                            items={booleanOptions}
                            placeholder={_("Selecione")}
                            bind:value={customizeForm.data_export}
                            isValid={customizeForm.data_export?.value}
                            hasError={errors?.data_export}
                            showChevron
                            clearable={false}
                        />
                    </Col>

                    <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingCustomizeJustification" label={_("Justificativa")}>
                        <textarea
                            class="form-control"
                            id="floatingCustomizeJustification"
                            style="height: 100px;"
                            bind:value={customizeForm.justification}
                        ></textarea>
                        {#if errors.justification}
                            <div class="text-danger small mt-1">{errors.justification[0]}</div>
                        {/if}
                    </Col>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick={() => customizeOpen = false}>{_("Cancelar")}</button>
                <button type="button" class="btn btn-primary" onclick={handleCustomize}>{_("Salvar")}</button>
            </div>
        </div>
    </div>
</div>

<style>
    .info-item {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }

    .info-label {
        font-size: 0.75rem;
        color: #63798a;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 600;
    }

    .info-value {
        font-size: 1rem;
        color: #1f3442;
    }
</style>