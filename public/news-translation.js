(() => {
    const auto = document.getElementById('auto-news');
    const form = auto.form;
    const review = document.getElementById('translate-news');
    const panel = document.getElementById('english-news');
    const status = document.getElementById('translation-status');
    const submit = form.querySelector('button[type="submit"]');
    const fields = ['title', 'excerpt', 'content', 'meta_title', 'meta_description'];
    const limits = [200, 500, 200000, 70, 170];
    const field = (name, lang) => form.elements.namedItem(`${name}_${lang}`);
    const spanish = name => field(name, 'es').value.trim();
    const english = name => field(name, 'en').value.trim();
    const snapshot = new Map(fields.map(name => [name, {
        source: spanish(name), target: english(name)
    }]));
    const initiallyTranslated = !!english('title');
    let busy = false;
    let ready = false;
    const moduleUrl = new URL('./bergamot/translator.js', document.currentScript.src);
    const registryUrl = new URL('./esen.json', moduleUrl).href;

    function pending(name) {
        const previous = snapshot.get(name);
        if (english(name) !== previous.target) return false;
        return previous.source !== spanish(name) ||
            (!initiallyTranslated && !previous.target && !!spanish(name));
    }

    async function translate(showPreview) {
        if (busy) return;
        if (!spanish('title') || !spanish('content')) {
            status.textContent = 'Completa el título y el contenido en español.';
            return;
        }
        const names = fields.filter(name => pending(name) || (showPreview && !english(name) && spanish(name)));
        if (!names.length) {
            panel.open = true;
            status.textContent = 'Puedes revisar y ajustar la versión en inglés.';
            return;
        }
        busy = review.disabled = submit.disabled = true;
        const inputs = names.map(name => [name, spanish(name), english(name)]);
        let translator;
        let timer;
        let success = false;
        status.textContent = 'Preparando la traducción… Mantén esta página abierta.';
        try {
            const translateFields = async () => {
                const {BatchTranslator} = await import(moduleUrl.href);
                translator = new BatchTranslator({registryUrl, workers: 1});
                return Promise.all(inputs.map(async ([name, text]) => {
                    if (!text) return '';
                    const result = await translator.translate({
                        from: 'es', to: 'en', text, html: name === 'content'
                    });
                    if (!result.target.text.trim()) throw new Error('empty');
                    return result.target.text.trim();
                }));
            };
            const results = await Promise.race([translateFields(), new Promise((_, reject) => {
                timer = setTimeout(() => reject(new Error('timeout')), 120000);
            })]);
            if (inputs.some(([name, es, en]) => spanish(name) !== es || english(name) !== en)) {
                status.textContent = 'El texto cambió durante la traducción. Vuelve a intentarlo.';
                return;
            }
            inputs.forEach(([name, source], i) => {
                field(name, 'en').value = results[i];
                snapshot.set(name, {source, target: english(name)});
            });
            if (fields.some((name, i) => [...english(name)].length > limits[i])) {
                panel.open = true;
                status.textContent = 'La traducción supera la longitud permitida. Acorta el texto en inglés antes de guardar.';
                return;
            }
            panel.open = showPreview;
            status.textContent = showPreview ? 'Traducción lista. Revisa nombres, cifras y enlaces antes de guardar.' : 'Traducción lista. Guardando…';
            success = true;
        } catch {
            status.textContent = 'No se pudo traducir. La noticia sigue en el formulario. Reintenta o desmarca la traducción automática para guardar en español.';
        } finally {
            clearTimeout(timer);
            translator?.delete();
            busy = review.disabled = submit.disabled = false;
        }
        if (success && !showPreview) {
            ready = true;
            form.requestSubmit();
            ready = false;
        }
    }
    review.addEventListener('click', () => translate(true));
    form.addEventListener('submit', event => {
        if (busy) return event.preventDefault();
        if (!auto.checked || ready || !fields.some(pending)) return;
        event.preventDefault();
        translate(false);
    });
})();
