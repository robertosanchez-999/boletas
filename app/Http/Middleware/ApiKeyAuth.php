<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $provided = trim((string) ($request->header('X-API-Key') ?? ''));
        if ($provided === '') {
            $auth = (string) ($request->header('Authorization') ?? '');
            if (str_starts_with(strtolower($auth), 'bearer ')) {
                $provided = trim(substr($auth, 7));
            }
        }

        $map = $this->allowedKeysMap();
        if ($provided === '' || $map === []) {
            return $this->unauthorized($request, 'API key requerida o no configurada');
        }

        foreach ($map as $clientId => $secret) {
            if (hash_equals($secret, $provided)) {
                $request->attributes->set('api_client_id', $clientId);
                return $next($request);
            }
        }

        return $this->unauthorized($request, 'API key inválida');
    }

    /**
     * Soporta:
     * - BOLETAS_API_KEYS="clienteA:secretoA,clienteB:secretoB"
     * - BOLETAS_API_KEY="secretoUnico"
     *
     * @return array<string, string>
     */
    private function allowedKeysMap(): array
    {
        $out = [];
        $pairs = trim((string) env('BOLETAS_API_KEYS', ''));
        if ($pairs !== '') {
            foreach (explode(',', $pairs) as $chunk) {
                $chunk = trim($chunk);
                if ($chunk === '' || !str_contains($chunk, ':')) {
                    continue;
                }
                [$id, $key] = array_map('trim', explode(':', $chunk, 2));
                if ($id !== '' && $key !== '') {
                    $out[$id] = $key;
                }
            }
        }

        $single = trim((string) env('BOLETAS_API_KEY', ''));
        if ($single !== '' && $out === []) {
            $out['default'] = $single;
        }

        return $out;
    }

    private function unauthorized(Request $request, string $message): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'error' => [
                'code' => 'UNAUTHORIZED',
                'message' => $message,
            ],
            'request_id' => (string) $request->attributes->get('request_id', ''),
        ], 401);
    }
}
