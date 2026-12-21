<?php

namespace App\Modules\Settings\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DivisaRateService
{
    public function __construct(private SettingsService $settings) {}

    public function nextAttempt(): ?CarbonImmutable
    {
        if (! $this->settings->get('divisa_enabled') || ! $this->settings->raw('divisa_api_key')) {
            return null;
        }

        $last = $this->settings->get('divisa_last_attempt_at');
        $hours = max(1, (int) $this->settings->get('divisa_interval_hours', 6));

        return $last ? CarbonImmutable::parse($last, 'UTC')->addHours($hours) : CarbonImmutable::now('UTC');
    }

    public function updateIfDue(): bool
    {
        return Cache::lock('divisa-rate-update', 60)->get(function () {
            // Otra petición o el programador pudo completar la consulta antes del bloqueo.
            $this->settings->flush();
            $next = $this->nextAttempt();
            if (! $next || $next->isFuture()) {
                return false;
            }

            $this->settings->set('divisa_last_attempt_at', now('UTC')->toIso8601String());

            try {
                $key = $this->settings->raw('divisa_api_key');
                $side = $this->settings->get('divisa_rate_side', 'sell');
                if (! in_array($side, ['buy', 'sell'], true)) {
                    throw new \RuntimeException('Tipo de tasa no válido.');
                }

                $response = Http::connectTimeout(3)->timeout(8)->acceptJson()->withHeaders(['User-Agent' => 'EraRealty/1.0'])
                    ->withToken($key)
                    ->get('https://api.divisa.do/v1/rates', [
                        'currency' => 'USD', 'freshness' => 'current', 'limit' => 100,
                    ])->throw();

                $rates = $response->json('data');
                if (! is_array($rates)) {
                    throw new \RuntimeException('Respuesta de Divisa no válida.');
                }

                $rate = collect($rates)->first(fn ($row) => ($row['entityId'] ?? null) === 'bcrd'
                    && ($row['currency'] ?? null) === 'USD'
                    && ($row['stale'] ?? true) === false);
                $buy = $rate['buy'] ?? null;
                $sell = $rate['sell'] ?? null;
                if (! is_numeric($buy) || (float) $buy < 1 || (float) $buy > 1000
                    || ! is_numeric($sell) || (float) $sell < 1 || (float) $sell > 1000) {
                    throw new \RuntimeException('No hay una tasa vigente del Banco Central.');
                }

                $this->settings->setMany([
                    'divisa_rate_buy' => $buy,
                    'divisa_rate_sell' => $sell,
                    'currency_usd_to_dop' => $side === 'buy' ? $buy : $sell,
                    'currency_rate_updated_at' => now('UTC')->toDateTimeString(),
                    'divisa_last_success_at' => now('UTC')->toIso8601String(),
                    'divisa_last_error' => null,
                ]);

                return true;
            } catch (\Throwable $exception) {
                // No guardar el mensaje HTTP: podria contener datos de la peticion.
                $this->settings->set('divisa_last_error', 'No se pudo actualizar la tasa. Se conserva la última tasa válida.');
                return false;
            }
        }) ?? false;
    }
}
