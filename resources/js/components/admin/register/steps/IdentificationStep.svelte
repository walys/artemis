<script>
    import { _ } from "$lib/lang/lang.js";

    let {
        documentType,
        document,
        validatingDocument,
        error,
        onDocumentTypeChange,
        onDocumentInput,
        onContinue
    } = $props();
</script>

<div class="register-form-content">

    <div class="form-heading">
        <span class="form-label">
            {_("ETAPA 01")}
        </span>

        <h2>{_("Identificação")}</h2>

        <p>
            {_("Informe o documento que será utilizado para identificar seu cadastro.")}
        </p>
    </div>

    <div class="form-group">
        <label>{_("Tipo de identificação")}</label>

        <div class="document-options">
            <button
                type="button"
                class:active={documentType === "cpf"}
                onclick={() => onDocumentTypeChange("cpf")}
            >
                <i class="bi bi-person"></i>
                <span>CPF</span>
            </button>

            <button
                type="button"
                class:active={documentType === "cnpj"}
                onclick={() => onDocumentTypeChange("cnpj")}
            >
                <i class="bi bi-building"></i>
                <span>CNPJ</span>
            </button>
        </div>
    </div>

    <div class="form-group">
        <label for="document">
            {documentType === "cpf" ? "CPF" : "CNPJ"}
        </label>

        <div class="input-wrapper">
            <i class="bi bi-card-text"></i>

            <input
                id="document"
                type="text"
                placeholder={documentType === "cpf"
                    ? "000.000.000-00"
                    : "00.000.000/0000-00"}
                value={document}
                oninput={onDocumentInput}
                autocomplete="off"
                inputmode="numeric"
                maxlength={documentType === "cpf" ? 14 : 18}
            />
        </div>

        <small class="field-description">
            {documentType === "cpf"
                ? _("Informe o CPF do responsável pelo laboratório.")
                : _("Informe o CNPJ do laboratório.")}
        </small>
    </div>

    {#if error}
        <div class="error-message" role="alert">
            <i class="bi bi-exclamation-circle"></i>
            <span>{error}</span>
        </div>
    {/if}

    <button
        type="button"
        class="register-button"
        onclick={onContinue}
        disabled={validatingDocument}
    >
        <span>
            {validatingDocument ? _("Validando...") : _("Continuar")}
        </span>

        <i class:bi-arrow-right={!validatingDocument}
        class:bi-hourglass-split={validatingDocument}
        class="bi"></i>
    </button>
</div>
