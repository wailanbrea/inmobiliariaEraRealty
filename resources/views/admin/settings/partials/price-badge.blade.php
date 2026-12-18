@php
    use App\Support\PriceBadge;
    $badge = PriceBadge::current();
    $control = 'block h-11 w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-sm';
@endphp
<form id="price-badge-settings" method="POST" action="{{ route('admin.settings.price-badge') }}"
      class="mb-md rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow">
    @csrf @method('PUT')
    <h2 class="font-heading text-title-lg">Precio en las tarjetas de propiedades</h2>
    <p class="mb-sm text-body-md text-on-surface-variant">Así se verá el precio sobre las fotos en todo el sitio. Los tonos muy claros se oscurecen para mantener el texto blanco legible.</p>
    <div class="grid gap-sm md:grid-cols-2">
        <div class="grid grid-cols-2 gap-sm">
            @foreach (['start' => 'Color inicial', 'end' => 'Color final'] as $name => $label)
                <label>{{ $label }}
                    <input class="{{ $control }}" style="cursor:pointer;padding:4px;color-scheme:light" type="color" name="{{ $name }}" value="{{ $badge[$name] }}">
                </label>
            @endforeach
            @foreach (['shape' => ['Forma', ['oval' => 'Ovalada', 'rounded' => 'Esquinas redondeadas', 'rectangle' => 'Rectangular']],
                       'size' => ['Tamaño del recuadro', ['small' => 'Pequeño', 'medium' => 'Mediano', 'large' => 'Grande']]] as $name => [$label, $options])
                <label style="min-width:0">{{ $label }}
                    <select name="{{ $name }}" class="{{ $control }}">
                        @foreach ($options as $value => $text)
                            <option value="{{ $value }}" @selected($badge[$name] === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <label style="grid-column:1 / -1">Tamaño de letra (13 a 22 px)
                <input type="number" required min="13" max="22" class="{{ $control }}" name="font" value="{{ $badge['font'] }}">
            </label>
        </div>
        <div class="flex flex-col justify-between rounded-xl bg-surface-container p-md" style="min-height:150px">
            <span class="text-label-md">Vista previa</span>
            <div class="flex justify-end"><x-price-badge>US$ 195,000</x-price-badge></div>
        </div>
    </div>
    <div class="mt-md flex flex-wrap items-center gap-sm">
        <button type="submit" class="h-11 rounded-lg bg-primary-container px-md text-label-md font-semibold text-on-primary">Guardar diseño del precio</button>
        <button type="button" class="h-11 rounded-lg border border-outline-variant px-sm text-label-md" data-defaults>Restablecer diseño original</button>
    </div>
</form>
<script>
(() => {
    const form = document.getElementById('price-badge-settings');
    const style = form.querySelector('[data-price-badge]').style;
    const defaults = @json(PriceBadge::DEFAULTS);
    const sizes = @json(PriceBadge::SIZES);
    const shapes = @json(PriceBadge::SHAPES);
    const linear = v => v <= 10 ? v / 3294.6 : ((v / 255 + .055) / 1.055) ** 2.4;
    function readable(hex) {
        const rgb = hex.slice(1).match(/../g).map(n => parseInt(n, 16));
        for (let percent = 100; percent >= 0; percent -= 5) {
            const [r,g,b] = rgb.map(v => Math.round(v * percent / 100));
            if (.2126 * linear(r) + .7152 * linear(g) + .0722 * linear(b) <= .1833) return `rgb(${r},${g},${b})`;
        }
    }
    function preview() {
        const fields = form.elements;
        style.background = `linear-gradient(115deg, ${readable(fields.start.value)}, ${readable(fields.end.value)})`;
        style.padding = sizes[fields.size.value];
        style.borderRadius = shapes[fields.shape.value];
        if (fields.font.validity.valid) style.fontSize = `${fields.font.value / 16}rem`;
    }
    form.addEventListener('input', preview);
    form.querySelector('[data-defaults]').addEventListener('click', () => {
        for (const [name,value] of Object.entries(defaults)) form.elements.namedItem(name).value = value;
        preview();
    });
    preview();
})();
</script>
