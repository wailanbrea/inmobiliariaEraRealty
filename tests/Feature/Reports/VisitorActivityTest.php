<?php

use App\Modules\Reports\Services\VisitorActivity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('activity');
    $this->travelTo(Carbon::parse('2026-12-15 14:00:00', VisitorActivity::ZONE));
});

it('separa navegadores, entradas y páginas sin duplicar señales ni pestañas', function () {
    $service = app(VisitorActivity::class);
    $send = fn ($id, $view = true) => $service->record(hash('sha256', $id), '/', $view, 'Google', 'Celular', 'DO');
    $send('a');
    $send('a');
    $send('a', false);
    $send('b');
    expect($service->online())->toBe(2);
    $this->travel(5)->minutes();
    expect($service->online())->toBe(0);
    $send('a', false);
    $this->travel(31)->minutes();
    $send('a');
    $today = now(VisitorActivity::ZONE)->startOfDay();
    $summary = $service->summary($today, $today);
    expect($summary)->toMatchArray(['today' => 2, 'month' => 2, 'visitors' => 2, 'visits' => 3, 'views' => 4, 'online' => 1]);
    expect($summary['groups']['hours'])->toBe([14 => 3]);
    $this->travel(1)->day();
    $send('a');
    $summary = $service->summary($today, $today->copy()->addDay());
    expect($summary['daily'])->toBe(['2026-12-15' => 2, '2026-12-16' => 1]);
    expect($summary['visitors'])->toBe(2);
    $this->actingAs(userWithRole('admin'))->getJson(route('admin.reports.visitors.live'))->assertExactJson(['online' => 1]);
    $this->travel(1)->day();
    $third = now(VisitorActivity::ZONE)->startOfDay();
    expect($service->summary($third, $third))->toMatchArray(['previous' => 1, 'visitors' => 0, 'month' => 2]);
    $this->get(route('admin.reports.visitors'))
        ->assertOk()->assertSee('Actividad de visitantes')->assertSee('Google')->assertSee('Celular')->assertSee('14:00');
    $this->getJson(route('admin.reports.visitors.live'))->assertExactJson(['online' => 0]);
});

it('solo recibe páginas firmadas y excluye robots, señales de privacidad y administradores', function () {
    $event = ['page' => '/', 'signature' => hash_hmac('sha256', 'activity:/', config('app.key')), 'view' => true, 'source' => 'Google'];
    $url = route('activity.record');
    $this->getJson(route('admin.reports.visitors.live'))->assertUnauthorized();
    $this->postJson($url, $event, ['User-Agent' => 'Googlebot'])->assertNoContent();
    $this->postJson($url, $event, ['User-Agent' => 'Mozilla', 'Sec-GPC' => '1'])->assertNoContent();
    Storage::disk('activity')->assertMissing('presence.json');
    $this->postJson($url, ['page' => '/admin'] + $event, ['User-Agent' => 'Mozilla'])->assertForbidden();
    $this->postJson($url, $event, ['User-Agent' => 'Mozilla iPhone', 'CF-IPCountry' => 'DO'])
        ->assertNoContent()->assertCookie('era_visitor');
    $this->actingAs(userWithRole('super_admin'))->postJson($url, $event, ['User-Agent' => 'Mozilla'])->assertNoContent();
    $this->get(route('admin.reports.visitors'))->assertOk()->assertSee('Celular')->assertSee('data-country="DO"', false);
    $this->get(route('admin.reports.index'))->assertOk()->assertSee('Actividad de visitantes');
    $day = json_decode(Storage::disk('activity')->get('2026-12-15.json'), true);
    expect($day['pages'])->toBe(['/' => 1]);
});

it('muestra el informe sin inventar visitas antes de instalarse', function () {
    $this->actingAs(userWithRole('admin'))->get(route('admin.reports.visitors'))
        ->assertOk()->assertSee('Aún no se han registrado visitas');
});
