<script>
    import { _ } from "$lib/lang/lang.js";
    import { Link } from '@inertiajs/svelte';
    import { route } from 'ziggy-js';

    let { row } = $props();

    let url = $derived(route('master.subscriptions.show', row.id));
</script>

<Link href={url} class="btn btn-sm btn-light">
    <i class="bi bi-eye"></i>
    {_("Detalhes")}
</Link>