<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['app.url' => 'https://erarealtyrd.com', 'services.search_console.site' => 'https://erarealtyrd.com/']);
    Storage::fake('search-console')->put('client.json', json_encode(['web' => [
        'client_id' => 'test-client', 'client_secret' => 'test-secret',
        'redirect_uris' => ['https://erarealtyrd.com/admin/google/search-console/callback'],
    ]]));
    Http::preventStrayRequests();
    $this->actingAs(userWithRole('super_admin'));
});

it('protege la conexión y rechaza un retorno ajeno', function () {
    $this->get(route('admin.reports.index'))->assertOk()->assertSee('Pendiente de autorización');
    $this->get(route('admin.reports.search-console'))->assertOk()
        ->assertSee('Pendiente de autorización')->assertSee('Conectar con Google');
    $this->post(route('admin.gsc.connect'))->assertRedirect();
    $this->get(route('admin.reports.index'))->assertSee('Esperando autorización de Google');
    $this->get(route('admin.gsc.callback', ['state' => 'invalid', 'code' => 'wrong']))->assertForbidden();
    $this->actingAs(userWithRole('admin'))->post(route('admin.gsc.connect'))->assertForbidden();
    $this->get(route('admin.reports.search-console'))->assertOk()
        ->assertSee('Pendiente de autorización')->assertDontSee('Conectar con Google');
    $this->post(route('admin.gsc.disconnect'))->assertForbidden();
    Storage::disk('search-console')->assertMissing('refresh.enc');
});

it('explica las apariciones sin clics y traduce países y equipos', function () {
    $metrics = ['clicks' => 0, 'impressions' => 36, 'ctr' => 0, 'position' => 11.6];
    $this->view('admin.reports.search-console', [
        'connected' => true, 'error' => null, 'desde' => now()->subDays(29), 'hasta' => now(),
        'data' => [
            'total' => $metrics, 'query' => [],
            'page' => [['keys' => ['https://erarealtyrd.com/']] + $metrics],
            'country' => [['keys' => ['dom']] + $metrics],
            'device' => [['keys' => ['MOBILE']] + $metrics],
        ],
    ])->assertSee('36 veces')->assertSee('todavía no registró clics')->assertSee('11,6')
        ->assertSee('República Dominicana')->assertSee('Celular')->assertSee('Página de inicio')
        ->assertSee('(Porcentaje de apariciones que terminaron en un clic)');
});

it('conecta con PKCE, cifra el permiso, consulta y desconecta', function () {
    $scope = 'https://www.googleapis.com/auth/webmasters.readonly';
    $response = $this->post(route('admin.gsc.connect'))->assertRedirect();
    parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);
    expect($params['scope'])->toBe($scope)->and($params['code_challenge_method'])->toBe('S256');
    Http::fake([
        'oauth2.googleapis.com/token' => Http::sequence()
            ->push(['access_token' => 'first', 'refresh_token' => 'private-refresh', 'scope' => $scope])
            ->push(['access_token' => 'renewed']),
        'www.googleapis.com/*/searchAnalytics/query' => Http::response(['rows' => [[
            'clicks' => 5, 'impressions' => 100, 'ctr' => 0.05, 'position' => 2, 'keys' => ['villa'],
        ]]]),
        'www.googleapis.com/*' => Http::response(['permissionLevel' => 'siteOwner']),
    ]);
    $url = route('admin.gsc.callback', ['state' => $params['state'], 'code' => 'valid']);
    $this->get($url)->assertRedirect(route('admin.reports.search-console'));
    $this->get($url)->assertForbidden();
    $this->get(route('admin.reports.index'))->assertOk()->assertSee('Conectado');
    expect(Storage::disk('search-console')->get('refresh.enc'))->not->toContain('private-refresh');
    $this->get(route('admin.reports.search-console'))->assertOk()->assertSee('5,00 %')->assertSee('villa')->assertSee('Conectado');
    Http::assertSent(fn ($req) => $req->hasHeader('Authorization', 'Bearer renewed'));
    $this->post(route('admin.gsc.disconnect'))->assertRedirect();
    $this->get(route('admin.reports.index'))->assertSee('Pendiente de autorización');
    Storage::disk('search-console')->assertMissing('refresh.enc');
});
