<script>
    import { _ } from "$lib/lang/lang.js";
    import { router, useForm } from '@inertiajs/svelte';
    import Layout from "$components/landing-master/Layout.svelte";
    import Col from "$components/crud/Col.svelte";
    import Input from "$components/crud/Input.svelte";
    import Select from "$components/crud/Select.svelte";
    import sweetalert from "$lib/sweet/sweetalert.js";
    import { crud } from "$lib/crud/crud.js";

    let { profile = null } = $props();

    let breadcrumb = _("Meu perfil");
    let icon = 'bi bi-person-circle';

    // Form de perfil
    let form = useForm({
        name: profile?.name ?? '',
        email: profile?.email ?? '',
        language: profile?.language ? { value: profile.language, label: profile.language === 'en-US' ? _('Inglês') : profile.language === 'es-ES' ? _('Espanhol') : _('Português') } : null,
        theme: profile?.theme ? { value: profile.theme, label: profile.theme === 'dark' ? _('Escuro') : _('Claro') } : null,
        notifications: { value: !!profile?.notifications, label: profile?.notifications ? _('Ativo') : _('Inativo') },
    });

    let languageOptions = $state([
        { value: 'pt-BR', label: _("Português") },
        { value: 'en-US', label: _("Inglês") },
        { value: 'es-ES', label: _("Espanhol") },
    ]);

    let themeOptions = $state([
        { value: 'light', label: _("Claro") },
        { value: 'dark', label: _("Escuro") },
    ]);

    let notificationOptions = $state([
        { value: true, label: _("Ativo") },
        { value: false, label: _("Inativo") },
    ]);

    // Modal de senha
    let passwordOpen = $state(false);
    let passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function openPassword() {
        passwordForm.reset();
        passwordForm.clearErrors();
        passwordOpen = true;
    }

    function closePassword() {
        passwordOpen = false;
        passwordForm.reset();
        passwordForm.clearErrors();
    }

    async function submitProfile(event) {
        event.preventDefault();

        form.clearErrors();

        const payload = {
            name: form.name,
            email: form.email,
            language: form.language?.value,
            theme: form.theme?.value,
            notifications: form.notifications?.value,
        };

        form.processing = true;

        try {
            await crud.put(route('master.profile.api.update'), payload);

            sweetalert(_('Sucesso'), _('Perfil atualizado com sucesso.'), 'success');

            router.reload({ only: ['profile'] });
        } catch (err) {
            if (err?.errors) {
                form.errors = err.errors;
            } else {
                sweetalert(_('Erro'), err?.message ?? _('Erro ao atualizar o perfil.'), 'error');
            }
        } finally {
            form.processing = false;
        }
    }

    async function submitPassword(event) {
        event.preventDefault();

        passwordForm.clearErrors();

        const payload = {
            current_password: passwordForm.current_password,
            password: passwordForm.password,
            password_confirmation: passwordForm.password_confirmation,
        };

        passwordForm.processing = true;

        try {
            await crud.put(route('master.profile.api.password'), payload);

            sweetalert(_('Sucesso'), _('Senha atualizada com sucesso.'), 'success');

            closePassword();
        } catch (err) {
            if (err?.errors) {
                passwordForm.errors = err.errors;
            } else {
                sweetalert(_('Erro'), err?.message ?? _('Erro ao atualizar a senha.'), 'error');
            }
        } finally {
            passwordForm.processing = false;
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

                <button type="button" class="btn btn-outline-danger" onclick={openPassword}>
                    <i class="bi bi-key me-1"></i>
                    {_("Alterar senha")}
                </button>
            </div>

            <form onsubmit={submitProfile}>
                <div class="row">
                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingProfileName" label={_("Nome")}>
                        <Input
                            type="text"
                            class="form-control"
                            id="floatingProfileName"
                            hasError={form.errors?.name}
                            isValid={form.name}
                            placeholder={_("Nome")}
                            bind:value={form.name}
                        />
                        {#if form.errors?.name}
                            <div class="text-danger small mt-1">{form.errors.name}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingProfileEmail" label={_("E-mail")}>
                        <Input
                            type="email"
                            class="form-control"
                            id="floatingProfileEmail"
                            hasError={form.errors?.email}
                            isValid={form.email}
                            placeholder={_("seu@email.com")}
                            bind:value={form.email}
                        />
                        {#if form.errors?.email}
                            <div class="text-danger small mt-1">{form.errors.email}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-4" classDiv="form-floating mb-3" forCol="floatingProfileLanguage" label={_("Idioma")}>
                        <Select
                            classSelect="form-control"
                            items={languageOptions}
                            placeholder={_("Selecione")}
                            bind:value={form.language}
                            isValid={form.language?.value}
                            hasError={form.errors?.language}
                            showChevron
                            clearable={false}
                        />
                        {#if form.errors?.language}
                            <div class="text-danger small mt-1">{form.errors.language}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-4" classDiv="form-floating mb-3" forCol="floatingProfileTheme" label={_("Tema")}>
                        <Select
                            classSelect="form-control"
                            items={themeOptions}
                            placeholder={_("Selecione")}
                            bind:value={form.theme}
                            isValid={form.theme?.value}
                            hasError={form.errors?.theme}
                            showChevron
                            clearable={false}
                        />
                        {#if form.errors?.theme}
                            <div class="text-danger small mt-1">{form.errors.theme}</div>
                        {/if}
                    </Col>

                    <Col classCol="col-md-4" classDiv="form-floating mb-3" forCol="floatingProfileNotifications" label={_("Notificações")}>
                        <Select
                            classSelect="form-control"
                            items={notificationOptions}
                            placeholder={_("Selecione")}
                            bind:value={form.notifications}
                            isValid={form.notifications?.value !== undefined}
                            hasError={form.errors?.notifications}
                            showChevron
                            clearable={false}
                        />
                        {#if form.errors?.notifications}
                            <div class="text-danger small mt-1">{form.errors.notifications}</div>
                        {/if}
                    </Col>
                </div>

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
            </form>
        </div>
    </section>
</Layout>

<!-- Modal: alterar senha -->
{#if passwordOpen}
    <div class="modal show d-block" tabindex="-1" style="background: rgba(0,0,0,0.5);" role="dialog" aria-modal="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{_("Alterar senha")}</h5>
                    <button type="button" class="btn-close" onclick={closePassword}></button>
                </div>

                <form onsubmit={submitPassword}>
                    <div class="modal-body">
                        <div class="row">
                            <Col classCol="col-md-12" classDiv="form-floating mb-3" forCol="floatingCurrentPassword" label={_("Senha atual")}>
                                <Input
                                    type="password"
                                    class="form-control"
                                    id="floatingCurrentPassword"
                                    hasError={passwordForm.errors?.current_password}
                                    isValid={passwordForm.current_password}
                                    placeholder={_("Senha atual")}
                                    bind:value={passwordForm.current_password}
                                />
                                {#if passwordForm.errors?.current_password}
                                    <div class="text-danger small mt-1">{passwordForm.errors.current_password}</div>
                                {/if}
                            </Col>

                            <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingNewPassword" label={_("Nova senha")}>
                                <Input
                                    type="password"
                                    class="form-control"
                                    id="floatingNewPassword"
                                    hasError={passwordForm.errors?.password}
                                    isValid={passwordForm.password}
                                    placeholder={_("Nova senha")}
                                    bind:value={passwordForm.password}
                                />
                                {#if passwordForm.errors?.password}
                                    <div class="text-danger small mt-1">{passwordForm.errors.password}</div>
                                {/if}
                            </Col>

                            <Col classCol="col-md-6" classDiv="form-floating mb-3" forCol="floatingConfirmPassword" label={_("Confirmar senha")}>
                                <Input
                                    type="password"
                                    class="form-control"
                                    id="floatingConfirmPassword"
                                    isValid={passwordForm.password_confirmation}
                                    placeholder={_("Confirmar senha")}
                                    bind:value={passwordForm.password_confirmation}
                                />
                            </Col>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" onclick={closePassword} disabled={passwordForm.processing}>
                            {_("Cancelar")}
                        </button>
                        <button type="submit" class="btn btn-danger" disabled={passwordForm.processing}>
                            {#if passwordForm.processing}
                                <span class="spinner-border spinner-border-sm me-1"></span>
                            {:else}
                                <i class="bi bi-key me-1"></i>
                            {/if}
                            {_("Alterar senha")}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
{/if}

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