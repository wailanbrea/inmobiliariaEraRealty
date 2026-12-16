(() => {
    if (navigator.webdriver || navigator.globalPrivacyControl || navigator.doNotTrack === '1') return;
    const {url, page, signature} = document.currentScript.dataset;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    function source() {
        const campaign = new URLSearchParams(location.search).get('utm_source')?.toLowerCase();
        const ref = document.referrer ? new URL(document.referrer).hostname : '';
        const host = campaign || ref;
        if (!host || host === location.hostname) return 'Directo o desconocido';
        if (/(^|\.)google(\.[a-z]{2,3}){0,2}$/.test(host)) return 'Google';
        if (/(^|\.)(facebook|fb)(\.com)?$/.test(host)) return 'Facebook';
        if (/(^|\.)(instagram|ig)(\.com)?$/.test(host)) return 'Instagram';
        if (/(^|\.)(whatsapp|wa|wa\.me)(\.com)?$/.test(host)) return 'WhatsApp';
        if (/(^|\.)bing(\.com)?$/.test(host)) return 'Bing';
        if (/(^|\.)tiktok(\.com)?$/.test(host)) return 'TikTok';
        return 'Otros sitios';
    }
    const origin = source();
    let view = true;
    let pending = false;
    async function signal() {
        if (document.visibilityState !== 'visible' || pending) return;
        pending = true;
        try {
            const result = await fetch(url, {
                method: 'POST', referrerPolicy: 'origin',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json'},
                body: JSON.stringify({page, signature, view, source: origin}),
                keepalive: true,
            });
            if (result.ok) view = false;
        } catch {
            // Un fallo de estadísticas no debe interrumpir la navegación.
        } finally {
            pending = false;
        }
    }
    signal();
    document.addEventListener('visibilitychange', signal);
    setInterval(signal, 30000);
})();
