
<script>
    import {_} from "$lib/lang/lang.js";
    import "$css/admin/login.css";

    import { adminAuthService } from "$lib/services/admin/auth.service";
    import { router } from "@inertiajs/svelte";

    let email = $state('');
    let password = $state('');
    let loading = $state(false);
    let error = $state('');

    const urlRedirect = '/admin/dashboard';

    const currentYear = new Date().getFullYear();

    async function handleLogin() {
        if (loading) return;

        error = '';
        loading = true;

        try {
            await adminAuthService.login({
                email,
                password,
            });

            await adminAuthService.me();

            router.visit(urlRedirect, {
                replace: true,
            });

        } catch (err) {
            console.error('Erro no login Admin:', err);

            error = _(
                'Não foi possível realizar o acesso. Verifique seu e-mail e sua senha.'
            );
        } finally {
            loading = false;
        }
    }

    function handleSubmit(event) {
        event.preventDefault();
        handleLogin();
    }
</script>

<svelte:head>
    <title>{_("Acesso ao laboratório")} | Artemis</title>

    <meta
        name="description"
        content="Acesse o painel administrativo do seu laboratório veterinário."
    />
</svelte:head>

<main class="login-page">
    <div class="login-container">

        <!-- ===================================== -->
        <!-- PAINEL INSTITUCIONAL                  -->
        <!-- ===================================== -->

        <section class="brand-panel">

            <header class="brand-header">
                <a href="/" class="brand-logo" aria-label="Artemis">

                    <svg
                        viewBox="0 0 64 64"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                    >
                        <ellipse cx="14" cy="15" rx="6" ry="10" fill="#6BA3C8"/>
                        <ellipse cx="32" cy="10" rx="6" ry="10" fill="#6BA3C8"/>
                        <ellipse cx="50" cy="15" rx="6" ry="10" fill="#6BA3C8"/>
                        <ellipse cx="7" cy="34" rx="6" ry="9" transform="rotate(-35 7 34)" fill="#6BA3C8"/>
                        <ellipse cx="57" cy="34" rx="6" ry="9" transform="rotate(35 57 34)" fill="#6BA3C8"/>

                        <path
                            d="M25 25H39V29H36V39L51 53C53 55 51 59 48 59H16C13 59 11 55 13 53L28 39V29H25V25Z"
                            fill="#2E6B8A"
                        />

                        <path
                            d="M17 52C23 49 27 54 32 52C38 49 42 50 48 54L51 57H13L17 52Z"
                            fill="#6BA3C8"
                        />
                    </svg>

                    <span>Artemis</span>
                </a>

                <span class="brand-version">
                    {_("ADMINISTRAÇÃO DO LABORATÓRIO")}
                </span>
            </header>

            <!-- Apresentação -->
            <div class="brand-content">

                <span class="eyebrow">
                    {_("GESTÃO INTELIGENTE")}
                </span>

                <h1>
                    {_("Seu laboratório")},
                    <span>{_("sob controle.")}</span>
                </h1>

                <p>
                    {_("Gerencie exames, clientes, equipe e processos do seu laboratório veterinário em um único lugar.")}
                </p>

                <!-- Recursos -->
                <div class="brand-features">

                    <article class="feature-item">
                        <span class="feature-icon">
                            <i class="bi bi-clipboard2-pulse"></i>
                        </span>

                        <div class="feature-content">
                            <strong style="color: #6BA3C8;">
                                {_("Gestão de exames")}
                            </strong>

                            <small>
                                {_("Acompanhamento dos processos laboratoriais")}
                            </small>
                        </div>
                    </article>

                    <article class="feature-item">
                        <span class="feature-icon">
                            <i class="bi bi-people"></i>
                        </span>

                        <div class="feature-content">
                            <strong style="color: #6BA3C8;">
                                {_("Equipe integrada")}
                            </strong>

                            <small>
                                {_("Organização e gestão de colaboradores")}
                            </small>
                        </div>
                    </article>

                    <article class="feature-item">
                        <span class="feature-icon">
                            <i class="bi bi-shield-check"></i>
                        </span>

                        <div class="feature-content">
                            <strong style="color: #6BA3C8;">
                                {_("Ambiente seguro")}
                            </strong>

                            <small>
                                {_("Acesso protegido aos dados do laboratório")}
                            </small>
                        </div>
                    </article>

                </div>
            </div>

            <!-- Rodapé institucional -->
            <footer class="brand-footer">
                <span>© {currentYear} Artemis</span>

                <span>
                    {_("Precisão que transforma.")}
                </span>
            </footer>

        </section>

        <!-- ===================================== -->
        <!-- PAINEL DE AUTENTICAÇÃO                 -->
        <!-- ===================================== -->

        <section class="form-panel">

            <div class="form-content">

                <!-- Logo mobile -->
                <div class="mobile-logo">
                    <span>Artemis</span>
                    <small>ADMIN</small>
                </div>

                <!-- Cabeçalho -->
                <header class="form-heading">

                    <span class="form-label">
                        {_("ÁREA DO LABORATÓRIO")}
                    </span>

                    <h2>
                        {_("Bem-vindo de volta!")}
                    </h2>

                    <p>
                        {_("Entre com suas credenciais para acessar o painel do seu laboratório.")}
                    </p>

                </header>

                <!-- Formulário -->
                <form
                    onsubmit={handleSubmit}
                    aria-busy={loading}
                >

                    <!-- E-mail -->
                    <div class="form-group">

                        <label for="email">
                            E-mail
                        </label>

                        <div class="input-wrapper">

                            <i class="bi bi-envelope" aria-hidden="true"></i>

                            <input
                                id="email"
                                name="email"
                                type="email"
                                placeholder={_("seu@email.com")}
                                bind:value={email}
                                autocomplete="username"
                                required
                                disabled={loading}
                            />

                        </div>
                    </div>

                    <!-- Senha -->
                    <div class="form-group">

                        <label for="password">
                            {_("Senha")}
                        </label>

                        <div class="input-wrapper">

                            <i class="bi bi-lock" aria-hidden="true"></i>

                            <input
                                id="password"
                                name="password"
                                type="password"
                                placeholder={_("Digite sua senha")}
                                bind:value={password}
                                autocomplete="current-password"
                                required
                                disabled={loading}
                            />

                        </div>
                    </div>

                    <!-- Erro -->
                    {#if error}
                        <div
                            class="error-message"
                            role="alert"
                            aria-live="assertive"
                        >
                            <i class="bi bi-exclamation-circle"></i>

                            <span>{error}</span>
                        </div>
                    {/if}

                    <!-- Botão -->
                    <button
                        type="submit"
                        class="login-button"
                        disabled={loading}
                    >
                        {#if loading}

                            <span class="spinner"></span>

                            <span>
                                {_("Autenticando")}...
                            </span>

                        {:else}

                            <span>
                                {_("Acessar painel")}
                            </span>

                            <i class="bi bi-arrow-right"></i>

                        {/if}
                    </button>

                </form>

                <!-- Segurança -->
                <div class="security-note">
                    <i class="bi bi-shield-lock"></i>

                    <span>
                        {_("Ambiente administrativo protegido")}
                    </span>
                </div>

            </div>

            <!-- Rodapé do formulário -->
            <footer class="form-footer">

                <span>
                    {_("Artemis · Gestão Laboratorial Veterinária")}
                </span>

                <span>
                    {_("v1.0")}
                </span>

            </footer>

        </section>

    </div>
</main>
