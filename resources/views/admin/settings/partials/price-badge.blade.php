@php
    use App\Support\PriceBadge;
    [$badge, $defaults, $heading, $save] = match ($type) {
        'available' => [PriceBadge::available(), PriceBadge::AVAILABLE_DEFAULTS, 'Etiqueta «Disponible»', 'Guardar diseño de «Disponible»'],
        'investment' => [PriceBadge::investment(), PriceBadge::INVESTMENT_DEFAULTS, 'Etiqueta «Inversión / Investment»', 'Guardar diseño de «Investment»'],
        default => [PriceBadge::current(), PriceBadge::DEFAULTS, 'Precio en las tarjetas de propiedades', 'Guardar diseño del precio'],
    };
    $kind = $type.'-badge';
    $compact = $type !== 'price';
    [$min, $max] = $compact ? [10, 16] : [13, 22];
    $control = 'block h-11 w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-sm';
@endphp
<form id="{{ $kind }}-settings" method="POST" action="{{ route('admin.settings.'.$kind) }}"
      class="mb-md rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow">
    @csrf @method('PUT')
    <h2 class="font-heading text-title-lg">{{ $heading }}</h2>
    <p class="mb-sm text-body-md text-on-surface-variant">
        La posición se aplica sobre la foto de la tarjeta. Si dos etiquetas comparten esquina, se colocan una debajo de otra.
        @if ($type === 'available') En la ficha la letra mide 2 px más. @endif
        Con letras blancas, los fondos muy claros se oscurecen automáticamente.
    </p>
    <div class="grid gap-sm md:grid-cols-2">
        <div class="grid grid-cols-2 gap-sm">
            @foreach (['start' => 'Color inicial', 'end' => 'Color final', 'text' => 'Color de las letras'] as $name => $label)
                <label>{{ $label }}
                    <input class="{{ $control }}" style="cursor:pointer;padding:4px;color-scheme:light" type="color" name="{{ $name }}" value="{{ $badge[$name] }}">
                </label>
            @endforeach
            <label style="min-width:0">Posición
                <select name="position" class="{{ $control }}">
                    @foreach (PriceBadge::POSITIONS as $value => $label)
                        <option value="{{ $value }}" @selected($badge['position'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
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
        <div class="flex flex-col gap-xs">
            <span class="text-label-md">Vista previa</span>
            <div data-preview class="flex rounded-xl p-sm" style="aspect-ratio:3/2;background:linear-gradient(155deg,#f1f5fa 30%,#8296aa 75%,#425873)">
                @if ($type === 'available')
                    <x-status-chip :status="\App\Enums\PropertyStatus::Available" />
                @elseif ($type === 'investment')
                    <x-investment-badge />
                @else
                    <x-price-badge>US$ 195,000</x-price-badge>
                @endif
            </div>
        </div>
    </div>
    <div class="mt-md flex flex-wrap items-center gap-sm">
        <button type="submit" class="h-11 rounded-lg bg-primary-container px-md text-label-md font-semibold text-on-primary">{{ $save }}</button>
        <button type="button" class="h-11 rounded-lg border border-outline-variant px-sm text-label-md" data-defaults>Restablecer diseño original</button>
    </div>
</form>
<script>
(() => {
    const form = document.getElementById('{{ $kind }}-settings');
    const frame = form.querySelector('[data-preview]');
    const style = frame.firstElementChild.style;
    const compact = @json($compact);
    const defaults = @json($defaults);
    const sizes = @json($compact ? PriceBadge::AVAILABLE_SIZES : PriceBadge::SIZES);
    const shapes = @json(PriceBadge::SHAPES);
    const linear = v => v <= 10 ? v / 3294.6 : ((v / 255 + .055) / 1.055) ** 2.4;
    function readable(hex, alpha) {
        const rgb = hex.slice(1).match(/../g).map(n => parseInt(n, 16));
        for (let percent = 100; percent >= 0; percent -= 5) {
            const [r,g,b] = rgb.map(v => Math.round(v * percent / 100));
            if (form.elements.text.value !== '#ffffff' || .2126 * linear(r) + .7152 * linear(g) + .0722 * linear(b) <= .1833) return `rgba(${r},${g},${b},${alpha})`;
        }
    }
    function preview() {
        const fields = form.elements;
        style.color = fields.text.value;
        frame.style.alignItems = fields.position.value.startsWith('top') ? 'flex-start' : 'flex-end';
        frame.style.justifyContent = fields.position.value.endsWith('left') ? 'flex-start' : 'flex-end';
        const percent = `${fields.opacity.value} %`;
        form.querySelector('output').value = percent;
        fields.opacity.setAttribute('aria-valuetext', percent);
        const alpha = fields.opacity.valueAsNumber / 100;
        style.background = `linear-gradient(115deg, ${readable(fields.start.value, alpha)}, ${readable(fields.end.value, alpha)})`;
        style.padding = sizes[fields.size.value];
        style.borderRadius = shapes[fields.shape.value];
        if (fields.font.validity.valid) {
            const font = fields.font.valueAsNumber;
            style.fontSize = compact ? `${font}px` : `${font / 16}rem`;
            if (compact) style.lineHeight = `${font + 4}px`;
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
