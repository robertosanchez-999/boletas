<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\View;
use Throwable;

class BoletaPdfGenerator
{
    public function build(array $normalized): string
    {
        @ini_set('memory_limit', (string) env('BOLETA_PDF_MEMORY_LIMIT', '512M'));

        $layout = $this->resolveLayout($normalized);
        $qrPayload = $this->buildQrPayload($normalized);
        $qrBase64 = $this->generateQrBase64($qrPayload);
        $view = $this->resolvePdfView($normalized);

        $pdf = Pdf::loadView($view, [
            'boleta' => $normalized,
            'layout' => $layout,
            'qrBase64' => $qrBase64,
            'qrPayload' => $qrPayload,
        ])
            ->setOption('isRemoteEnabled', false)
            ->setOption('dpi', (int) env('BOLETA_PDF_DPI', 96))
            ->setPaper('A4', 'portrait');

        // Título del documento PDF: define lo que muestra la pestaña del navegador
        // al ver la boleta en línea. Sin esto, Chrome mostraba "buscar" (la ruta POST).
        // Debe aplicarse después de renderizar (requisito de Dompdf).
        $pdf->render();
        try {
            $pdf->getDomPDF()->addInfo('Title', $this->documentTitle($normalized));
        } catch (Throwable) {
            // El título es opcional; no interrumpir la generación del PDF.
        }

        return $pdf->output();
    }

    /**
     * Título del documento mostrado por el visor de PDF del navegador.
     */
    private function documentTitle(array $normalized): string
    {
        $nombre = trim((string) ($normalized['nombre'] ?? ''));

        return $nombre !== '' ? 'Mi Boleta - ' . $nombre : 'Mi Boleta';
    }

    private function resolveLayout(array $normalized): array
    {
        $all = config('boleta_layouts', []);
        $default = $all['default'] ?? [];
        $nivel = strtolower((string) ($normalized['nivel'] ?? ''));
        $grado = (string) ($normalized['grado'] ?? '');
        $key = $nivel . '_' . $grado;

        $byNivel = $all[$nivel] ?? [];
        $byKey = $this->resolveLayoutNode($all, $key);

        return array_replace_recursive($default, $byNivel, $byKey);
    }

    /**
     * Resuelve un nodo de layout con herencia simple por clave (`inherit_from`).
     *
     * @param array<string,mixed> $all
     * @return array<string,mixed>
     */
    private function resolveLayoutNode(array $all, string $key): array
    {
        $node = $all[$key] ?? [];
        if (!is_array($node)) {
            return [];
        }

        $parentKey = trim((string) ($node['inherit_from'] ?? ''));
        if ($parentKey === '') {
            return $node;
        }

        // Evita ciclos triviales en config.
        if ($parentKey === $key) {
            unset($node['inherit_from']);
            return $node;
        }

        $parent = $this->resolveLayoutNode($all, $parentKey);
        unset($node['inherit_from']);

        return array_replace_recursive($parent, $node);
    }

    private function resolvePdfView(array $normalized): string
    {
        $key = strtolower(trim((string) ($normalized['source_key'] ?? '')));
        if ($key !== '' && View::exists('pdf.' . $key)) {
            return 'pdf.' . $key;
        }

        $nivel = strtolower(trim((string) ($normalized['nivel'] ?? '')));
        if ($nivel !== '' && View::exists('pdf.' . $nivel)) {
            return 'pdf.' . $nivel;
        }

        return 'pdf.boleta';
    }

    /**
     * URL del QR: portal de consulta (GET /consulta?curp=…&nivel=…&grado=…).
     *
     * Opcional en .env:
     * - BOLETA_QR_BASE_URL=https://consultaboleta.seiem.gob.mx (sin barra final; por defecto APP_URL)
     * - BOLETA_QR_URL_TEMPLATE=... con %s %s %s (curp, nivel, grado) si necesitas otro formato
     */
    private function buildQrPayload(array $normalized): string
    {
        $curp = strtoupper(preg_replace('/\s+/', '', (string) ($normalized['curp'] ?? '')) ?? '');
        $nivel = strtolower(trim((string) ($normalized['nivel'] ?? '')));
        $grado = (int) ($normalized['grado'] ?? 0);

        $template = trim((string) env('BOLETA_QR_URL_TEMPLATE', ''));
        if ($template !== '' && substr_count($template, '%s') >= 3 && $curp !== '') {
            return sprintf(
                $template,
                rawurlencode($curp),
                rawurlencode($nivel),
                (string) max(0, $grado)
            );
        }

        if ($curp !== '') {
            $base = rtrim((string) env('BOLETA_QR_BASE_URL', config('app.url')), '/');
            $query = ['curp' => $curp];
            if ($nivel !== '' && $grado > 0) {
                $query['nivel'] = $nivel;
                $query['grado'] = $grado;
            }

            return $base . '/consulta?' . http_build_query($query);
        }

        return '';
    }

    private function generateQrBase64(string $payload): ?string
    {
        if ($payload === '') {
            return null;
        }

        // Dompdf renderiza mal los data-URI en SVG dentro de <img>; forzar PNG local con GD.
        if (extension_loaded('gd')) {
            try {
                $options = new QROptions([
                    'outputType' => QROutputInterface::GDIMAGE_PNG,
                    'eccLevel' => EccLevel::M,
                    'scale' => 4,
                    'outputBase64' => true,
                    'imageTransparent' => false,
                ]);
                $dataUri = (new QRCode($options))->render($payload);
                if (is_string($dataUri) && str_starts_with($dataUri, 'data:image/png')) {
                    return $dataUri;
                }
            } catch (Throwable) {
                // Seguir con fallback remoto
            }
        }

        // Sin GD o falló la librería: QuickChart (HTTPS). Antes era HTTP y en algunos entornos falla o devuelve HTML.
        $url = 'https://quickchart.io/qr?size=200&text=' . rawurlencode($payload);
        $binary = @file_get_contents($url);
        if ($binary === false || $binary === '') {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($binary);
    }
}
