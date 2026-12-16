<?php

use App\Modules\Reports\Services\SearchConsoleService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['app.url' => 'https://erarealtyrd.com']);
    Storage::fake('activity');
    $disk = Storage::fake('search-console');
    $disk->put('client.json', json_encode(['web' => [
        'client_id' => 'client', 'client_secret' => 'secret',
        'redirect_uris' => ['https://erarealtyrd.com/admin/google/search-console/callback'],
    ]]));
    $disk->put('refresh.enc', 'other-permission');
    Http::preventStrayRequests();
    $this->actingAs(userWithRole('super_admin'));
});

it('vincula solo el flujo de ERA, renueva y comparte las nueve lecturas sin divulgar el permiso', function () {
    $start = $this->post(route('admin.gsc.analytics.connect'), ['offline' => 1])->assertRedirect();
    parse_str(parse_url($start->headers->get('Location'), PHP_URL_QUERY), $params);
    expect($params['scope'])->toBe(SearchConsoleService::ANALYTICS)
        ->and($params['code_challenge_method'])->toBe('S256')->and($params['access_type'])->toBe('offline');
    Http::fake([
        'oauth2.googleapis.com/token' => Http::sequence()
            ->push(['access_token' => 'first', 'refresh_token' => 'private-refresh', 'scope' => SearchConsoleService::ANALYTICS])
            ->push(['access_token' => 'new-access']),
        'analyticsadmin.googleapis.com/v1beta/accountSummaries*' => Http::response(['accountSummaries' => [[
            'propertySummaries' => [['property' => 'properties/123']],
        ]]]),
        'analyticsadmin.googleapis.com/v1beta/properties/123/dataStreams*' => Http::response(['dataStreams' => [
            ['name' => 'properties/123/dataStreams/11', 'webStreamData' => ['defaultUri' => 'https://other.example', 'measurementId' => 'G-OTHER']],
            ['name' => 'properties/123/dataStreams/22', 'webStreamData' => ['defaultUri' => 'https://erarealtyrd.com/', 'measurementId' => 'G-EXAMPLE']],
        ]]),
        'analyticsdata.googleapis.com/v1beta/properties/123:runRealtimeReport' => fn ($req) =>
            ($req['dimensions'][0]['name'] ?? null) === 'city' ? Http::response([], 429) :
                Http::response(['rows' => [['metricValues' => [['value' => '7']]]]]),
    ]);
    $url = route('admin.gsc.callback', ['state' => $params['state'], 'code' => 'valid']);
    $this->travel(14)->minutes();
    $this->get($url)->assertRedirect(route('admin.reports.visitors'))->assertSessionHas('ga4_message', 'Google Analytics conectado.');
    $this->get($url)->assertForbidden();
    expect(Storage::disk('search-console')->get('analytics.json'))->not->toContain('private-refresh');
    $this->get(route('admin.reports.visitors'))->assertOk()->assertSee('Usuarios activos por minuto')->assertDontSee('private-refresh');
    $this->getJson(route('admin.reports.visitors.analytics'))->assertOk()->assertJsonPath('short.0.1', 7)
        ->assertJsonMissingPath('cities')->assertJsonCount(8)->assertDontSee('new-access');
    $this->getJson(route('admin.reports.visitors.analytics'))->assertOk();
    Http::assertSentCount(14);
    Http::assertSent(fn ($req) => $req->hasHeader('Authorization', 'Bearer new-access') && $req['minuteRanges'][0]['startMinutesAgo'] === 4
        && $req['dimensionFilter']['filter']['stringFilter']['value'] === '22');
    $this->get('/')->assertDontSee('G-EXAMPLE');
    auth()->logout();
    $this->get('/')->assertOk()->assertSee('G-EXAMPLE')->assertDontSee('G-OTHER');
    $this->actingAs(userWithRole('super_admin'))->post(route('admin.gsc.analytics.disconnect'))->assertRedirect();
    Storage::disk('search-console')->assertMissing('analytics.json');
    expect(Storage::disk('search-console')->get('refresh.enc'))->toBe('other-permission');
});

it('permite reiniciar un intento vencido sin canjear ni reutilizar el código', function () {
    Http::fake();
    $start = $this->post(route('admin.gsc.analytics.connect'))->assertRedirect();
    parse_str(parse_url($start->headers->get('Location'), PHP_URL_QUERY), $params);
    $this->travel(31)->minutes();
    $url = route('admin.gsc.callback', ['state' => $params['state'], 'code' => 'expired']);
    $this->get($url)->assertRedirect(route('admin.reports.visitors'))
        ->assertSessionHas('ga4_message', fn ($message) => str_contains($message, 'Venció'));
    $this->get($url)->assertForbidden();
    Http::assertNothingSent();
});

it('limita la configuración al superadministrador y rechaza un dominio ajeno', function () {
    $start = $this->post(route('admin.gsc.analytics.connect'), ['property' => '123'])->assertRedirect();
    parse_str(parse_url($start->headers->get('Location'), PHP_URL_QUERY), $params);
    expect($params['access_type'])->toBe('online');
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'first', 'scope' => SearchConsoleService::ANALYTICS]),
        'analyticsadmin.googleapis.com/*' => Http::response(['dataStreams' => [
            ['name' => 'properties/123/dataStreams/22', 'webStreamData' => ['defaultUri' => 'https://erarealtyrd.com.example/', 'measurementId' => 'G-OTHER']],
        ]]),
    ]);
    $this->get(route('admin.gsc.callback', ['state' => $params['state'], 'code' => 'valid']))
        ->assertSessionMissing('ga4.access')->assertSessionHas('ga4_message', fn ($message) => str_contains($message, 'flujo'));
    Storage::disk('search-console')->assertMissing('analytics.json');
    $this->actingAs(userWithRole('admin'))->post(route('admin.gsc.analytics.connect'))->assertForbidden();
    $this->post(route('admin.gsc.analytics.disconnect'))->assertForbidden();
});
