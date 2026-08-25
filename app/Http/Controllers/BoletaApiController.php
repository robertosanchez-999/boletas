<?php

namespace App\Http\Controllers;

use App\Exceptions\BoletaFolioInvalidoException;
use App\Exceptions\BoletaFolioRequeridoException;
use App\Services\BoletaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class BoletaApiController extends Controller
{
    public function __construct(private readonly BoletaService $boletaService)
    {
    }

    public function generarPdf(Request $request): Response|JsonResponse
    {
        try {
            $validated = $request->validate([
                'curp' => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[A-Z]{6}[A-Z0-9]{2}$/i'],
                'nivel' => ['nullable', 'string', 'in:preescolar,primaria,secundaria'],
                'grado' => ['nullable', 'integer', 'min:1', 'max:6'],
                'cct' => ['nullable', 'string', 'min:3', 'max:50'],
                'ofolioboleta' => ['nullable', 'string', 'max:40'],
            ]);

            $cct = isset($validated['cct']) ? trim($validated['cct']) : null;
            if ($cct === '') {
                $cct = null;
            }

            $skipDbExtras = isset($validated['nivel'], $validated['grado'])
                && (bool) env('BOLETA_API_SKIP_DB_EXTRAS', true);

            $result = $this->boletaService->generatePdfByCurp(
                $validated['curp'],
                $validated['grado'] ?? null,
                $validated['nivel'] ?? null,
                $skipDbExtras,
                $cct,
                $validated['ofolioboleta'] ?? null
            );
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Parámetros inválidos',
                    'details' => $e->errors(),
                ],
                'request_id' => (string) $request->attributes->get('request_id', ''),
            ], 422);
        } catch (BoletaFolioRequeridoException $e) {
            return response()->json([
                'ok' => false,
                'error' => [
                    'code' => 'FOLIO_REQUIRED',
                    'message' => $e->getMessage(),
                ],
                'request_id' => (string) $request->attributes->get('request_id', ''),
            ], 403);
        } catch (BoletaFolioInvalidoException $e) {
            return response()->json([
                'ok' => false,
                'error' => [
                    'code' => 'FOLIO_INVALID',
                    'message' => $e->getMessage(),
                ],
                'request_id' => (string) $request->attributes->get('request_id', ''),
            ], 403);
        } catch (Throwable $e) {
            \Illuminate\Support\Facades\Log::error('boleta.api.generar_pdf_failed', [
                'curp' => strtoupper(trim((string) ($request->input('curp', '')))),
                'nivel' => $request->input('nivel'),
                'grado' => $request->input('grado'),
                'message' => $e->getMessage(),
            ]);

            $msg = strtolower(trim($e->getMessage()));
            $status = (str_contains($msg, 'no se encontró información para curp')
                || str_contains($msg, 'en la escuela (cct)')) ? 404 : 500;
            $code = $status === 404 ? 'NOT_FOUND' : 'INTERNAL_ERROR';

            return response()->json([
                'ok' => false,
                'error' => [
                    'code' => $code,
                    'message' => $status === 404 ? 'No se encontró boleta para la CURP capturada' : 'Error interno al generar boleta',
                ],
                'request_id' => (string) $request->attributes->get('request_id', ''),
            ], $status);
        }

        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $result['filename'] . '"',
            'X-Boleta-Source-Key' => $result['source_key'],
            'X-Request-Id' => (string) $request->attributes->get('request_id', ''),
        ];

        if (isset($result['profile']) && is_array($result['profile'])) {
            $headers['X-Boleta-Profile'] = json_encode($result['profile'], JSON_UNESCAPED_UNICODE);
        }

        return response($result['pdf'], 200, $headers);
    }
}
