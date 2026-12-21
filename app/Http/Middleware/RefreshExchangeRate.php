<?php

namespace App\Http\Middleware;

use App\Modules\Settings\Services\DivisaRateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RefreshExchangeRate
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->acceptsHtml() && ! $request->expectsJson()) {
            try {
                $rates = app(DivisaRateService::class);
                $due = $rates->nextAttempt();
                if ($due && ! $due->isFuture()) {
                    $rates->updateIfDue();
                }
            } catch (\Throwable $error) {
                // Un fallo del proveedor o del bloqueo no debe impedir mostrar la página.
                report($error);
            }
        }

        return $next($request);
    }
}
