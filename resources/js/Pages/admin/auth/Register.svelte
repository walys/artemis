<script>
    import { _ } from "$lib/lang/lang.js";
    import "$css/admin/register.css";
    import { router } from "@inertiajs/svelte";
    import RegisterHeader from "$components/admin/register/RegisterHeader.svelte";
    import RegisterHeading from "$components/admin/register/RegisterHeading.svelte";
    import RegisterSteps from "$components/admin/register/RegisterSteps.svelte";
    import RegisterFooter from "$components/admin/register/RegisterFooter.svelte";
    import IdentificationStep from "$components/admin/register/steps/IdentificationStep.svelte";
    import AccessStep from "$components/admin/register/steps/AccessStep.svelte";
    import PlanStep from "$components/admin/register/steps/PlanStep.svelte";
    import axios from "axios";

    // State management
    let step = $state(1);
    let documentType = $state("cpf");
    let document = $state("");
    let error = $state("");

    // Form fields
    let email = $state("");
    let password = $state("");
    let passwordConfirmation = $state("");

    // Plan selection
    let plans = $state([]);
    let loadingPlans = $state(false);
    let plansError = $state("");

    let billingInterval = $state("monthly");
    let selectedPlanId = $state(null);
    let selectedPriceId = $state(null);

    let validatingDocument = $state(false);

    let currentLanguage = $state("pt-BR");
    let submitting = $state(false);
    let registrationError = $state("");

    // Funções para validação de CPF e CNPJ
    function onlyNumbers(value) {
        return value.replace(/\D/g, "");
    }


    // Função para formatar o documento (CPF ou CNPJ) com máscara
    function formatDocument(value) {
        const numbers = onlyNumbers(value);

        if (documentType === "cpf") {
            return numbers
                .slice(0, 11)
                .replace(/(\d{3})(\d)/, "$1.$2")
                .replace(/(\d{3})(\d)/, "$1.$2")
                .replace(/(\d{3})(\d{1,2})$/, "$1-$2");
        }

        return numbers
            .slice(0, 14)
            .replace(/^(\d{2})(\d)/, "$1.$2")
            .replace(/^(\d{2})\.(\d{3})(\d)/, "$1.$2.$3")
            .replace(/\.(\d{3})(\d)/, ".$1/$2")
            .replace(/(\d{4})(\d)/, "$1-$2");
    }

    // Funções para validação de CPF e CNPJ
    function validateCPF(value) {
        const cpf = onlyNumbers(value);

        if (cpf.length !== 11 || /^(\d)\1+$/.test(cpf)) {
            return false;
        }

        let sum = 0;

        for (let i = 0; i < 9; i++) {
            sum += Number(cpf[i]) * (10 - i);
        }

        let digit = (sum * 10) % 11;
        digit = digit === 10 ? 0 : digit;

        if (digit !== Number(cpf[9])) {
            return false;
        }

        sum = 0;

        for (let i = 0; i < 10; i++) {
            sum += Number(cpf[i]) * (11 - i);
        }

        digit = (sum * 10) % 11;
        digit = digit === 10 ? 0 : digit;

        return digit === Number(cpf[10]);
    }


    // Função para validar CNPJ
    function validateCNPJ(value) {
        const cnpj = onlyNumbers(value);

        if (cnpj.length !== 14 || /^(\d)\1+$/.test(cnpj)) {
            return false;
        }

        const calculateDigit = (numbers, weights) => {
            const sum = numbers
                .split("")
                .reduce((total, number, index) => {
                    return total + Number(number) * weights[index];
                }, 0);

            const remainder = sum % 11;

            return remainder < 2 ? 0 : 11 - remainder;
        };

        const firstDigit = calculateDigit(
            cnpj.substring(0, 12),
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
        );

        if (firstDigit !== Number(cnpj[12])) {
            return false;
        }

        const secondDigit = calculateDigit(
            cnpj.substring(0, 13),
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
        );

        return secondDigit === Number(cnpj[13]);
    }

    // Função para lidar com a entrada do documento e aplicar a máscara
    function handleDocumentInput(event) {
        document = formatDocument(event.currentTarget.value);
        error = "";
    }

    // Função para selecionar o tipo de documento (CPF ou CNPJ)
    function selectDocumentType(type) {
        documentType = type;
        document = "";
        error = "";
    }

    // Função para validar os campos de e-mail e senha antes de prosseguir para a etapa 3
    // Função para carregar os planos disponíveis da API
    async function loadPlans(force = false) {
        if (loadingPlans) return;

        if (plans.length > 0 && !force) return;

        loadingPlans = true;
        plansError = "";

        try {
            const response = await axios.get("/api/admin/plans", {
                headers: {
                    Accept: "application/json",
                },
            });

            plans = response.data.plans ?? [];

            // Verifica se o plano anteriormente selecionado continua disponível.
            const selectedPlan = plans.find(
                plan => plan.id === selectedPlanId
            );

            const selectedPrice = selectedPlan?.prices?.find(
                price =>
                    price.id === selectedPriceId &&
                    price.billing_interval === billingInterval &&
                    price.is_active
            );

            if (!selectedPlan || !selectedPrice) {
                selectedPlanId = null;
                selectedPriceId = null;
            }

        } catch (err) {
            console.error("Erro ao carregar planos:", err);

            plansError = _("Não foi possível carregar os planos disponíveis.");

        } finally {
            loadingPlans = false;
        }
    }

    async function handleAccessContinue() {
        error = "";

        if (!email.trim()) {
            error = _("Informe seu e-mail.");
            return;
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailRegex.test(email.trim())) {
            error = _("Informe um endereço de e-mail válido.");
            return;
        }

        if (password.length < 8) {
            error = _("A senha deve possuir pelo menos 8 caracteres.");
            return;
        }

        if (password !== passwordConfirmation) {
            error = _("As senhas não correspondem.");
            return;
        }

        currentLanguage = localStorage.getItem("lang") || "pt-BR";

        await loadPlans();

        if (plansError) return;

        step = 3;
    }

    function getPlanDescription(plan) {
        const descriptions = plan.descriptions || [];

        return descriptions.find(
            item => item.language?.code === currentLanguage
        )?.description || descriptions[0]?.description || "";
    }

    function formatPrice(amount, currency = "BRL") {
        return new Intl.NumberFormat(currentLanguage, {
            style: "currency",
            currency,
        }).format(amount / 100);
    }

    function formatFeature(value) {
        return value === -1 ? _("Ilimitado") : value;
    }

    function selectBillingInterval(interval) {
        registrationError = "";
        billingInterval = interval;

        const plan = plans.find(
            item => item.id === selectedPlanId
        );

        const price = plan?.prices?.find(
            item =>
                item.billing_interval === interval &&
                item.is_active
        );

        if (!price) {
            selectedPlanId = null;
            selectedPriceId = null;
            return;
        }

        selectedPriceId = price.id;
    }

    function selectPlan(plan) {
        registrationError = "";
        const price = plan.prices?.find(
            item =>
                item.billing_interval === billingInterval &&
                item.is_active
        );

        if (!price) return;

        selectedPlanId = plan.id;
        selectedPriceId = price.id;
    }

    function getSelectedPlan() {
        return plans.find(plan => plan.id === selectedPlanId) ?? null;
    }

    function getSelectedPrice() {
        const plan = getSelectedPlan();

        return plan?.prices?.find(
            price =>
                price.id === selectedPriceId &&
                price.billing_interval === billingInterval &&
                price.is_active
        ) ?? null;
    }

    async function handleContinue() {
        if (validatingDocument) return;

        const normalizedDocument = onlyNumbers(document);

        const valid = documentType === "cpf"
            ? validateCPF(normalizedDocument)
            : validateCNPJ(normalizedDocument);

        if (!valid) {
            error = documentType === "cpf"
                ? _("Informe um CPF válido.")
                : _("Informe um CNPJ válido.");

            return;
        }

        validatingDocument = true;
        error = "";

        try {
            await axios.post(
                "/api/admin/register/validate-identification",
                {
                    document_type: documentType,
                    document: normalizedDocument,
                },
                {
                    headers: {
                        Accept: "application/json",
                    },
                }
            );

            step = 2;

        } catch (err) {
            error = err.response?.data?.message
                ?? _("Não foi possível validar o documento.");

        } finally {
            validatingDocument = false;
        }
    }

    async function handleRegisterSubmit() {
        if (submitting) return;

        const selectedPlan = getSelectedPlan();
        const selectedPrice = getSelectedPrice();

        if (!selectedPlan || !selectedPrice) {
            registrationError = _("Selecione um plano e uma modalidade de cobrança.");
            return;
        }

        submitting = true;
        registrationError = "";

        try {
            const response = await axios.post(
                "/api/admin/register",
                {
                    document_type: documentType,
                    document: onlyNumbers(document),

                    email: email.trim(),
                    password,
                    password_confirmation: passwordConfirmation,

                    plan_id: selectedPlanId,
                    plan_price_id: selectedPriceId,
                },
                {
                    headers: {
                        Accept: "application/json",
                    },
                }
            );

            router.visit(response.data.redirect_url || "/admin/login");

        } catch (err) {
            const validationErrors = err.response?.data?.errors;

            if (validationErrors) {
                registrationError = Object.values(validationErrors)
                    .flat()[0];
            } else {
                registrationError = err.response?.data?.message
                    ?? _("Não foi possível concluir seu cadastro.");
            }

        } finally {
            submitting = false;
        }
    }
</script>

<svelte:head>
    <title>{_("Criar conta")} | Artemis</title>
    <meta
        name="description"
        content={_("Crie sua conta na plataforma Artemis.")}
    />
</svelte:head>

<main class="register-page">
    <div class="register-container">

        <RegisterHeader />

        <section class="register-content">

            <RegisterHeading />

            <div class="register-card">

                <RegisterSteps {step} />

                {#if step === 1}
                    <IdentificationStep
                        {documentType}
                        {document}
                        {error}
                        {validatingDocument}
                        onDocumentTypeChange={selectDocumentType}
                        onDocumentInput={handleDocumentInput}
                        onContinue={handleContinue}
                    />
                {:else if step === 2}
                    <AccessStep
                        bind:email
                        bind:password
                        bind:passwordConfirmation
                        {error}
                        onBack={() => {
                            error = "";
                            step = 1;
                        }}
                        onContinue={handleAccessContinue}
                    />
                {:else if step === 3}
                    <PlanStep
                        {plans}
                        {loadingPlans}
                        {plansError}
                        {billingInterval}
                        {selectedPlanId}
                        {selectedPriceId}
                        {currentLanguage}
                        {getPlanDescription}
                        {formatPrice}
                        {formatFeature}
                        {getSelectedPlan}
                        {getSelectedPrice}
                        {submitting}
                        {registrationError}
                        onBillingIntervalChange={selectBillingInterval}
                        onSelectPlan={selectPlan}
                        onBack={() => {
                            error = "";
                            registrationError = "";
                            step = 2;
                        }}
                        onRetry={() => loadPlans(true)}
                        onSubmit={handleRegisterSubmit}
                    />
                {/if}

            </div>

            <RegisterFooter />

        </section>
    </div>
</main>