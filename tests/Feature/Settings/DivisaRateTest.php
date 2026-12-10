<?php

use App\Modules\Settings\Services\DivisaRateService;
use App\Modules\Settings\Services\SettingsService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(SettingsSeeder::class);
    $this->settings = app(SettingsService::class);
    $this->settings->setMany([
        'divisa_enabled' => true,
        'divisa_api_key' => 'test-key',
        'divisa_interval_hours' => 6,
        'divisa_rate_side' => 'sell',
        'divisa_last_attempt_at' => null,
    ]);
});

it('actualiza con la tasa elegida del banco central y respeta el intervalo', function () {
    Http::fake(['api.divisa.do/*' => Http::response(['data' => [
        ['entityId' => 'bcrd', 'currency' => 'USD', 'stale' => false, 'buy' => '61.1234', 'sell' => '62.5678'],
    ]])]);

    $service = app(DivisaRateService::class);
    expect($service->updateIfDue())->toBeTrue()
        ->and($this->settings->get('currency_usd_to_dop'))->toBe(62.5678)
        ->and($service->updateIfDue())->toBeFalse();

    Http::assertSentCount(1);
});

it('conserva la tasa anterior cuando falla la consulta', function () {
    $this->settings->set('currency_usd_to_dop', '60.50');
    Http::fake(['api.divisa.do/*' => Http::response([], 503)]);

    expect(app(DivisaRateService::class)->updateIfDue())->toBeFalse()
        ->and($this->settings->get('currency_usd_to_dop'))->toBe(60.5)
        ->and($this->settings->get('divisa_last_error'))->not->toBeNull();
});

it('guarda la clave cifrada y no la expone en el formulario', function () {
    $record = \App\Modules\Settings\Models\Setting::where('key', 'divisa_api_key')->sole();
    expect($record->is_encrypted)->toBeTrue()
        ->and($record->value)->not->toContain('test-key');

    $this->actingAs(userWithRole('super_admin'))
        ->get(route('admin.settings.general'))
        ->assertOk()
        ->assertSee('Actualización automática con Divisa.do')
        ->assertDontSee('test-key');
});
