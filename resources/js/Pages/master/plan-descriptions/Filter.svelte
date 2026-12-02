<script>
    import { _ } from "$lib/lang/lang.js";
    import Select from "$components/crud/Select.svelte";
    import SelectPlan from "$components/crud/SelectPlan.svelte";
    import Input from "$components/crud/Input.svelte";
    import Col from "$components/crud/Col.svelte";
    import SelectLanguage from "$components/crud/SelectLanguage.svelte";

    let {
        filters = $bindable({
            id: null,
            name: '',
            is_active: [{ value: '', label: _("Todos") }],
            language: null,
            plan: null,
        })
    } = $props();

    let status = $state([
        { value: true, label: _("Ativo") },
        { value: false, label: _("Inativo") }
    ]);
</script>

<div class="d-flex align-items-end gap-3 flex-wrap">

    <div class="filter-item">
        <Col
            classCol="col-md-12"
            classDiv="form-floating mb-3"
            forCol="floatingInputPlan"
            label={_("Plano")}
        >
            <SelectPlan
                classSelect="form-control"
                bind:value={filters.id}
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
            forCol="floatingInputStatus"
            label={_("Status")}
        >
            <Select
                classSelect="form-control"
                items={status}
                placeholder={_("Selecione um status")}
                bind:value={filters.is_active}
                isValid={filters?.is_active?.value}
                showChevron
                clearable={true}
            />
        </Col>
    </div>
    
    <div class="filter-item">
        <Col
            classCol="col-md-12"
            classDiv="form-floating mb-3"
            forCol="floatingInputLanguage"
            label={_("Insira um idioma")}
        >
            <SelectLanguage
                classSelect="form-control"
                bind:value={filters.language}
                placeholder={_("Selecione um idioma")}
                disabled={false}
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