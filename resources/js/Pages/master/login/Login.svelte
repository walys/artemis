<script>
    import { _ } from "$lib/lang/lang.js";
    import "$css/master/login.css";
    import { masterAuthService } from '$lib/services/master/auth.service';
    import { router } from '@inertiajs/svelte';

    const REDIRECT_URL = '/master/dashboard';
    const currentYear = new Date().getFullYear();

    let email = $state('');
    let password = $state('');
    let loading = $state(false);
    let error = $state('');
    let showPassword = $state(false);

    function resolveError(err) {
        const status = err?.response?.status ?? err?.status;

        if (status === 422 || status === 401) {
            return _('E-mail ou senha incorretos.');
        }
        if (status === 429) {
            return _('Muitas tentativas. Aguarde um instante e tente novamente.');
        }
        if (!navigator.onLine) {
            return _('Sem conexão com a internet.');
        }
        return _('Não foi possível realizar o acesso. Tente novamente.');
    }

    async function handleLogin() {
        if (loading) return;

        error = '';
        loading = true;

        try {
            await masterAuthService.login({ email: email.trim(), password });
            await masterAuthService.me();

            // não desliga o loading: a página vai trocar
            router.visit(REDIRECT_URL, { replace: true });
        } catch (err) {
            console.error('Erro no login Master:', err);
            error = resolveError(err);
            loading = false;
        }
    }

    function handleSubmit(event) {
        event.preventDefault();
        handleLogin();
    }

    function clearError() {
        if (error) error = '';
    }
</script>

<svelte:head>
    <title>{_("Acesso Master")} | Artemis</title>
    <meta
        name="description"
        content="Acesse o painel administrativo Master da plataforma Artemis."
    />
</svelte:head>

<main class="login-page">
    <div class="login-container">

        <!-- Identidade visual -->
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

                <span class="brand-tagline">{_("MASTER · ADMINISTRAÇÃO")}</span>
            </header>

            <div class="brand-content">
                <span class="eyebrow">{_("GESTÃO INTELIGENTE")}</span>

                <h1>
                    {_("Precisão de laboratório")},
                    <span>{_("cuidado veterinário.")}</span>
                </h1>

                <p>
                    {_("Uma plataforma desenvolvida para conectar ciência, tecnologia e gestão laboratorial veterinária.")}
                </p>

                <div class="brand-features">
                    <article class="feature-item">
                        <span class="feature-icon">
                            <i class="bi bi-shield-check" aria-hidden="true"></i>
                        </span>
                        <div class="feature-content">
                            <strong style="color: #6BA3C8;">{_("Ambiente seguro")}</strong>
                            <small>{_("Acesso administrativo protegido")}</small>
                        </div>
                    </article>

                    <article class="feature-item">
                        <span class="feature-icon">
                            <i class="bi bi-diagram-3" aria-hidden="true"></i>
                        </span>
                        <div class="feature-content">
                            <strong style="color: #6BA3C8;">{_("Gestão centralizada")}</strong>
                            <small>{_("Controle da plataforma Artemis")}</small>
                        </div>
                    </article>
                </div>
            </div>

            <footer class="brand-footer">
                <span>© {currentYear} Artemis</span>
                <span>{_("Precisão que transforma.")}</span>
            </footer>
        </section>

        <!-- Área de autenticação -->
        <section class="form-panel">

            <div class="form-content">

                <div class="mobile-logo">
                    <span>Artemis</span>
                    <small>MASTER</small>
                </div>

                <header class="form-heading">
                    <span class="form-label">{_("ÁREA RESTRITA")}</span>

                    <h2>{_("Bem-vindo de volta!")}</h2>

                    <p>
                        {_("Entre com suas credenciais para acessar o painel administrativo.")}
                    </p>
                </header>

                <form onsubmit={handleSubmit} aria-busy={loading}>
                    <div class="form-group">
                        <label for="email">{_("E-mail")}</label>

                        <div class="input-wrapper">
                            <i class="bi bi-envelope" aria-hidden="true"></i>

                            <input
                                id="email"
                                name="email"
                                type="email"
                                inputmode="email"
                                placeholder={_("seu@email.com")}
                                bind:value={email}
                                oninput={clearError}
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                aria-invalid={!!error}
                                aria-describedby={error ? 'login-error' : undefined}
                                required
                                disabled={loading}
                            />
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">{_("Senha")}</label>

                        <div class="input-wrapper">
                            <i class="bi bi-lock" aria-hidden="true"></i>

                            <input
                                id="password"
                                name="password"
                                type={showPassword ? 'text' : 'password'}
                                placeholder={_("Digite sua senha")}
                                bind:value={password}
                                oninput={clearError}
                                autocomplete="current-password"
                                aria-invalid={!!error}
                                aria-describedby={error ? 'login-error' : undefined}
                                required
                                disabled={loading}
                            />

                            <button
                                type="button"
                                class="toggle-password"
                                onclick={() => (showPassword = !showPassword)}
                                aria-label={showPassword ? _('Ocultar senha') : _('Mostrar senha')}
                                aria-pressed={showPassword}
                                disabled={loading}
                            >
                                <i class={showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'} aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    {#if error}
                        <div
                            id="login-error"
                            class="error-message"
                            role="alert"
                            aria-live="assertive"
                        >
                            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                            <span>{error}</span>
                        </div>
                    {/if}

                    <button type="submit" class="login-button" disabled={loading}>
                        {#if loading}
                            <span class="spinner"></span>
                            <span>{_("Autenticando")}...</span>
                        {:else}
                            <span>{_("Acessar painel")}</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        {/if}
                    </button>
                </form>

                <div class="security-note">
                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                    <span>{_("Ambiente administrativo protegido")}</span>
                </div>
            </div>

            <footer class="form-footer">
                <span>{_("Artemis · Gestão Laboratorial Veterinária")}</span>
                <span>{_("v1.0")}</span>
            </footer>
        </section>
    </div>
</main>
