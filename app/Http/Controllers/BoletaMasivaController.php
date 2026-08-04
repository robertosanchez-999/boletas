<?php

namespace App\Http\Controllers;

use App\Services\BoletaMasivaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class BoletaMasivaController extends Controller
{
    public function __construct(private readonly BoletaMasivaService $service)
    {
    }

    public function index()
    {
        return view('masivo');
    }

    public function ccts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nivel' => ['required', 'string', 'in:preescolar,primaria,secundaria'],
            'grado' => ['required', 'integer', 'min:1', 'max:6'],
        ]);

        try {
            $ccts = $this->service->listCcts($validated['nivel'], (int) $validated['grado']);
            return response()->json($ccts);
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function generar(Request $request)
    {
        $validated = $request->validate([
            'nivel' => ['required', 'string', 'in:preescolar,primaria,secundaria'],
            'grado' => ['required', 'integer', 'min:1', 'max:6'],
            'cct' => ['required', 'string', 'min:3', 'max:30'],
        ]);

        @set_time_limit(0);
        @ini_set('memory_limit', '2G');

        try {
            $result = $this->service->generateZip(
                $validated['nivel'],
                (int) $validated['grado'],
                $validated['cct']
            );

            $zipPath = $result['zip_path'];
            $filename = basename($zipPath);

            return response()->download($zipPath, $filename)->deleteFileAfterSend(true);
        } catch (Throwable $e) {
            return back()->withErrors([
                'masivo' => 'Error al generar boletas: ' . $e->getMessage(),
            ])->withInput();
        }
    }
}
