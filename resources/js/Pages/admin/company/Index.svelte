<script>
    import { _ } from "$lib/lang/lang.js";
    import { router, useForm } from '@inertiajs/svelte';
    import Layout from "$components/landing-admin/Layout.svelte";
    import Col from "$components/crud/Col.svelte";
    import Input from "$components/crud/Input.svelte";
    import Select from "$components/crud/Select.svelte";
    import sweetalert from "$lib/sweet/sweetalert.js";
    import { crud } from "$lib/crud/crud.js";

    let { company = null, countries = [], isOwner = false, isProfileComplete = false, missingFields = [] } = $props();

    let breadcrumb = _("Perfil da empresa");
    let icon = 'bi bi-building';

    let countryOptions = $derived(
        countries.map(c => ({ value: c.id, label: c.name }))
    );

    let cepLoading = $state(false);
    let cepError = $state('');

    let form = useForm({
        name: company?.name ?? '',
        cnpj: company?.cnpj ?? '',
        country_id: company?.country_id
            ? { value: company.country_id, label: countries.find(c => c.id === company.country_id)?.name ?? '' }
            : null,
        website: company?.website ?? '',
        description: company?.description ?? '',
        street: company?.street ?? '',
        number: company?.number ?? '',
        district: company?.district ?? '',
        city: company?.city ?? '',
        state: company?.state ?? '',
        details: company?.details ?? '',
        cep: company?.cep ?? '',
        phone: company?.phone ?? '',
    });

    let hasErrors = $derived(Object.keys(form.errors ?? {}).length > 0);

    async function lookupCep() {
        const raw = (form.cep ?? '').replace(/\D/g, '');

        if (raw.length !== 8) {
            return;
        }

        cepLoading = true;
        cepError = '';

        try {
            const data = await crud.get(route('admin.company.api.cep', raw));

            if (data?.address) {
                form.street = data.address.street ?? form.street;
                form.district = data.address.district ?? form.district;
                form.city = data.address.city ?? form.city;
                form.state = data.address.state ?? form.state;
            }
        } catch (err) {
            cepError = err?.message ?? _('Não foi possível consultar o CEP.');
        } finally {
            cepLoading = false;
        }
    }

    async function submit(event) {
        event.preventDefault();

        if (!isOwner) return;

        form.clearErrors();
        cepError = '';

        const payload = {
            name: form.name,
            cnpj: form.cnpj || null,
            country_id: form.country_id?.value ?? form.country_id ?? null,
            website: form.website || null,
            description: form.description || null,
            street: form.street || null,
            number: form.number || null,
            district: form.district || null,
            city: form.city || null,
            state: form.state || null,
            details: form.details || null,
            cep: form.cep || null,
            phone: form.phone || null,
        };

        form.processing = true;

        try {
            await crud.put(route('company.admin.update'), payload);

            sweetalert(_('Sucesso'), _('Dados da empresa atualizados com sucesso.'), 'success');

            router.reload({ only: ['company', 'isProfileComplete', 'missingFields'] });
        } catch (err) {
            if (err?.errors) {
                form.errors = err.errors;
            } else {
                sweetalert(
                    _('Erro'),
                    err?.message ?? _('Erro ao atualizar os dados da empresa.'),
                    'error'
                );
            }
        } finally {
            form.processing = false;
        }
    }
</script>

<Layout {breadcrumb}>
    <section class="dashboard-section">
        <div class="card p-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                <h5 class="mb-0 d-flex align-items-center gap-2">
                    <div class="shortcut-icon">
                        <i class={icon}></i>
                    </div>
                    {breadcrumb}
                </h5>
            </div>

            {#if !isProfileComplete}
                <div class="alert alert-warning d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle fs-5"></i>
                    <div>
                        <strong>{_("Perfil da empresa incompleto")}</strong>
                        <div class="small mt-1">
                            {_("Preencha os campos obrigatórios para completar o perfil:")}
                            <strong>{missingFields.join(', ')}</strong>
                        </div>
                    </div>
                </div>
            {/if}

            {#if hasErrors}
                <div class="alert alert-danger">
                    <strong>{_("Verifique os campos abaixo:")}</strong>
                    <ul class="mb-0 mt-1">
                        {#each Object.entries(form.errors) as [field, message]}
                            <li>{message}</li>
                        {/each}
                    </ul>
                </div>
            {/if}

            <form onsubmit={submit}>
                <div class="row">
                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyName" label={_("Nome da empresa")}>
                        <Input type="text" class="form-control" id="floatingCompanyName" hasError={form.errors?.name} isValid={form.name} placeholder={_("Nome")} bind:value={form.name} />
                        {#if form.errors?.name}<div class="text-danger small mt-1">{form.errors.name}</div>{/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyCnpj" label={_("CNPJ")}>
                        <Input type="text" class="form-control" id="floatingCompanyCnpj" hasError={form.errors?.cnpj} isValid={form.cnpj} placeholder={_("00.000.000/0000-00")} bind:value={form.cnpj} />
                        {#if form.errors?.cnpj}<div class="text-danger small mt-1">{form.errors.cnpj}</div>{/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyCountry" label={_("País")}>
                        <Select classSelect="form-control" items={countryOptions} placeholder={_("Selecione")} bind:value={form.country_id} isValid={form.country_id?.value} hasError={form.errors?.country_id} showChevron clearable={false} />
                        {#if form.errors?.country_id}<div class="text-danger small mt-1">{form.errors.country_id}</div>{/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyPhone" label={_("Telefone")}>
                        <Input type="text" class="form-control" id="floatingCompanyPhone" hasError={form.errors?.phone} isValid={form.phone} placeholder={_("(00) 00000-0000")} bind:value={form.phone} />
                        {#if form.errors?.phone}<div class="text-danger small mt-1">{form.errors.phone}</div>{/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyCep" label={_("CEP")}>
                        <Input
                            type="text"
                            class="form-control"
                            id="floatingCompanyCep"
                            hasError={form.errors?.cep || !!cepError}
                            isValid={form.cep}
                            placeholder={_("00000-000")}
                            bind:value={form.cep}
                            onkeyup={lookupCep}
                        />
                        {#if form.errors?.cep}
                            <div class="text-danger small mt-1">{form.errors.cep}</div>
                        {/if}
                        {#if cepError}
                            <div class="text-danger small mt-1">{cepError}</div>
                        {/if}
                        {#if cepLoading}
                            <div class="small text-muted mt-1">
                                <span class="spinner-border spinner-border-sm me-1"></span>
                                {_("Consultando CEP...")}
                            </div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyWebsite" label={_("Website")}>
                        <Input type="text" class="form-control" id="floatingCompanyWebsite" hasError={form.errors?.website} isValid={form.website} placeholder={_("https://...")} bind:value={form.website} />
                        {#if form.errors?.website}<div class="text-danger small mt-1">{form.errors.website}</div>{/if}
                    </Col>

                    <Col classCol="col-md-8" classDiv="form-floating mb-3" forCol="floatingCompanyStreet" label={_("Rua")}>
                        <Input type="text" class="form-control" id="floatingCompanyStreet" hasError={form.errors?.street} isValid={form.street} placeholder={_("Rua")} bind:value={form.street} />
                    </Col>

                    <Col classCol="col-md-4" classDiv="form-floating mb-3" forCol="floatingCompanyNumber" label={_("Número")}>
                        <Input type="text" class="form-control" id="floatingCompanyNumber" hasError={form.errors?.number} isValid={form.number} placeholder={_("Nº")} bind:value={form.number} />
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyDistrict" label={_("Bairro")}>
                        <Input type="text" class="form-control" id="floatingCompanyDistrict" hasError={form.errors?.district} isValid={form.district} placeholder={_("Bairro")} bind:value={form.district} />
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyCity" label={_("Cidade")}>
                        <Input type="text" class="form-control" id="floatingCompanyCity" hasError={form.errors?.city} isValid={form.city} placeholder={_("Cidade")} bind:value={form.city} />
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyState" label={_("Estado")}>
                        <Input type="text" class="form-control" id="floatingCompanyState" hasError={form.errors?.state} isValid={form.state} placeholder={_("UF")} bind:value={form.state} />
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingCompanyDetails" label={_("Complemento")}>
                        <Input type="text" class="form-control" id="floatingCompanyDetails" hasError={form.errors?.details} isValid={form.details} placeholder={_("Complemento")} bind:value={form.details} />
                    </Col>

                    <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingCompanyDescription" label={_("Descrição")}>
                        <textarea class="form-control" id="floatingCompanyDescription" style="height: 100px;" bind:value={form.description}></textarea>
                    </Col>
                </div>

                {#if isOwner}
                    <div class="d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary" disabled={form.processing}>
                            {#if form.processing}
                                <span class="spinner-border spinner-border-sm me-1"></span>
                            {:else}
                                <i class="bi bi-save me-1"></i>
                            {/if}
                            {_("Salvar")}
                        </button>
                    </div>
                {:else}
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        {_("Apenas o proprietário pode editar os dados da empresa.")}
                    </div>
                {/if}
            </form>
        </div>
    </section>
</Layout>

<style>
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
</style>