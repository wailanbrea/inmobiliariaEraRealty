@extends('admin.settings.partials.layout')

@section('settings')

@foreach (['price', 'available', 'investment'] as $type)
    @include('admin.settings.partials.price-badge', ['type' => $type])
@endforeach

{{-- Formularios de borrado, fuera del formulario principal para no anidarlos --}}
@foreach (['site_logo', 'site_logo_dark', 'site_favicon'] as $img)
    @if ($images[$img] ?? null)
        <form id="remove_{{ $img }}" method="POST"
              action="{{ route('admin.settings.image.remove', $img) }}" class="hidden">
            @csrf @method('DELETE')
        </form>
    @endif
@endforeach

<form method="POST" action="{{ route('admin.settings.general.update') }}"
      enctype="multipart/form-data" class="space-y-md">
    @csrf @method('PUT')

    {{-- Identidad --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow">
        <h2 class="mb-sm font-heading text-title-lg text-on-surface">
            {{ __('admin/settings.general.heading') }}
        </h2>

        <div class="grid gap-sm md:grid-cols-2">
            <x-admin.field name="site_name" :label="__('admin/settings.general.site_name')"
                           :value="$values['site_name']" required />

            <x-admin.translatable-field name="site_tagline"
                :label="__('admin/settings.general.site_tagline')"
                :translations="$translations['site_tagline']" :locales="$locales" />
        </div>

        <div class="mt-md grid gap-md md:grid-cols-3">
            <x-admin.image-field name="site_logo" :label="__('admin/settings.general.site_logo')"
                :current="$images['site_logo']" :help="__('admin/settings.general.logo_help')" />

            <x-admin.image-field name="site_logo_dark" :label="__('admin/settings.general.site_logo_dark')"
                :current="$images['site_logo_dark']" />

            <x-admin.image-field name="site_favicon" :label="__('admin/settings.general.site_favicon')"
                :current="$images['site_favicon']" :help="__('admin/settings.general.favicon_help')"
                accept="image/png,image/webp,image/svg+xml" />
        </div>
    </section>

    {{-- Contacto --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow">
        <h2 class="mb-sm font-heading text-title-lg text-on-surface">
            {{ __('admin/settings.general.contact_heading') }}
        </h2>

        <div class="grid gap-sm md:grid-cols-2">
            <x-admin.field name="contact_phone" :label="__('admin/settings.general.contact_phone')"
                           :value="$values['contact_phone']" type="tel" placeholder="+1 (809) 000-0000" />

            <x-admin.field name="contact_email" :label="__('admin/settings.general.contact_email')"
                           :value="$values['contact_email']" type="email" />

            <x-admin.field name="contact_form_recipient_email"
                           :label="__('admin/settings.general.contact_form_recipient_email')"
                           :value="$values['contact_form_recipient_email']" type="email"
                           :help="__('admin/settings.general.recipient_help')" />

            <x-admin.field name="contact_address" :label="__('admin/settings.general.contact_address')"
                           :value="$values['contact_address']" />

            <div class="md:col-span-2">
                <x-admin.translatable-field name="contact_schedule"
                    :label="__('admin/settings.general.contact_schedule')"
                    :translations="$translations['contact_schedule']" :locales="$locales" />
            </div>
        </div>
    </section>

    {{-- Redes --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow">
        <h2 class="mb-base font-heading text-title-lg text-on-surface">
            {{ __('admin/settings.general.social_heading') }}
        </h2>
        <p class="mb-sm text-caption text-on-surface-variant">
            {{ __('admin/settings.general.social_help') }}
        </p>

        <div class="grid gap-sm md:grid-cols-2">
            @foreach (['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram',
                       'social_youtube' => 'YouTube', 'social_tiktok' => 'TikTok',
                       'social_linkedin' => 'LinkedIn'] as $key => $label)
                <x-admin.field :name="$key" :label="$label" :value="$values[$key]"
                               type="url" placeholder="https://" />
            @endforeach
        </div>
    </section>

    {{-- Moneda --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow"
             x-data="{ rateAuto: @js((bool) old('divisa_enabled', $values['divisa_enabled'] ?? false)) }">
        <h2 class="mb-base font-heading text-title-lg text-on-surface">
            {{ __('admin/settings.currency.heading') }}
        </h2>
        <p class="mb-sm text-caption text-on-surface-variant">
            {{ __('admin/settings.currency.intro') }}
        </p>

        <div class="grid gap-sm md:grid-cols-2">
            <x-admin.field name="currency_default" :label="__('admin/settings.currency.default')"
                           type="select" :value="$values['currency_default']" required
                           :options="['USD' => 'USD — Dólar estadounidense', 'DOP' => 'DOP — Peso dominicano']" />

            <x-admin.field name="currency_usd_to_dop" :label="__('admin/settings.currency.usd_to_dop')"
                           type="number" step="0.0001" :value="$values['currency_usd_to_dop']" required
                           x-bind:readonly="rateAuto" x-bind:aria-readonly="rateAuto.toString()"
                           :help="__('admin/settings.currency.rate_help')" />
        </div>

        <div class="mt-sm grid gap-sm md:grid-cols-2" aria-label="Tasas de referencia del Banco Central">
            <p class="text-body-md">Compra: <strong>{{ setting('divisa_rate_buy') !== null ? 'RD$ '.number_format((float) setting('divisa_rate_buy'), 4) : 'Aún no disponible' }}</strong></p>
            <p class="text-body-md">Venta: <strong>{{ setting('divisa_rate_sell') !== null ? 'RD$ '.number_format((float) setting('divisa_rate_sell'), 4) : 'Aún no disponible' }}</strong></p>
        </div>

        @if (setting('currency_rate_updated_at'))
            <p class="mt-xs text-caption text-on-surface-variant">
                {{ __('admin/settings.currency.rate_updated', [
                    'date' => \Carbon\Carbon::parse(setting('currency_rate_updated_at'), 'UTC')->timezone('America/Santo_Domingo')->format('d/m/Y H:i'),
                ]) }}
            </p>
        @endif

        @php
            $divisa = app(\App\Modules\Settings\Services\DivisaRateService::class);
            $proximaConsulta = $divisa->nextAttempt();
            $tieneClave = filled(app(\App\Modules\Settings\Services\SettingsService::class)->raw('divisa_api_key'));
        @endphp
        <div class="mt-md space-y-sm border-t border-outline-variant/40 pt-md">
            <h3 class="font-heading text-title-md">Actualización automática con Divisa.do</h3>
            <p class="text-body-md text-on-surface-variant">Referencia del Banco Central. Las consultas se distribuyen durante el mes; se conserva la última tasa válida si falla el servicio.</p>
            <input type="hidden" name="divisa_enabled" value="0">
            <label class="flex items-center gap-xs">
                <input type="checkbox" name="divisa_enabled" value="1" x-model="rateAuto" @checked(old('divisa_enabled', $values['divisa_enabled'] ?? false))>
                Activar actualización automática
            </label>
            <div class="grid gap-sm md:grid-cols-2">
                <x-admin.field name="divisa_interval_hours" label="Intervalo entre consultas" type="select"
                    :value="$values['divisa_interval_hours'] ?? 6" :options="[1 => 'Cada hora', 2 => 'Cada 2 horas', 3 => 'Cada 3 horas', 6 => 'Cada 6 horas', 12 => 'Cada 12 horas', 24 => 'Cada 24 horas']" />
                <x-admin.field name="divisa_rate_side" label="Tasa del Banco Central" type="select"
                    :value="$values['divisa_rate_side'] ?? 'sell'" :options="['sell' => 'Venta', 'buy' => 'Compra']" />
                <x-admin.field name="divisa_api_key" label="Clave API de Divisa.do" type="password" autocomplete="new-password"
                    :help="$tieneClave ? 'Hay una clave guardada. Déjalo vacío para conservarla.' : 'Introduce la clave para activar la consulta automática.'" />
            </div>
            @if ($proximaConsulta)
                <p class="text-caption text-on-surface-variant">Al vencer el intervalo, la primera visita al sitio o al panel actualiza la tasa. Si Divisa.do no responde, se conserva la última tasa válida.</p>
                <div x-data="{ seconds: 0, timer: null, init() { const target = Date.parse(this.$el.dataset.next); const tick = () => { this.seconds = Math.max(0, Math.ceil((target - Date.now()) / 1000)) }; tick(); this.timer = setInterval(tick, 1000) }, destroy() { clearInterval(this.timer) } }"
                     data-next="{{ $proximaConsulta->toIso8601String() }}" class="text-body-md text-on-surface-variant">
                    Próxima consulta: <strong x-text="seconds > 0 ? Math.floor(seconds / 3600) + ' h ' + Math.floor(seconds % 3600 / 60) + ' min ' + seconds % 60 + ' s' : 'pendiente de ejecución'"></strong>
                    <span> · {{ $proximaConsulta->timezone('America/Santo_Domingo')->format('d/m/Y H:i') }} (hora dominicana)</span>
                </div>
            @else
                <p class="text-body-md text-on-surface-variant">Activa la actualización e introduce la clave para programar la próxima consulta.</p>
            @endif
            @if (setting('divisa_last_success_at'))
                <p class="text-caption text-on-surface-variant">Última consulta exitosa: {{ \Carbon\Carbon::parse(setting('divisa_last_success_at'))->timezone('America/Santo_Domingo')->format('d/m/Y H:i') }} (hora dominicana).</p>
            @endif
            @if (setting('divisa_last_error'))
                <p role="alert" class="text-body-md text-error">{{ setting('divisa_last_error') }}</p>
            @endif
        </div>
    </section>

    {{-- Pie --}}
    <section class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow">
        <h2 class="mb-sm font-heading text-title-lg text-on-surface">
            {{ __('admin/settings.general.footer_heading') }}
        </h2>

        <div class="grid gap-sm md:grid-cols-2">
            <x-admin.translatable-field name="footer_text"
                :label="__('admin/settings.general.footer_text')" type="textarea"
                :translations="$translations['footer_text']" :locales="$locales" />

            <x-admin.translatable-field name="footer_copyright"
                :label="__('admin/settings.general.footer_copyright')"
                :translations="$translations['footer_copyright']" :locales="$locales" />
        </div>
    </section>

    <div class="sticky bottom-0 flex justify-end border-t border-outline-variant/40
                bg-surface/95 py-sm backdrop-blur">
        <button type="submit"
                class="flex items-center gap-xs rounded-lg bg-primary-container px-md py-xs
                       text-label-md font-semibold text-on-primary shadow-sm
                       transition-all hover:shadow-ambient-hover">
            <span class="material-symbols-outlined text-[20px]">save</span>
            {{ __('admin/settings.save') }}
        </button>
    </div>
</form>

@endsection
