<span class="inline-flex flex-wrap items-center gap-xs rounded-xl bg-surface-container p-sm text-body-md">
    <svg aria-hidden="true" width="10" height="10"><circle cx="5" cy="5" r="5" fill="#16a34a"/></svg>
    <strong id="live-visitors" data-url="{{ route('admin.reports.visitors.live', [], false) }}">{{ $online }}</strong>
    en línea (últimos 5 minutos)
</span>
@push('scripts')
<script>
(() => {
    const counter = document.getElementById('live-visitors');
    let loading = false;
    async function refresh() {
        if (document.hidden || loading) return;
        loading = true;
        try {
            const response = await fetch(counter.dataset.url, {headers: {Accept: 'application/json'}, cache: 'no-store'});
            if (!response.ok) throw new Error();
            counter.textContent = (await response.json()).online;
        } catch {
            counter.textContent = 'Sin datos';
        } finally {
            loading = false;
        }
    }
    document.addEventListener('visibilitychange', refresh);
    setInterval(refresh, 30000);
})();
</script>
@endpush
