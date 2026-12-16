<?php

namespace App\Modules\Reports\Controllers;

use App\Modules\Reports\Requests\ReportRangeRequest;
use App\Modules\Reports\Services\GoogleAnalytics;
use App\Modules\Reports\Services\VisitorActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class VisitorController
{
    public function record(Request $request, VisitorActivity $activity)
    {
        $agent = strtolower($request->userAgent() ?? '');
        if ($request->user() || ! $agent || preg_match('/bot|spider|crawl|preview|headless|lighthouse|facebookexternalhit|monitor|curl|wget|python/', $agent)
            || $request->header('DNT') === '1' || $request->header('Sec-GPC') === '1') {
            return response()->noContent();
        }
        $input = $request->validate([
            'page' => ['required', 'string', 'max:512'],
            'signature' => ['required', 'string'],
            'view' => ['required', 'boolean'],
            'source' => ['required', 'in:Google,Facebook,Instagram,WhatsApp,Bing,TikTok,Otros sitios,Directo o desconocido'],
        ]);
        abort_unless(hash_equals(hash_hmac('sha256', 'activity:'.$input['page'], config('app.key')), $input['signature']), 403);
        $device = match (true) {
            (bool) preg_match('/ipad|tablet|android(?!.*mobile)/', $agent) => 'Tableta',
            (bool) preg_match('/mobile|iphone|ipod/', $agent) => 'Celular',
            default => 'Computadora',
        };
        $country = strtoupper($request->header('CF-IPCountry', 'XX'));
        $cookie = $request->cookie('era_visitor');
        $id = $cookie ?: hash_hmac('sha256', 'browser:'.$request->session()->getId(), config('app.key'));
        $activity->record(hash('sha256', $id), $input['page'], $request->boolean('view'), $input['source'],
            $device, preg_match('/^[A-Z]{2}$/D', $country) ? $country : 'XX');

        $response = response()->noContent();

        return $cookie ? $response : $response->cookie('era_visitor', $id, 90 * 1440, '/', null, $request->isSecure(), true, false, 'lax');
    }

    public function live(ReportRangeRequest $request, VisitorActivity $activity)
    {
        return response()->json(['online' => $activity->online()])->header('Cache-Control', 'private, no-store');
    }

    public function analytics(ReportRangeRequest $request, GoogleAnalytics $analytics)
    {
        try {
            $data = $analytics->realtime();
        } catch (\Exception $e) {
            return response()->json(['message' => 'No se pudo consultar Google Analytics.'], 503);
        }

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    public function index(ReportRangeRequest $request, VisitorActivity $activity, GoogleAnalytics $analytics)
    {
        $today = now(VisitorActivity::ZONE)->startOfDay();
        $request->validate(['desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d']);
        $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta, VisitorActivity::ZONE)->min($today) : $today;
        $desde = $request->filled('desde') ? Carbon::parse($request->desde, VisitorActivity::ZONE) : $hasta->copy()->subDays(29);
        if ($desde > $hasta || $desde->diffInDays($hasta) >= 366) {
            return redirect()->route('admin.reports.visitors')->withErrors(['desde' => 'Elige un período de hasta 366 días que termine como máximo hoy.']);
        }

        return view('admin.reports.visitors', compact('desde', 'hasta', 'today') + [
            'stats' => $activity->summary($desde, $hasta), 'ga4' => $analytics->status(),
        ]);
    }
}
