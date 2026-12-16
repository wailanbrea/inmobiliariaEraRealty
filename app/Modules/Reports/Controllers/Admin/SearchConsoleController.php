<?php

namespace App\Modules\Reports\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Services\GoogleAnalytics;
use App\Modules\Reports\Services\SearchConsoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SearchConsoleController extends Controller
{
    public function connect(Request $request, SearchConsoleService $google): RedirectResponse
    {
        $flow = [
            'state' => bin2hex(random_bytes(32)),
            'verifier' => bin2hex(random_bytes(48)),
            'user' => $request->user()->getKey(),
            'expires' => now()->addMinutes(10)->timestamp,
        ];
        $request->session()->put('gsc.flow', $flow);

        return redirect()->away($google->authorizationUrl($flow['state'], $flow['verifier']));
    }

    public function connectAnalytics(Request $request, SearchConsoleService $google): RedirectResponse
    {
        $request->validate(['property' => ['nullable', 'regex:/^[1-9][0-9]{0,14}$/D'], 'offline' => 'sometimes|boolean']);
        $flow = [
            'state' => 'ga4.'.bin2hex(random_bytes(32)), 'verifier' => bin2hex(random_bytes(48)),
            'user' => $request->user()->getKey(), 'expires' => now()->addMinutes(30)->timestamp,
            'property' => $request->input('property'), 'offline' => $request->boolean('offline'),
        ];
        $request->session()->put('ga4.flow', $flow);

        return redirect()->away($google->authorizationUrl($flow['state'], $flow['verifier'], true, $flow['offline']));
    }

    public function disconnectAnalytics(GoogleAnalytics $analytics): RedirectResponse
    {
        $analytics->disconnect();

        return redirect()->route('admin.reports.visitors')->with('ga4_message', 'Google Analytics desconectado.');
    }

    public function callback(Request $request, SearchConsoleService $google, GoogleAnalytics $analytics): RedirectResponse
    {
        $ga4 = is_string($request->query('state')) && str_starts_with($request->query('state'), 'ga4.');
        $key = $ga4 ? 'ga4.flow' : 'gsc.flow';
        $flow = $request->session()->get($key);
        abort_unless($flow && $flow['user'] === $request->user()->getKey()
            && is_string($request->query('state'))
            && hash_equals($flow['state'], $request->query('state')), 403);
        $request->session()->forget($key);

        $response = redirect()->route($ga4 ? 'admin.reports.visitors' : 'admin.reports.search-console')
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
        if ($flow['expires'] <= now()->timestamp) {
            return $response->with($ga4 ? 'ga4_message' : 'gsc_message',
                'Venció el tiempo de autorización. Pulsa «Conectar con Google» para volver a empezar.');
        }
        if (! is_string($request->query('code')) || ! $request->filled('code')) {
            return $response->with($ga4 ? 'ga4_message' : 'gsc_message', 'Se canceló la autorización de Google.');
        }
        if ($ga4) {
            try {
                $analytics->authorize($request->query('code'), $flow);
            } catch (\Exception $e) {
                $message = match ($e->getCode()) {
                    409 => 'No se pudo identificar un único flujo de erarealtyrd.com. Revisa la cuenta, el ID de propiedad y la URL del flujo web en Analytics.',
                    403 => 'Verifica el acceso a la propiedad y que Google Analytics Admin API y Google Analytics Data API estén habilitadas.',
                    default => 'Google Analytics no se pudo conectar. Comprueba el permiso de lectura e inténtalo de nuevo.',
                };

                return $response->with('ga4_message', $message);
            }

            return $response->with('ga4_message', 'Google Analytics conectado.');
        }

        try {
            $google->authorize($request->query('code'), $flow['verifier']);
        } catch (\Exception $e) {
            logger()->warning('Error de autorización de Search Console', ['type' => $e::class, 'code' => $e->getCode()]);

            return $response->with('gsc_message', 'No se pudo conectar. Usa la cuenta propietaria y concede permiso de lectura.');
        }

        return $response->with('gsc_message', 'Google Search Console conectado.');
    }

    public function disconnect(Request $request, SearchConsoleService $google): RedirectResponse
    {
        $request->session()->forget('gsc.flow');
        $google->disconnect();

        return redirect()->route('admin.reports.search-console')->with('gsc_message', 'Cuenta desconectada de ERA Realty.');
    }
}
