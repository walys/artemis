
<script>
    import { _ } from "$lib/lang/lang.js";

    let {
        email = $bindable(""),
        password = $bindable(""),
        passwordConfirmation = $bindable(""),
        error,
        onBack,
        onContinue
    } = $props();
</script>

<div class="register-form-content">

    <div class="form-heading">
        <span class="form-label">
            {_("ETAPA 02")}
        </span>

        <h2>{_("Dados de acesso")}</h2>

        <p>
            {_("Informe seu e-mail e crie uma senha para acessar a Artemis.")}
        </p>
    </div>

    <div class="form-group">
        <label for="email">{_("E-mail")}</label>

        <div class="input-wrapper">
            <i class="bi bi-envelope"></i>

            <input
                id="email"
                type="email"
                placeholder={_("seu@email.com")}
                value={email}
                oninput={(event) => email = event.currentTarget.value}
                autocomplete="email"
            />
        </div>
    </div>

    <div class="form-group">
        <label for="password">{_("Senha")}</label>

        <div class="input-wrapper">
            <i class="bi bi-lock"></i>

            <input
                id="password"
                type="password"
                placeholder={_("Mínimo de 8 caracteres")}
                value={password}
                oninput={(event) => password = event.currentTarget.value}
                autocomplete="new-password"
            />
        </div>
    </div>

    <div class="form-group">
        <label for="password_confirmation">
            {_("Confirmar senha")}
        </label>

        <div class="input-wrapper">
            <i class="bi bi-lock-fill"></i>

            <input
                id="password_confirmation"
                type="password"
                placeholder={_("Digite novamente sua senha")}
                value={passwordConfirmation}
                oninput={(event) => passwordConfirmation = event.currentTarget.value}
                autocomplete="new-password"
            />
        </div>
    </div>

    {#if error}
        <div class="error-message" role="alert">
            <i class="bi bi-exclamation-circle"></i>
            <span>{error}</span>
        </div>
    {/if}

    <div class="register-actions">
        <button
            type="button"
            class="register-button secondary"
            onclick={onBack}
        >
            <i class="bi bi-arrow-left"></i>
            {_("Voltar")}
        </button>
    </div>

    <div class="register-actions">
        <button
            type="button"
            class="register-button"
            onclick={onContinue}
        >
            <span>{_("Continuar")}</span>
            <i class="bi bi-arrow-right"></i>
        </button>
    </div>
</div>
