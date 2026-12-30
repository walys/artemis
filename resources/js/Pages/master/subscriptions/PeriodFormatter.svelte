<script>
    let { row, column } = $props();

    let current_period_end = $derived(row[column.id]);

    function formatDate(iso) {
        if (!iso) return '-';
        const d = new Date(iso);
        if (isNaN(d.getTime())) return '-';
        return d.toLocaleDateString('pt-BR');
    }
</script>
{formatDate(current_period_end)}