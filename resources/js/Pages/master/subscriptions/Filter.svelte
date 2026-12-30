<script>
    import { _ } from "$lib/lang/lang.js";
    import Select from "$components/crud/Select.svelte";
    import SelectPlan from "$components/crud/SelectPlan.svelte";
    import Input from "$components/crud/Input.svelte";
    import Col from "$components/crud/Col.svelte";

    let {
        filters = $bindable({
            company_name: '',
            plan_id: null,
            status: null,
            is_blocked: null,
        })
    } = $props();

    let statusOptions = $state([
        { value: 'pending', label: _("Pendente") },
        { value: 'trialing', label: _("Em teste") },
        { value: 'active', label: _("Ativa") },
        { value: 'past_due', label: _("Em atraso") },
        { value: 'expired', label: _("Expirada") },
        { value: 'canceled', label: _("Cancelada") },
        { value: 'suspended', label: _("Suspensa") },
    ]);

    let blockedOptions = $state([
        { value: true, label: _("Bloqueada") },
        { value: false, label: _("Não bloqueada") },
    ]);
</script>

<div class="d-flex align-items-end gap-3 flex-wrap">

    <div class="filter-item">
        <Col
            classCol="col-md-12"
            classDiv="form-floating mb-3"
            forCol="floatingCompanyName"
            label={_("Empresa")}
        >
            <Input
                type="text"
                class="form-control"
                placeholder={_("Nome da empresa")}
                bind:value={filters.company_name}
            />
        </Col>
    </div>

    <div class="filter-item">
        <Col
            classCol="col-md-12"
            classDiv="form-floating mb-3"
            forCol="floatingPlan"
            label={_("Plano")}
        >
            <SelectPlan
                classSelect="form-control"
                bind:value={filters.plan_id}
                placeholder={_("Selecione um plano")}
                showChevron
                clearable={true}
            />
        </Col>
    </div>

    <div class="filter-item">
        <Col
            classCol="col-md-12"
            classDiv="form-floating mb-3"
            forCol="floatingStatus"
            label={_("Status")}
        >
            <Select
                classSelect="form-control"
                items={statusOptions}
                placeholder={_("Selecione um status")}
                bind:value={filters.status}
                isValid={filters?.status?.value}
                showChevron
                clearable={true}
            />
        </Col>
    </div>

    <div class="filter-item">
        <Col
            classCol="col-md-12"
            classDiv="form-floating mb-3"
            forCol="floatingBlocked"
            label={_("Bloqueio")}
        >
            <Select
                classSelect="form-control"
                items={blockedOptions}
                placeholder={_("Bloqueio")}
                bind:value={filters.is_blocked}
                isValid={filters?.is_blocked?.value}
                showChevron
                clearable={true}
            />
        </Col>
    </div>

</div>

<style>
    .filter-item {
        flex: 1 1 180px;
        min-width: 180px;
        max-width: 100%;
    }

    .filter-item .form-label {
        font-weight: 500;
        margin-bottom: 0.4rem;
    }

    @media (max-width: 576px) {
        .filter-item {
            flex: 1 1 100%;
            min-width: 100%;
        }
    }
</style>