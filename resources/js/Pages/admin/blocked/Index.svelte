<script>
    import { _ } from "$lib/lang/lang.js";
    import { router } from '@inertiajs/svelte';
    import Layout from "$components/landing-admin/Layout.svelte";
    import { adminAuthService } from "$lib/services/admin/auth.service.js";

    let breadcrumb = _("Empresa bloqueada");
    let loggingOut = $state(false);

    async function logout() {
        if (loggingOut) return;

        loggingOut = true;

        try {
            await adminAuthService.logout();
            router.visit('/admin/login', { replace: true });
        } catch (err) {
            console.error('Erro ao sair:', err);
            loggingOut = false;
        }
    }
</script>

<svelte:head>
    <title>{breadcrumb} | Artemis</title>
</svelte:head>

<Layout {breadcrumb}>
    <section class="dashboard-section">
        <div class="row g-3">
            <div class="col-12">
                <div class="card p-4 text-center blocked-card">
                    <div class="blocked-icon">
                        <i class="bi bi-shield-x"></i>
                    </div>

                    <h3 class="mt-3">{_("Sua empresa está bloqueada")}</h3>

                    <p class="text-muted mb-4">
                        {_("O acesso aos recursos está temporariamente suspenso. Entre em contato com o suporte para regularizar a situação.")}
                    </p>

                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <button
                            type="button"
                            class="btn btn-light"
                            onclick={logout}
                            disabled={loggingOut}
                        >
                            {#if loggingOut}
                                <span class="spinner-border spinner-border-sm me-1"></span>
                            {:else}
                                <i class="bi bi-box-arrow-right me-1"></i>
                            {/if}
                            {_("Sair")}
                        </button>
                    </div>

                    <p class="text-muted small mt-3 mb-0">
                        {_("Se você acredita que isso é um erro, entre em contato com o suporte.")}
                    </p>
                </div>
            </div>
        </div>
    </section>
</Layout>

<style>
    .blocked-card {
        max-width: 560px;
        margin: 0 auto;
    }

    .blocked-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: #fde2e2;
        color: #9b1c1c;
        font-size: 2rem;
    }
</style>