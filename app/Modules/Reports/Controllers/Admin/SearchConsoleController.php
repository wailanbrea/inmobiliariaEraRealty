<?php

namespace App\Modules\Reports\Controllers\Admin;

use App\Http\Controllers\Controller;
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

    public function callback(Request $request, SearchConsoleService $google): RedirectResponse
    {
        $flow = $request->session()->pull('gsc.flow');
        abort_unless($flow && $flow['user'] === $request->user()->getKey()
            && $flow['expires'] > time() && is_string($request->query('state'))
            && hash_equals($flow['state'], $request->query('state')), 403);

        $response = redirect()->route('admin.reports.search-console')
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
        if (! is_string($request->query('code')) || ! $request->filled('code')) {
            return $response->with('gsc_message', 'Se canceló la autorización de Google.');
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
