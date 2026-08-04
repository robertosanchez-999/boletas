<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; size: A4 portrait; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #000; }
        .page { position: relative; width: 210mm; height: 297mm; overflow: visible; }
        .bg { position: absolute; top: 0; left: 0; width: 210mm; height: 297mm; z-index: 1; }
        .layer { position: absolute; inset: 0; z-index: 2; }
        .t { position: absolute; line-height: 1.05; }
        .wrap { white-space: normal; }
        .grid-line-v, .grid-line-h { position: absolute; z-index: 3; background: rgba(255,0,0,0.25); }
        .grid-line-v { width: 0.2mm; top: 0; height: 297mm; }
        .grid-line-h { height: 0.2mm; left: 0; width: 210mm; }
    </style>
</head>
<body>
@php
    $imgBase64 = \App\Support\BoletaTemplateImage::base64DataUri((string) ($boleta['template'] ?? ''));

    $f = $layout['fields'] ?? [];
    $pdf = $layout['pdf'] ?? [];
    $tbl = $layout['table'] ?? [];

    $mergeLine = static function (array $defaults, ?array $pdfLine, ?array $fieldBox): array {
        $fromFields = [];
        if (is_array($fieldBox)) {
            foreach (['top', 'left', 'width'] as $k) {
                if (array_key_exists($k, $fieldBox) && $fieldBox[$k] !== null && (string) $fieldBox[$k] !== '') {
                    $fromFields[$k] = $fieldBox[$k];
                }
            }
        }
        return array_replace($defaults, $pdfLine ?? [], $fromFields);
    };

    $mm = static function (mixed $value, float $fallbackMm): float {
        if (!is_string($value) && !is_numeric($value)) return $fallbackMm;
        $s = trim((string) $value);
        if ($s === '') return $fallbackMm;
        $s = str_ireplace('mm', '', $s);
        $s = trim($s);
        if ($s === '' || !is_numeric($s)) return $fallbackMm;
        return (float) $s;
    };

    $mmCss = static function (float $mm): string {
        return rtrim(rtrim(number_format($mm, 3, '.', ''), '0'), '.') . 'mm';
    };

    $debug = (bool) config('boleta_layouts.debug.show_grid', false);
    $step = (int) config('boleta_layouts.debug.step_mm', 10);

    $cal = $boleta['calificaciones'] ?? [];
@endphp

<div class="page">
    @if($imgBase64)
        <img class="bg" src="{{ $imgBase64 }}" alt="Plantilla">
    @endif

    <div class="layer">
        @if($debug)
            @for($x = 0; $x <= 210; $x += max($step, 5))
                <div class="grid-line-v" style="left: {{ $x }}mm;"></div>
            @endfor
            @for($y = 0; $y <= 297; $y += max($step, 5))
                <div class="grid-line-h" style="top: {{ $y }}mm;"></div>
            @endfor
        @endif

        @php
            $lineaNombre = $mergeLine(
                ['top' => '27mm', 'left' => '22mm', 'width' => '150mm', 'font' => '9px'],
                $pdf['linea_nombre'] ?? null,
                $f['nombre'] ?? null
            );
            $lineaCurp = $mergeLine(
                ['top' => '34mm', 'left' => '22mm', 'width' => '60mm', 'font' => '9px'],
                $pdf['linea_curp'] ?? null,
                $f['curp'] ?? null
            );
            $lineaGrupo = $mergeLine(
                ['top' => '34mm', 'left' => '140mm', 'width' => '15mm', 'font' => '9px'],
                $pdf['linea_grupo'] ?? null,
                $f['grupo'] ?? null
            );
            $lineaEscuela = $mergeLine(
                ['top' => '40mm', 'left' => '22mm', 'width' => '160mm', 'font' => '9px'],
                $pdf['linea_escuela'] ?? null,
                $f['escuela'] ?? null
            );
            $lineaCctEscuela = $mergeLine(
                ['top' => '40mm', 'left' => '120mm', 'width' => '32mm', 'font' => '9px'],
                $pdf['linea_cct_escuela'] ?? null,
                $f['cct_escuela'] ?? null
            );
            $lineaTurno = $mergeLine(
                ['top' => '40mm', 'left' => '155mm', 'width' => '20mm', 'font' => '9px'],
                $pdf['linea_turno'] ?? null,
                $f['turno'] ?? null
            );
            $lineaAsistencias = $mergeLine(
                ['top' => '46mm', 'left' => '140mm', 'width' => '25mm', 'font' => '9px'],
                $pdf['linea_asistencias'] ?? null,
                $f['asistencias'] ?? null
            );
            $lineaFolio = $mergeLine(
                ['top' => '52mm', 'left' => '22mm', 'width' => '50mm', 'font' => '9px'],
                $pdf['linea_folio'] ?? null,
                $f['folio'] ?? null
            );
            $lineaLengua = $mergeLine(
                ['top' => '46mm', 'left' => '22mm', 'width' => '60mm', 'font' => '9px'],
                $pdf['linea_lengua'] ?? null,
                $f['lengua'] ?? null
            );

            $sinLengua = ($boleta['mostrar_lengua'] ?? true) === false;
            $lenguaRecuadro = is_array($f['lengua_recuadro'] ?? null) ? $f['lengua_recuadro'] : [];
            $lenguaRecTop = (string) ($lenguaRecuadro['top'] ?? $lineaLengua['top']);
            $lenguaRecLeft = (string) ($lenguaRecuadro['left'] ?? $lineaLengua['left']);
            $lenguaRecWidth = (string) ($lenguaRecuadro['width'] ?? $lineaLengua['width']);
            $lenguaRecHeight = (string) ($lenguaRecuadro['height'] ?? '5mm');
            $lenguaDiagStroke = $mmCss(max(0.35, $mm($lenguaRecuadro['diagonal_stroke'] ?? '0.2mm', 0.2)));
            $lenguaDiagWMm = $mm($lenguaRecWidth, 60.0);
            $lenguaDiagHMm = $mm($lenguaRecHeight, 5.0);
            $lenguaDiagDeg = rad2deg(atan2($lenguaDiagHMm, max($lenguaDiagWMm, 0.001)));
            $lenguaDiagHypCss = $mmCss(hypot($lenguaDiagWMm, $lenguaDiagHMm));
        @endphp

        {{-- Datos del alumno --}}
        <div class="t" style="top: {{ $lineaNombre['top'] }}; left: {{ $lineaNombre['left'] }}; width: {{ $lineaNombre['width'] }}; font-size: {{ $lineaNombre['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['nombre'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaCurp['top'] }}; left: {{ $lineaCurp['left'] }}; width: {{ $lineaCurp['width'] }}; font-size: {{ $lineaCurp['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['curp'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaGrupo['top'] }}; left: {{ $lineaGrupo['left'] }}; width: {{ $lineaGrupo['width'] }}; font-size: {{ $lineaGrupo['font'] }};">
            {{ trim($boleta['grupo'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaEscuela['top'] }}; left: {{ $lineaEscuela['left'] }}; width: {{ $lineaEscuela['width'] }}; font-size: {{ $lineaEscuela['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['escuela'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaCctEscuela['top'] }}; left: {{ $lineaCctEscuela['left'] }}; width: {{ $lineaCctEscuela['width'] }}; font-size: {{ $lineaCctEscuela['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['clave_ct'] ?? $boleta['cct'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaTurno['top'] }}; left: {{ $lineaTurno['left'] }}; width: {{ $lineaTurno['width'] }}; font-size: {{ $lineaTurno['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['turno'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaAsistencias['top'] }}; left: {{ $lineaAsistencias['left'] }}; width: {{ $lineaAsistencias['width'] }}; font-size: {{ $lineaAsistencias['font'] }};">
            {{ trim($boleta['asistencias'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaFolio['top'] }}; left: {{ $lineaFolio['left'] }}; width: {{ $lineaFolio['width'] }}; font-size: {{ $lineaFolio['font'] }}; font-weight: bold;">
            {{ trim($boleta['folio'] ?? '') }}
        </div>
        @if($sinLengua)
            <div class="t" style="top: {{ $lenguaRecTop }}; left: {{ $lenguaRecLeft }}; width: {{ $lenguaRecWidth }}; height: {{ $lenguaRecHeight }}; overflow: hidden;">
                <div style="position:absolute; left:0; top:0; width:100%; height:100%; overflow:hidden;">
                    <div style="position:absolute; left:0; top:0; width: {{ $lenguaDiagHypCss }}; height: 0; border-top: {{ $lenguaDiagStroke }} solid #000; transform-origin: 0 0; transform: rotate({{ number_format($lenguaDiagDeg, 3, '.', '') }}deg);"></div>
                </div>
            </div>
        @else
            <div class="t" style="top: {{ $lineaLengua['top'] }}; left: {{ $lineaLengua['left'] }}; width: {{ $lineaLengua['width'] }}; font-size: {{ $lineaLengua['font'] }}; white-space: nowrap; overflow: hidden;">
                {{ trim($boleta['lengua'] ?? '') }}
            </div>
        @endif
        {{-- Observaciones por materia: p1_cf1, p2_cf1, p3_cf1, p1_cf2, p2_cf2, p3_cf2, ... --}}
        @php
            $obsCfg = $pdf['observaciones'] ?? [];
            $obsTopMm = $mm($obsCfg['top'] ?? '62mm', 62.0);
            $obsRowHmm = $mm($obsCfg['row_h'] ?? '30mm', 30.0);
            $obsLeft = (string) ($obsCfg['left'] ?? '22mm');
            $obsWidth = (string) ($obsCfg['width'] ?? '170mm');
            $obsFont = (string) ($obsCfg['font'] ?? '7px');
            $obsLineH = (string) ($obsCfg['line_h'] ?? '1.05');
            $obsIndividual = is_array($obsCfg['individual'] ?? null) ? $obsCfg['individual'] : [];

            $rowIdx = 0;
        @endphp
        @foreach($cal as $cfIdx => $campo)
            @foreach(['b1', 'b2', 'b3'] as $bk)
                @php
                    $cf = $cfIdx + 1;
                    $cellKey = $bk . '_cf' . $cf;
                    $cellCfg = is_array($obsIndividual[$cellKey] ?? null) ? $obsIndividual[$cellKey] : [];

                    $cellTopMm = $obsTopMm + ($rowIdx * $obsRowHmm);
                    $top = (string) ($cellCfg['top'] ?? $mmCss($cellTopMm));
                    $left = (string) ($cellCfg['left'] ?? $obsLeft);
                    $width = (string) ($cellCfg['width'] ?? $obsWidth);
                    $height = (string) ($cellCfg['height'] ?? $cellCfg['cell_h'] ?? $obsCfg['cell_h'] ?? $mmCss($obsRowHmm));
                    $font = (string) ($cellCfg['font'] ?? $obsFont);
                    $lineH = (string) ($cellCfg['line_h'] ?? $obsLineH);

                    $txt = trim(preg_replace('/\s+/u', ' ', (string) ($campo[$bk] ?? '')));
                    $rowIdx++;
                @endphp
                <div class="t wrap" style="top: {{ $top }}; left: {{ $left }}; width: {{ $width }}; height: {{ $height }}; max-height: {{ $height }}; overflow: hidden; line-height: {{ $lineH }}; font-size: {{ $font }}; text-align: left; position: absolute; box-sizing: border-box; padding: 0.2mm 0.4mm 0 0.4mm;">
                    {{ $txt }}
                </div>
            @endforeach
        @endforeach

        {{-- Pie: autoridad, certificado, sello, expedición --}}
        @php
            // `fields.pie` (preescolar_1, etc.) tiene prioridad sobre `pdf.pie` (preescolar).
            $pieCfg = array_replace($pdf['pie'] ?? [], $f['pie'] ?? []);
            $pieTop = (string) ($pieCfg['top'] ?? '250mm');
            $pieLeft = (string) ($pieCfg['left'] ?? '20mm');
            $pieWidth = (string) ($pieCfg['width'] ?? '170mm');
            $pieFont = (string) ($pieCfg['font'] ?? '7px');
            $pieRowGap = (string) ($pieCfg['row_gap'] ?? '1.0mm');
            $pieSelloFont = (string) ($pieCfg['sello_font'] ?? '6px');
            $pieSelloLineH = (string) ($pieCfg['sello_line_h'] ?? '1.0');

            $vAutoridadPdf = trim((string) ($boleta['autoridad_educativa'] ?? ''));
            $vCertPdf = trim((string) ($boleta['certificado_autoridad'] ?? ''));

            $vSelloPdf = trim((string) ($boleta['sello_digital'] ?? ''));
            if ($vSelloPdf === '' || strcasecmp($vSelloPdf, 'SelloDig') === 0 || preg_match('/^Resource id #\d+$/i', $vSelloPdf)) {
                $vSelloPdf = '';
            }
            if ($vSelloPdf === '' && is_array($boleta['raw'] ?? null)) {
                $vSelloPdf = \App\Support\SelloFromBoletaRow::extract($boleta['raw']);
            }

            $vExpedicionPdf = trim((string) ($boleta['expedicion'] ?? ''));
        @endphp
        <div class="t wrap" style="top: {{ $pieTop }}; left: {{ $pieLeft }}; width: {{ $pieWidth }}; font-size: {{ $pieFont }}; line-height: 1.08; word-break: break-all; overflow-wrap: anywhere;">
            <div style="margin-bottom: {{ $pieRowGap }};"><strong>Autoridad Educativa:</strong> {{ $vAutoridadPdf }}</div>
            <div style="margin-bottom: {{ $pieRowGap }};"><strong>No. Certificado Autoridad Educativa:</strong> {{ $vCertPdf }}</div>
            <div style="margin-bottom: {{ $pieRowGap }}; font-size: {{ $pieSelloFont }}; line-height: {{ $pieSelloLineH }};"><strong>Sello digital autoridad educativa:</strong> {{ $vSelloPdf }}</div>
            <div><strong>Lugar y fecha de expedición:</strong> {{ $vExpedicionPdf }}</div>
        </div>

        {{-- QR --}}
        @php
            $qr = $f['qr'] ?? ['top' => '248mm', 'left' => '170mm', 'size' => '22mm'];
            $qrTop = (string) ($qr['top'] ?? '248mm');
            $qrLeft = (string) ($qr['left'] ?? '170mm');
            $qrSize = (string) ($qr['size'] ?? '22mm');
        @endphp
        @if(!empty($qrBase64))
            <img class="t" style="top: {{ $qrTop }}; left: {{ $qrLeft }}; width: {{ $qrSize }}; height: {{ $qrSize }};" src="{{ $qrBase64 }}" alt="QR">
        @else
            <div class="t wrap" style="top: {{ $qrTop }}; left: {{ $qrLeft }}; width: {{ $qrSize }}; font-size: 6px;">
                QR: {{ $qrPayload }}
            </div>
        @endif
    </div>
</div>
</body>
</html>
