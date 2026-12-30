<script>
    import { _ } from "$lib/lang/lang.js";
    import Layout from "$components/landing-master/Layout.svelte";
    import GridTable from "$components/table/GridTable.svelte";
    import { route } from 'ziggy-js';
    import Filter from "$master/subscriptions/Filter.svelte";
    import StatusBadge from "$master/subscriptions/StatusBadge.svelte";
    import PeriodFormatter from "$master/subscriptions/PeriodFormatter.svelte";
    import ButtonShow from "$master/subscriptions/ButtonShow.svelte";

    let breadcrumb = _("Assinaturas");
    let icon = 'bi bi-credit-card-2-front';

    let columns = $state([
        {
            id: "number",
            header: { text: _("#"), css: "center" },
            width: 80,
            resize: false,
            sort: false,
            draggable: false
        },
        {
            id: "company_name",
            header: { text: _("Empresa"), css: "center" },
            width: 300,
            resize: true,
            sort: true
        },
        {
            id: "plan_name",
            header: { text: _("Plano"), css: "center" },
            width: 180,
            resize: true,
            sort: true
        },
        {
            id: "status",
            header: { text: _("Status"), css: "center" },
            width: 140,
            resize: true,
            sort: true,
            cell: StatusBadge
        },
        {
            id: "amount_formatted",
            header: { text: _("Valor"), css: "center" },
            width: 160,
            resize: true,
            sort: false
        },
        {
            id: "current_period_end",
            header: { text: _("Vigência"), css: "center" },
            width: 160,
            resize: true,
            sort: true,
            cell: PeriodFormatter
        },
        {
            id: "actions",
            header: { text: _("Ações"), css: "center" },
            width: 160,
            resize: false,
            sort: false,
            cell: ButtonShow
        }
    ]);

    let gridRef = $state();
    let urlGrid = route('master.subscriptions.api.index');

    let filters = $state({
        company_name: '',
        plan_id: null,
        status: null,
        is_blocked: null,
    });

    function handleFormClose() {
        gridRef?.reload();
    }
</script>

<Layout breadcrumb={breadcrumb}>
    <section class="dashboard-section">
        <div class="card p-3">

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <h5 class="mb-0 d-flex align-items-center gap-2">
                    <div class="shortcut-icon">
                        <i class={icon}></i>
                    </div>
                    {breadcrumb}
                </h5>
            </div>

            <Filter bind:filters />
            <br />
            <GridTable
                bind:this={gridRef}
                columns={columns}
                urlGrid={urlGrid}
                dataKey="subscriptions"
                {filters}
                initPagination={10}
                reorder={false}
                tree={false}
                showPageSizeSelector={true}
            />

        </div>
    </section>
</Layout>