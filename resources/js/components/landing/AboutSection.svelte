
<script>
    import {_} from "$lib/lang/lang.js";
</script>

<section class="content-section about-section" id="sobre">
    <div class="container">
        <div class="section-heading text-center">

            <span class="eyebrow">
                {_("SOBRE O ARTEMIS")}
            </span>

            <h2 class="section-title">
                {_("Tecnologia a serviço da rotina laboratorial.")}
            </h2>

            <div class="about-description">
                <p class="section-description">
                    {_("O Artemis é uma proposta de plataforma SaaS desenvolvida com foco nas necessidades dos laboratórios veterinários.")}
                </p>

                <p class="section-description">
                    {_("A ideia é reunir informações e processos em um ambiente digital organizado, ajudando os profissionais a administrar sua rotina com mais clareza e praticidade.")}
                </p>
            </div>

        </div>
    </div>
</section>

<style>
    .about-section .section-heading {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center;
        width: 100%;
        max-width: 850px;
        margin: 0 auto;
        text-align: center;
    }

    .about-section .eyebrow {
        display: block;
        width: 100%;
        margin-bottom: 10px;
    }

    .about-section .section-title {
        display: block;
        width: 100%;
        max-width: 750px;
        margin: 0 auto 25px;
    }

    .about-description {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
        max-width: 760px;
    }

    .about-description .section-description {
        width: 100%;
        margin: 0 auto 12px;
        text-align: center;
    }
</style>