@php
    use App\Support\PriceBadge;
    $badge = $available ? PriceBadge::available() : PriceBadge::current();
    $kind = $available ? 'available-badge' : 'price-badge';
    [$min, $max] = $available ? [10, 16] : [13, 22];
    $control = 'block h-11 w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-sm';
@endphp
<form id="{{ $kind }}-settings" method="POST" action="{{ route('admin.settings.'.$kind) }}"
      class="mb-md rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow">
    @csrf @method('PUT')
    <h2 class="font-heading text-title-lg">{{ $available ? 'Etiqueta «Disponible»' : 'Precio en las tarjetas de propiedades' }}</h2>
    <p class="mb-sm text-body-md text-on-surface-variant">
        @if ($available) La vista previa muestra las tarjetas y el comparador. En la ficha la letra mide 2 px más.
        @endif
        Los tonos muy claros se oscurecen para mantener el texto blanco legible.
    </p>
    <div class="grid gap-sm md:grid-cols-2">
        <div class="grid grid-cols-2 gap-sm">
            @foreach (['start' => 'Color inicial', 'end' => 'Color final'] as $name => $label)
                <label>{{ $label }}
                    <input class="{{ $control }}" style="cursor:pointer;padding:4px;color-scheme:light" type="color" name="{{ $name }}" value="{{ $badge[$name] }}">
                </label>
            @endforeach
            <div style="grid-column:1 / -1">
                <label for="{{ $kind }}-opacity">Opacidad del fondo</label>
                <output for="{{ $kind }}-opacity">{{ $badge['opacity'] }} %</output>
                <input id="{{ $kind }}-opacity" type="range" name="opacity" min="0" max="100" step="1"
                       value="{{ $badge['opacity'] }}" aria-valuetext="{{ $badge['opacity'] }} %"
                       class="block w-full" style="accent-color:#117f95; height:32px">
                <small>0 % transparente · 100 % opaco</small>
            </div>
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
            <label style="grid-column:1 / -1">Tamaño de letra ({{ $min }} a {{ $max }} px)
                <input type="number" required min="{{ $min }}" max="{{ $max }}" class="{{ $control }}" name="font" value="{{ $badge['font'] }}">
            </label>
        </div>
        <div class="flex flex-col justify-between rounded-xl bg-surface-container p-md" style="min-height:150px;background:linear-gradient(155deg,#f1f5fa 30%,#8296aa 75%,#425873)">
            <span class="text-label-md">Vista previa</span>
            <div class="flex justify-end">
                @if ($available)
                    <x-status-chip :status="\App\Enums\PropertyStatus::Available" />
                @else
                    <x-price-badge>US$ 195,000</x-price-badge>
                @endif
            </div>
        </div>
    </div>
    <div class="mt-md flex flex-wrap items-center gap-sm">
        <button type="submit" class="h-11 rounded-lg bg-primary-container px-md text-label-md font-semibold text-on-primary">{{ $available ? 'Guardar diseño de «Disponible»' : 'Guardar diseño del precio' }}</button>
        <button type="button" class="h-11 rounded-lg border border-outline-variant px-sm text-label-md" data-defaults>Restablecer diseño original</button>
    </div>
</form>
<script>
(() => {
    const form = document.getElementById('{{ $kind }}-settings');
    const style = form.querySelector('[data-price-badge], [data-available-badge]').style;
    const available = @json($available);
    const defaults = @json($available ? PriceBadge::AVAILABLE_DEFAULTS : PriceBadge::DEFAULTS);
    const sizes = @json($available ? PriceBadge::AVAILABLE_SIZES : PriceBadge::SIZES);
    const shapes = @json(PriceBadge::SHAPES);
    const linear = v => v <= 10 ? v / 3294.6 : ((v / 255 + .055) / 1.055) ** 2.4;
    function readable(hex, alpha) {
        const rgb = hex.slice(1).match(/../g).map(n => parseInt(n, 16));
        for (let percent = 100; percent >= 0; percent -= 5) {
            const [r,g,b] = rgb.map(v => Math.round(v * percent / 100));
            if (.2126 * linear(r) + .7152 * linear(g) + .0722 * linear(b) <= .1833) return `rgba(${r},${g},${b},${alpha})`;
        }
    }
    function preview() {
        const fields = form.elements;
        const percent = `${fields.opacity.value} %`;
        form.querySelector('output').value = percent;
        fields.opacity.setAttribute('aria-valuetext', percent);
        const alpha = fields.opacity.valueAsNumber / 100;
        style.background = `linear-gradient(115deg, ${readable(fields.start.value, alpha)}, ${readable(fields.end.value, alpha)})`;
        style.padding = sizes[fields.size.value];
        style.borderRadius = shapes[fields.shape.value];
        if (fields.font.validity.valid) {
            const font = fields.font.valueAsNumber;
            style.fontSize = available ? `${font}px` : `${font / 16}rem`;
            if (available) style.lineHeight = `${font + 4}px`;
        }
    }
    form.addEventListener('input', preview);
    form.querySelector('[data-defaults]').addEventListener('click', () => {
        for (const [name,value] of Object.entries(defaults)) form.elements.namedItem(name).value = value;
        preview();
    });
    preview();
})();
</script>
