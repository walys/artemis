<script>
    import { cleave } from 'svelte-cleavejs';
    import "cleave.js/dist/addons/cleave-phone.br";

    let {
        hasError = false,
        disabled = false,
        placeholder = '',
        max = undefined,
        min = undefined,
        isValid = false,
        required = false,
        classCol,
        onChange = () => {},
        onKeyup = () => {},
        classInput = "form-control",
        value = $bindable(),
        type
    } = $props();


    let formattedValue = $state('');

    const formatador = new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    });

    function formatValue(valor) {
        if (valor === null || valor === undefined || valor === '') {
            return '';
        }

        return formatador.format(Number(valor) / 100);
    }

    function updateCurrency(event) {
        const numbers = event.currentTarget.value.replace(/\D/g, '');

        // Armazena o valor em centavos
        value = numbers === '' ? 0 : Number(numbers);

        // Atualiza a exibição
        formattedValue = formatValue(value);
    }

    $effect(() => {
        if (type === 'money') {
            formattedValue = formatValue(value);
        }

        if (type === "decimal" && value != null && value !== "") {
            const formatted = String(value).replace(".", ",");

            if (formatted !== String(value)) {
                value = formatted;
            }
        }
    });

    
</script>

{#if type === "text" || type === "email"}
    <input
        type={type}
        class={classInput}
        class:is-invalid={hasError}
        class:is-valid={isValid}
        {placeholder}
        bind:value
        {disabled}
        {required}
        onchange={onChange}
        onkeyup={onKeyup}
    />
{:else if type == "cep"}
    <input
        type="text"
        class={classInput}
        class:is-invalid={hasError}
        class:is-valid={isValid}
        {placeholder}
        bind:value
        {disabled}
        {required}
        use:cleave={{ delimiters: ['-'], blocks: [5, 3], numericOnly: true }}
        onchange={onChange}
        onkeyup={onKeyup}
    />
{:else if type == "password"}
    <input
        type="password"
        class={classInput}
        class:is-invalid={hasError}
        class:is-valid={isValid}
        {placeholder}
        bind:value
        {disabled}
        {required}
        onchange={onChange}
        onkeyup={onKeyup}
    />
{:else if type == "decimal"}
    <input
        type="text"
        class={classInput}
        class:is-invalid={hasError}
        class:is-valid={isValid}
        {placeholder}
        bind:value
        {disabled}
        {required}
        onchange={onChange}
        onkeyup={onKeyup}
    />
{:else if type == "number"}
    <input
        type={type}
        class={classInput}
        class:is-invalid={hasError}
        class:is-valid={isValid}
        {placeholder}
        bind:value
        {disabled}
        {required}
        onchange={onChange}
        onkeyup={onKeyup}
        max={max}
        min={min}
    />
{:else if type == "date"}
    <input
        type="date"
        required={required}
        class="form-control"
        class:is-invalid={hasError}
        class:is-valid={isValid}
        {placeholder}
        bind:value
        disabled={disabled}
        onchange={onChange}
    />
{:else if type == "datetime"}
    <input
        type="datetime"
        required={required}
        class="form-control"
        class:is-invalid={hasError}
        class:is-valid={isValid}
        {placeholder}
        bind:value
        disabled={disabled}
        onchange={onChange}
    />

{:else if type === "money"}
    <input
        type="text"
        class={classInput}
        class:is-invalid={hasError}
        class:is-valid={isValid}
        inputmode="numeric"
        value={formattedValue}
        {placeholder}
        {disabled}
        {required}
        oninput={updateCurrency}
        onchange={onChange}
        onkeyup={onKeyup}
    />
{/if}