
<script>
    import {_} from "$lib/lang/lang.js";

    const recursos = [
        {
            icone: 'bi-clipboard2-pulse',
            titulo: _("Gestão de exames"),
            descricao:
                _("Uma área para organizar os processos e acompanhar os exames laboratoriais."),
        },
        {
            icone: 'bi-heart-pulse',
            titulo: _("Gestão de pacientes"),
            descricao:
                _("Informações dos pacientes veterinários organizadas em um só lugar."),
        },
        {
            icone: 'bi-file-earmark-medical',
            titulo: _("Resultados centralizados"),
            descricao:
                _("Uma proposta de centralização das informações e dos resultados laboratoriais."),
        },
    ];
</script>

<section class="content-section resources-section" id="recursos">
    <div class="container">

        <div class="section-heading text-center">
            <span class="eyebrow">
                {_("RECURSOS DA PLATAFORMA")}
            </span>

            <h2 class="section-title">
                {_("Um ambiente pensado para o laboratório.")}
            </h2>

            <p class="section-description">
                {_("Conheça as áreas previstas para apoiar a organização da operação laboratorial.")}
            </p>
        </div>

        <div class="row g-4 mt-3">
            {#each recursos as recurso}
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="feature-card">

                        <div class="feature-icon">
                            <i class={`bi ${recurso.icone}`}></i>
                        </div>

                        <h3>{recurso.titulo}</h3>

                        <p>{recurso.descricao}</p>

                        <span class="planned-label">
                            {_("Recurso previsto")}
                        </span>

                    </article>
                </div>
            {/each}
        </div>

    </div>
</section>

<style>
    /* Cabeçalho da seção */
    .resources-section .section-heading {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100%;
        max-width: 850px;
        margin: 0 auto;
        text-align: center;
    }

    .resources-section .eyebrow {
        display: block;
        width: 100%;
        margin-bottom: 10px;
    }

    .resources-section .section-title {
        display: block;
        width: 100%;
        max-width: 750px;
        margin: 0 auto 20px;
        text-align: center;
    }

    .resources-section .section-description {
        width: 100%;
        max-width: 680px;
        margin: 0 auto;
        text-align: center;
    }
</style>
