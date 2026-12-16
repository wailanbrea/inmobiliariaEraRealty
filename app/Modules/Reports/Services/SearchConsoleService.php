<?php

namespace App\Modules\Reports\Services;

use Google\Auth\OAuth2;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SearchConsoleService
{
    private const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function configured(): bool
    {
        return Storage::disk('search-console')->exists('client.json');
    }

    public function connected(): bool
    {
        return $this->configured() && Storage::disk('search-console')->exists('refresh.enc');
    }

    private function client(): array
    {
        $web = json_decode(Storage::disk('search-console')->get('client.json'), true, 512, JSON_THROW_ON_ERROR)['web'] ?? [];
        $redirect = rtrim(config('app.url'), '/').route('admin.gsc.callback', [], false);
        if (! in_array($redirect, $web['redirect_uris'] ?? [], true) || empty($web['client_id']) || empty($web['client_secret'])) {
            throw new RuntimeException('Cliente OAuth no configurado para este dominio.');
        }

        return ['client_id' => $web['client_id'], 'client_secret' => $web['client_secret'], 'redirect_uri' => $redirect];
    }

    public const ANALYTICS = 'https://www.googleapis.com/auth/analytics.readonly';

    public function authorizationUrl(string $state, string $verifier, bool $analytics = false, bool $offline = true): string
    {
        $client = $this->client();
        $oauth = new OAuth2([
            'authorizationUri' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'clientId' => $client['client_id'],
            'redirectUri' => $client['redirect_uri'],
            'scope' => $analytics ? self::ANALYTICS : self::SCOPE,
            'codeVerifier' => $verifier,
        ]);

        return (string) $oauth->buildFullAuthorizationUri(['state' => $state, 'access_type' => $offline ? 'offline' : 'online', 'prompt' => 'consent']);
    }

    private function siteUrl(): string
    {
        return 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode(config('services.search_console.site'));
    }

    public function exchange(string $code, string $verifier, bool $analytics = false): array
    {
        $token = Http::asForm()->timeout(10)->post(self::TOKEN_URL, $this->client() + [
            'grant_type' => 'authorization_code', 'code' => $code, 'code_verifier' => $verifier,
        ])->throw()->json();
        if (empty($token['access_token']) || ($token['scope'] ?? '') !== ($analytics ? self::ANALYTICS : self::SCOPE)) {
            throw new RuntimeException('Permiso de lectura incompleto.');
        }

        return $token;
    }

    public function refresh(string $encrypted): string
    {
        $credentials = $this->client();
        unset($credentials['redirect_uri']);

        return Http::asForm()->timeout(8)->post(self::TOKEN_URL, $credentials + [
            'grant_type' => 'refresh_token', 'refresh_token' => Crypt::decryptString($encrypted),
        ])->throw()->json('access_token') ?? throw new RuntimeException('OAuth');
    }

    public function authorize(string $code, string $verifier): void
    {
        $token = $this->exchange($code, $verifier);
        if (empty($token['refresh_token'])) {
            throw new RuntimeException('Permiso de renovación incompleto.');
        }
        $site = Http::withToken($token['access_token'])->timeout(10)->get($this->siteUrl())->throw();
        if ($site->json('permissionLevel') !== 'siteOwner') {
            throw new RuntimeException('La cuenta no es propietaria.');
        }
        Storage::disk('search-console')->put('refresh.enc', Crypt::encryptString($token['refresh_token']));
    }

    public function disconnect(): void
    {
        Storage::disk('search-console')->delete('refresh.enc');
    }

    public function report(string $from, string $to): array
    {
        $encrypted = Storage::disk('search-console')->get('refresh.enc');
        $key = 'gsc:'.hash('sha256', implode('|', [$this->siteUrl(), $encrypted, $from, $to]));

        return Cache::remember($key, 900, function () use ($encrypted, $from, $to) {
            $token = $this->refresh($encrypted);
            $url = $this->siteUrl().'/searchAnalytics/query';
            $range = ['startDate' => $from, 'endDate' => $to, 'type' => 'web', 'dataState' => 'all'];
            $client = Http::withToken($token)->connectTimeout(3)->timeout(8);

            // Google omite consultas anónimas: los totales se solicitan sin dimensiones.
            $total = $client->post($url, $range)->throw()->json('rows.0');
            $report = ['total' => $total];
            if ($total) {
                foreach (['query', 'page', 'country', 'device'] as $dimension) {
                    $report[$dimension] = $client->post($url, $range + [
                        'dimensions' => [$dimension], 'rowLimit' => 10,
                    ])->throw()->json('rows', []);
                }
            }

            return $report;
        });
    }
}
