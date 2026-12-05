<script>
    import { _ } from "$lib/lang/lang.js";

    let { step } = $props();
</script>

<div class="register-steps">
    <div
        class="register-step"
        class:active={step === 1}
        class:completed={step > 1}
    >
        <span class="step-number">01</span>
        <span>{_("Identificação")}</span>
    </div>

    <div class="step-line"></div>

    <div
        class="register-step"
        class:active={step === 2}
        class:completed={step > 2}
    >
        <span class="step-number">02</span>
        <span>{_("Acesso")}</span>
    </div>

    <div class="step-line"></div>

    <div
        class="register-step"
        class:active={step === 3}
    >
        <span class="step-number">03</span>
        <span>{_("Plano")}</span>
    </div>
</div>
