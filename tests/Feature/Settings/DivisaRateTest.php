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
        ->and($this->settings->get('divisa_rate_buy'))->toBe(61.1234)
        ->and($this->settings->get('divisa_rate_sell'))->toBe(62.5678)
        ->and($service->updateIfDue())->toBeFalse();

    Http::assertSentCount(1);
});

it('usa la tasa consultada en modo automatico y admite una tasa manual al desactivarlo', function () {
    $this->settings->setMany(['divisa_rate_buy' => '61.1234', 'divisa_rate_sell' => '62.5678']);
    $admin = userWithRole('super_admin');
    $data = ['site_name' => 'ERA', 'currency_default' => 'USD', 'currency_usd_to_dop' => '99',
        'divisa_enabled' => '1', 'divisa_interval_hours' => '6', 'divisa_rate_side' => 'buy'];

    $this->actingAs($admin)->put(route('admin.settings.general.update'), $data)->assertSessionHasNoErrors();
    expect($this->settings->get('currency_usd_to_dop'))->toBe(61.1234);

    $data['divisa_enabled'] = '0';
    $data['currency_usd_to_dop'] = '60.25';
    $this->put(route('admin.settings.general.update'), $data)->assertSessionHasNoErrors();
    expect($this->settings->get('currency_usd_to_dop'))->toBe(60.25);
});

it('conserva la tasa anterior cuando falla la consulta', function () {
    $this->settings->set('currency_usd_to_dop', '60.50');
    Http::fake(['api.divisa.do/*' => Http::response([], 503)]);

    expect(app(DivisaRateService::class)->updateIfDue())->toBeFalse()
        ->and($this->settings->get('currency_usd_to_dop'))->toBe(60.5)
        ->and($this->settings->get('divisa_last_error'))->not->toBeNull();
});

it('muestra venta y compra por separado en el encabezado público', function () {
    Http::fake(['api.divisa.do/*' => Http::response([], 503)]);
    $this->settings->setMany([
        'divisa_rate_sell' => '62.5678',
        'divisa_rate_buy' => '61.1234',
        'currency_usd_to_dop' => '60.25',
    ]);

    $this->get('/informate')
        ->assertOk()
        ->assertSeeInOrder(['Venta USD', 'RD$ 62.57', 'Compra USD', 'RD$ 61.12'])
        ->assertDontSee('RD$ 60.25');

    $this->get('/en/insights')
        ->assertOk()
        ->assertSeeInOrder(['USD sell', 'RD$ 62.57', 'USD buy', 'RD$ 61.12']);
});

it('guarda la clave cifrada y no la expone en el formulario', function () {
    Http::fake(['api.divisa.do/*' => Http::response([], 503)]);
    $record = \App\Modules\Settings\Models\Setting::where('key', 'divisa_api_key')->sole();
    expect($record->is_encrypted)->toBeTrue()
        ->and($record->value)->not->toContain('test-key');

    $this->actingAs(userWithRole('super_admin'))
        ->get(route('admin.settings.general'))
        ->assertOk()
        ->assertSee('Actualización automática con Divisa.do')
        ->assertDontSee('test-key');
});

it('actualiza al visitar el sitio o el panel solo al vencer el intervalo', function () {
    Http::fake(['api.divisa.do/*' => Http::response(['data' => [
        ['entityId' => 'bcrd', 'currency' => 'USD', 'stale' => false, 'buy' => 60.6734, 'sell' => 61.1783],
    ]])]);
    $this->get('/informate')->assertOk()->assertSee('RD$ 61.18')->assertSee('RD$ 60.67');
    $this->actingAs(userWithRole('super_admin'))->get(route('admin.settings.general'))->assertOk()->assertSee('61.1783');
    Http::assertSentCount(1);
    $this->travel(361)->minutes();
    $this->get(route('admin.settings.general'))->assertOk()->assertSee('60.6734');
    Http::assertSentCount(2);
});
