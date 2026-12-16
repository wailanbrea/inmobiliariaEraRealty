<?php

namespace App\Modules\Reports\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GoogleAnalytics
{
    private const FILE = 'analytics.json';

    private const REPORTS = [
        'short' => [null, ['activeUsers']],
        'totals' => [null, ['activeUsers', 'screenPageViews', 'keyEvents']],
        'minute' => ['minutesAgo', ['activeUsers']],
        'countries' => ['countryId', ['activeUsers']],
        'cities' => ['city', ['activeUsers']],
        'devices' => ['deviceCategory', ['activeUsers']],
        'pages' => ['unifiedScreenName', ['screenPageViews']],
        'events' => ['eventName', ['eventCount', 'keyEvents']],
        'audiences' => ['audienceName', ['activeUsers']],
    ];

    public function __construct(private SearchConsoleService $google) {}

    private function saved(): ?array
    {
        $disk = Storage::disk('search-console');

        return $disk->exists(self::FILE) ? json_decode($disk->get(self::FILE), true) : null;
    }

    private function connection(): ?array
    {
        $temporary = session('ga4.access');
        if ($temporary && $temporary['user'] === auth()->id() && $temporary['expires'] > time()) {
            return $temporary;
        }

        return $this->saved();
    }

    public function status(): array
    {
        $connection = $this->connection();

        return [
            'property' => $connection['property'] ?? null,
            'temporary' => isset($connection['access']),
            'configured' => $this->google->configured(),
            'measurement' => $connection['measurement'] ?? null,
        ];
    }

    public function tag(): ?string
    {
        $tag = $this->saved()['measurement'] ?? setting('seo_google_analytics_id');

        return preg_match('/^G-[A-Z0-9]+$/D', (string) $tag) ? $tag : null;
    }

    // Solo aceptar flujos web del dominio de ERA; nunca elegir la primera
    // propiedad de una cuenta que también administra otros sitios.
    private function stream(string $access, ?string $property): array
    {
        $api = Http::withToken($access)->timeout(6)->baseUrl('https://analyticsadmin.googleapis.com/v1beta');
        $properties = [];
        if ($property) {
            $properties[] = 'properties/'.$property;
        } else {
            $accounts = $api->get('accountSummaries', ['pageSize' => 200])->throw()->json('accountSummaries', []);
            foreach ($accounts as $account) {
                foreach ($account['propertySummaries'] ?? [] as $item) {
                    $properties[] = $item['property'];
                }
            }
            if (count($properties) > 12) {
                throw new RuntimeException('Indica el ID numérico de la propiedad.', 409);
            }
        }
        $matches = [];
        foreach ($properties as $name) {
            if (! preg_match('#^properties/(\d+)$#D', $name, $id)) {
                continue;
            }
            $response = $api->get($name.'/dataStreams', ['pageSize' => 200]);
            if (! $property && $response->forbidden() && $response->json('error.details.0.reason') !== 'SERVICE_DISABLED') {
                continue;
            }
            foreach ($response->throw()->json('dataStreams', []) as $stream) {
                $web = $stream['webStreamData'] ?? [];
                $host = strtolower((string) parse_url($web['defaultUri'] ?? '', PHP_URL_HOST));
                if (in_array($host, ['erarealtyrd.com', 'www.erarealtyrd.com'], true)
                    && preg_match('#/dataStreams/(\d+)$#D', $stream['name'] ?? '', $streamId)
                    && preg_match('/^G-[A-Z0-9]+$/D', $web['measurementId'] ?? '')) {
                    $matches[$web['measurementId']] = [
                        'property' => $id[1], 'measurement' => $web['measurementId'], 'stream' => $streamId[1],
                    ];
                }
            }
        }
        $selected = setting('seo_google_analytics_id');
        if (isset($matches[$selected])) {
            return $matches[$selected];
        }
        if (count($matches) !== 1) {
            throw new RuntimeException('No se encontró un único flujo de ERA.', 409);
        }

        return reset($matches);
    }

    private function url(string $property): string
    {
        return "https://analyticsdata.googleapis.com/v1beta/properties/{$property}:runRealtimeReport";
    }

    private function filter(string $stream): array
    {
        return ['filter' => ['fieldName' => 'streamId', 'stringFilter' => ['matchType' => 'EXACT', 'value' => $stream]]];
    }

    public function authorize(string $code, array $flow): void
    {
        $token = $this->google->exchange($code, $flow['verifier'], true);
        $stream = $this->stream($token['access_token'], $flow['property']);
        Http::withToken($token['access_token'])->timeout(8)->post($this->url($stream['property']), [
            'metrics' => [['name' => 'activeUsers']],
            'dimensionFilter' => $this->filter($stream['stream']),
        ])->throw();
        if ($flow['offline']) {
            if (empty($token['refresh_token'])) {
                throw new RuntimeException('Falta permiso de renovación.');
            }
            $stream['refresh'] = Crypt::encryptString($token['refresh_token']);
            Storage::disk('search-console')->put(self::FILE, json_encode($stream, JSON_THROW_ON_ERROR));
            session()->forget('ga4.access');
        } else {
            session()->put('ga4.access', $stream + [
                'user' => $flow['user'], 'access' => Crypt::encryptString($token['access_token']),
                'expires' => time() + ($token['expires_in'] ?? 3600) - 60,
            ]);
        }
    }

    public function disconnect(): void
    {
        if (! isset($this->connection()['access'])) {
            Storage::disk('search-console')->delete(self::FILE);
        }
        session()->forget(['ga4.access', 'ga4.flow']);
    }

    public function realtime(): array
    {
        $connection = $this->connection() ?? throw new RuntimeException('Sin conexión.');
        $key = hash('sha256', $connection['access'] ?? $connection['refresh']);

        return Cache::remember('ga4:live:'.$key, 28, function () use ($connection, $key) {
            $access = $connection['access'] ?? Cache::remember('ga4:token:'.$key, 3000,
                fn () => Crypt::encryptString($this->google->refresh($connection['refresh'])));
            $token = Crypt::decryptString($access);
            $responses = Http::pool(function (Pool $pool) use ($connection, $token) {
                foreach (self::REPORTS as $name => [$dimension, $metrics]) {
                    $pool->as($name)->withToken($token)->connectTimeout(3)->timeout(8)->post($this->url($connection['property']), [
                        'dimensions' => $dimension ? [['name' => $dimension]] : [],
                        'dimensionFilter' => $this->filter($connection['stream']),
                        'metrics' => array_map(fn ($metric) => ['name' => $metric], $metrics),
                        'minuteRanges' => [['startMinutesAgo' => $name === 'short' ? 4 : 29, 'endMinutesAgo' => 0]],
                        'limit' => '1000',
                    ]);
                }
            }, 3);
            $data = [];
            foreach ($responses as $name => $response) {
                if (! $response instanceof Response || ! $response->successful()) {
                    if ($response instanceof Response && $response->unauthorized()) {
                        Cache::forget('ga4:token:'.$key);
                    }
                    continue;
                }
                $data[$name] = array_map(fn ($row) => [
                    $row['dimensionValues'][0]['value'] ?? null,
                    ...array_map('intval', array_column($row['metricValues'], 'value')),
                ], $response->json('rows', []));
            }
            if (! $data) {
                throw new RuntimeException('No se pudo leer GA4.');
            }

            return $data;
        });
    }
}
