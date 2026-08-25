<?php

namespace App\Http\Controllers;

use App\Exceptions\BoletaFolioInvalidoException;
use App\Exceptions\BoletaFolioRequeridoException;
use App\Services\BoletaService;
use PDO;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BoletaController extends Controller
{
    public function __construct(private readonly BoletaService $boletaService)
    {
    }

    /* =========================
       CONEXIÓN INFORMIX
    ========================== */
    private function conn()
    {
        return new PDO("odbc:SINCE", "usud1", "usud11");
    }

    /* =========================
       FIX UTF-8
    ========================== */
    private function utf8($data)
    {
        array_walk_recursive($data, function (&$item) {
            if (is_string($item)) {
                $item = mb_convert_encoding($item, 'UTF-8', 'ISO-8859-1');
            }
        });
        return $data;
    }

    /* =========================
       DETECTAR NIVEL
    ========================== */
    private function getNivel($grado)
    {
        if ($grado >= 1 && $grado <= 6) return 'primaria';
        if ($grado >= 7 && $grado <= 9) return 'secundaria';
        return 'preescolar';
    }

    /* =========================
       PLANTILLA (IMAGEN)
    ========================== */
    private function getPlantilla($nivel, $grado, $ciclo)
    {
        $path = "boletas/{$nivel}_{$grado}_{$ciclo}.jpg";

        if (!file_exists(public_path($path))) {
            return "boletas/default.jpg";
        }

        return $path;
    }

    /* =========================
       SQL SECUNDARIA
    ========================== */
    private function getSqlSecundaria($grado)
    {
        switch ($grado) {

            // 1° secundaria (rcvegrado = 10)
            case 7:
                return "SELECT * FROM d1spromediosxmateria_p 
                        WHERE rcvegrado = 10 AND rcvealumno = ?";

            // 2° secundaria (rcvegrado = 11)
            case 8:
                return "SELECT * FROM d1spromediosxmateria_p 
                        WHERE rcvegrado = 11 AND rcvealumno = ?";

            // 3° secundaria (rcvegrado = 12)
            case 9:
                return "SELECT * FROM d1spromediosxmateria_p 
                        WHERE rcvegrado = 12 AND rcvealumno = ?";
        }

        throw new \Exception("Grado secundaria inválido");
    }

    /* =========================
       FORMULARIO INICIAL
    ========================== */
    public function buscar()
    {
        return view('buscar');
    }

    /**
     * Consulta pública vía QR (GET). Devuelve el PDF directamente.
     */
    public function consultaQr(Request $request)
    {
        $validated = $request->validate([
            'curp' => ['required', 'string', 'size:18'],
            'nivel' => ['nullable', 'string', 'in:preescolar,primaria,secundaria'],
            'grado' => ['nullable', 'integer', 'min:1', 'max:6'],
            'cct' => ['nullable', 'string', 'min:3', 'max:50'],
            'ofolioboleta' => ['nullable', 'string', 'max:40'],
        ]);

        $nivel = isset($validated['nivel']) ? strtolower(trim($validated['nivel'])) : null;
        $grado = isset($validated['grado']) ? (int) $validated['grado'] : null;
        $cct = isset($validated['cct']) ? trim($validated['cct']) : null;
        if ($cct === '') {
            $cct = null;
        }

        if ($nivel === 'preescolar' && $grado !== null && $grado > 3) {
            abort(422, 'En preescolar, el grado debe estar entre 1 y 3.');
        }
        if ($nivel === 'secundaria' && $grado !== null && $grado > 3) {
            abort(422, 'En secundaria, el grado debe estar entre 1 y 3.');
        }

        $skipDbExtras = $nivel !== null
            && $grado !== null
            && (bool) env('BOLETA_API_SKIP_DB_EXTRAS', true);

        try {
            $result = $this->boletaService->generatePdfByCurp(
                $validated['curp'],
                $grado,
                $nivel,
                $skipDbExtras,
                $cct,
                $validated['ofolioboleta'] ?? null
            );
        } catch (BoletaFolioRequeridoException|BoletaFolioInvalidoException $e) {
            abort(403, $e->getMessage());
        } catch (Throwable $e) {
            Log::warning('boleta.qr.consulta_failed', [
                'curp' => strtoupper(trim($validated['curp'])),
                'nivel' => $nivel,
                'grado' => $grado,
                'cct' => $cct,
                'message' => $e->getMessage(),
            ]);

            $errorText = strtolower($e->getMessage());
            $notFound = str_contains($errorText, 'no se encontró información para curp')
                || str_contains($errorText, 'en la escuela (cct)')
                || str_contains($errorText, 'no existe query configurado');

            abort($notFound ? 404 : 500, $notFound
                ? 'No se encontró boleta para la CURP indicada.'
                : 'No se pudo generar la boleta.');
        }

        return response($result['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $result['filename'] . '"',
        ]);
    }

    /* =========================
       BUSCAR POR CURP
    ========================== */
    public function resultado(Request $request)
    {
        $validated = $request->validate([
            'modo' => ['nullable', 'string', 'in:curp,curp_cct'],
            'curp' => ['required', 'string', 'size:18'],
            'grado' => ['required_unless:modo,curp_cct', 'nullable', 'integer', 'min:1', 'max:6'],
            'nivel' => ['required_unless:modo,curp_cct', 'nullable', 'string', 'in:preescolar,primaria,secundaria'],
            'cct' => ['nullable', 'required_if:modo,curp_cct', 'string', 'min:3', 'max:50'],
            'ofolioboleta' => ['nullable', 'string', 'max:40'],
        ]);

        $modo = $validated['modo'] ?? 'curp';
        $cct = $modo === 'curp_cct' ? ($validated['cct'] ?? null) : null;
        $nivel = $modo === 'curp_cct' ? null : ($validated['nivel'] ?? null);
        $grado = $modo === 'curp_cct' ? null : (isset($validated['grado']) ? (int) $validated['grado'] : null);

        if ($modo !== 'curp_cct' && $nivel === 'preescolar' && $grado > 3) {
            return back()->withErrors([
                'curp' => 'En preescolar, el grado debe estar entre 1 y 3.',
            ])->withInput();
        }
        if ($modo !== 'curp_cct' && $nivel === 'secundaria' && $grado > 3) {
            return back()->withErrors([
                'curp' => 'En secundaria, el grado debe estar entre 1 y 3.',
            ])->withInput();
        }

        $skipDbExtras = $modo !== 'curp_cct'
            && isset($validated['nivel'], $validated['grado'])
            && (bool) env('BOLETA_API_SKIP_DB_EXTRAS', true);

        try {
            $result = $this->boletaService->generatePdfByCurp(
                $validated['curp'],
                $grado,
                $nivel,
                $skipDbExtras,
                $cct,
                $validated['ofolioboleta'] ?? null
            );
        } catch (BoletaFolioRequeridoException $e) {
            return back()->withErrors([
                'ofolioboleta' => $e->getMessage(),
            ])->withInput()->with('requiere_folio', true);
        } catch (BoletaFolioInvalidoException $e) {
            return back()->withErrors([
                'ofolioboleta' => $e->getMessage(),
            ])->withInput()->with('requiere_folio', true);
        } catch (Throwable $e) {
            Log::warning('boleta.web.consulta_failed', [
                'curp' => strtoupper(trim($validated['curp'])),
                'nivel' => $nivel,
                'grado' => $grado,
                'cct' => $cct,
                'message' => $e->getMessage(),
            ]);

            $errorText = strtolower($e->getMessage());

            if (str_contains($errorText, 'maximum execution time')) {
                $message = 'La consulta tardó demasiado. Intenta nuevamente en unos segundos.';
            } elseif (str_contains($errorText, 'no se encontró información para curp')
                || str_contains($errorText, 'en la escuela (cct)')
                || str_contains($errorText, 'no existe query configurado')) {
                $message = $cct !== null
                    ? 'No se encontró boleta para la CURP en la escuela indicada.'
                    : 'No se encontró boleta para la CURP con el nivel y grado indicados.';
            } else {
                $message = 'No se pudo generar la boleta. Verifica los datos e intenta nuevamente.';
            }

            if (str_contains(strtolower($e->getMessage()), 'no se pudo conectar con la base de datos')) {
                $message = 'El servicio de consulta no puede conectarse a la base de datos en este momento. Intenta más tarde o contacta al administrador.';
            }

            return back()->withErrors([
                'curp' => $message,
            ])->withInput();
        }

        return response($result['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $result['filename'] . '"',
        ]);
    }

    /* =========================
       MOSTRAR BOLETA
    ========================== */
    public function show($ciclo, $idalumno, $grado)
    {
        $conn  = $this->conn();
        $nivel = $this->getNivel($grado);

        // 🔥 SECUNDARIA
        if ($nivel === 'secundaria') {

            $stmt = $conn->prepare($this->getSqlSecundaria($grado));
            $stmt->execute([$idalumno]);

        } 
        else {

            $stmt = $conn->prepare("
                SELECT * FROM vw_boletas
                WHERE idalumno = ?
                AND grado = ?
                AND ciclo = ?
            ");

            $stmt->execute([$idalumno, $grado, $ciclo]);
        }

        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            return "Boleta no encontrada";
        }

        $data = $this->utf8($data);

        $plantilla = $this->getPlantilla($nivel, $grado, $ciclo);

        return view("boletas.$nivel", compact('data', 'plantilla'));
    }

    /* =========================
       GENERAR PDF
    ========================== */
    public function pdf($ciclo, $idalumno, $grado)
    {
        $html = $this->show($ciclo, $idalumno, $grado)->render();

        return Pdf::loadHTML($html)
            ->setPaper('A4', 'portrait')
            ->download("boleta_{$idalumno}.pdf");
    }
}