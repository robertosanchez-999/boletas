<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ApiAuditLog
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = $next($request);

        $durationMs = (int) round((microtime(true) - $start) * 1000);
        $curp = strtoupper(trim((string) $request->input('curp', '')));
        $curpMasked = $curp === '' ? '' : substr($curp, 0, 4) . str_repeat('*', max(strlen($curp) - 8, 0)) . substr($curp, -4);

        Log::info('boleta.api.audit', [
            'request_id' => (string) $request->attributes->get('request_id', ''),
            'client_id' => (string) $request->attributes->get('api_client_id', ''),
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $response->getStatusCode(),
            'duration_ms' => $durationMs,
            'ip' => (string) $request->ip(),
            'curp_masked' => $curpMasked,
        ]);

        return $response;
    }
}
