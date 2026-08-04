<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; size: A4 portrait; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #000; }
        /* overflow visible: el sello (osello) en varias líneas no debe recortarse al final de la hoja */
        .page { position: relative; width: 210mm; height: 297mm; overflow: visible; }
        .bg { position: absolute; top: 0; left: 0; width: 210mm; height: 297mm; z-index: 1; }
        .layer { position: absolute; inset: 0; z-index: 2; }
        .t { position: absolute; line-height: 1.05; }
        .small { font-size: 8px; }
        .xs { font-size: 7px; }
        .bold { font-weight: bold; }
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

    /**
     * Prioridad: defaults < pdf.linea_* < fields.* (`fields` del layout del grado mueve el PDF).
     */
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

    $pos = static function (array $node, string $key, mixed $fallback = ''): mixed {
        return $node[$key] ?? $fallback;
    };

    $mm = static function (mixed $value, float $fallbackMm): float {
        if (!is_string($value) && !is_numeric($value)) {
            return $fallbackMm;
        }

        $s = trim((string) $value);
        if ($s === '') {
            return $fallbackMm;
        }

        $s = str_ireplace('mm', '', $s);
        $s = trim($s);
        if ($s === '' || !is_numeric($s)) {
            return $fallbackMm;
        }

        return (float) $s;
    };

    $mmCss = static function (float $mm): string {
        return rtrim(rtrim(number_format($mm, 3, '.', ''), '0'), '.') . 'mm';
    };

    $debug = (bool) config('boleta_layouts.debug.show_grid', false);
    $step = (int) config('boleta_layouts.debug.step_mm', 10);

    $cal = $boleta['calificaciones'] ?? [];
    $proms = $boleta['promedios'] ?? [];
    $obs = $boleta['observaciones'] ?? [];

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
            // CURP y nombre: cajas independientes (`fields.curp` / `fields.nombre` + `pdf.linea_curp` / `pdf.linea_nombre`).
            $lineaCurp = $mergeLine(
                ['top' => '35.5mm', 'left' => '2mm', 'width' => '72mm', 'font' => '10px'],
                $pdf['linea_curp'] ?? null,
                $f['curp'] ?? null
            );
            $lineaNombre = $mergeLine(
                ['top' => '38.8mm', 'left' => '30mm', 'width' => '165mm', 'font' => '10px'],
                $pdf['linea_nombre'] ?? $pdf['linea_alumno'] ?? null,
                $f['nombre'] ?? null
            );
            $lineaEscuela = $mergeLine(
                ['top' => '31.5mm', 'left' => '24mm', 'width' => '170mm', 'font' => '9px'],
                $pdf['linea_escuela'] ?? null,
                $f['escuela'] ?? null
            );
            $tEscuela = $lineaEscuela['top'];
            $fEscuela = $lineaEscuela['font'];
            $lineaCctEscuela = $mergeLine(
                ['top' => $tEscuela, 'left' => '118mm', 'width' => '32mm', 'font' => $fEscuela],
                $pdf['linea_cct_escuela'] ?? null,
                $f['cct_escuela'] ?? null
            );
            $lineaTurnoEscuela = $mergeLine(
                ['top' => $tEscuela, 'left' => '152mm', 'width' => '24mm', 'font' => $fEscuela],
                $pdf['linea_turno_escuela'] ?? null,
                $f['turno_escuela'] ?? null
            );
            $lineaGrupoEscuela = $mergeLine(
                ['top' => $tEscuela, 'left' => '178mm', 'width' => '18mm', 'font' => $fEscuela],
                $pdf['linea_grupo_escuela'] ?? null,
                $f['grupo_escuela'] ?? null
            );
            $promAsistPdf = $pdf['linea_prom_asist'] ?? [];
            $lineaPromedioGeneral = $mergeLine(
                [
                    'top' => $promAsistPdf['top'] ?? '52mm',
                    'left' => '31.8mm',
                    'width' => '36mm',
                    'font' => $promAsistPdf['font'] ?? '9px',
                ],
                $pdf['linea_promedio_general'] ?? null,
                $f['promedio_general'] ?? null
            );
            $tPromAsist = $lineaPromedioGeneral['top'];
            $fPromAsist = $lineaPromedioGeneral['font'];
            $lineaAsistenciasGrado = $mergeLine(
                [
                    'top' => $tPromAsist,
                    'left' => '120mm',
                    'width' => '36mm',
                    'font' => $fPromAsist,
                ],
                $pdf['linea_asistencias'] ?? null,
                $f['asistencias_grado'] ?? null
            );
            $asistTopMm = $mm($lineaAsistenciasGrado['top'] ?? $tPromAsist, $mm($tPromAsist, 52.0));
            $lineaArtes = $mergeLine(
                [
                    'top' => $mmCss(max(0.0, $asistTopMm - 6.0)),
                    'left' => $lineaAsistenciasGrado['left'] ?? '120mm',
                    'width' => $lineaAsistenciasGrado['width'] ?? '36mm',
                    'font' => $fPromAsist,
                ],
                $pdf['linea_artes'] ?? null,
                $f['artes'] ?? null
            );
            $lineaLengua = $mergeLine(
                [
                    'top' => $mmCss(max(0.0, $asistTopMm - 9.0)),
                    'left' => $lineaAsistenciasGrado['left'] ?? '120mm',
                    'width' => $lineaAsistenciasGrado['width'] ?? '36mm',
                    'font' => $fPromAsist,
                ],
                $pdf['linea_lengua'] ?? null,
                $f['lengua'] ?? null
            );

            $sinLengua = ($boleta['mostrar_lengua'] ?? true) === false;
            $sinArtes = ($boleta['mostrar_artes'] ?? true) === false;
            $sinDescripcion = ($boleta['mostrar_descripcion'] ?? true) === false;

            $diagRecuadro = static function (
                bool $sinValor,
                mixed $recuadro,
                array $linea,
                float $defaultWMm,
                float $defaultHMm,
            ) use ($mm, $mmCss): ?array {
                if (!$sinValor) {
                    return null;
                }

                $rec = is_array($recuadro) ? $recuadro : [];
                $width = (string) ($rec['width'] ?? $linea['width']);
                $height = (string) ($rec['height'] ?? '5mm');
                $wMm = $mm($width, $defaultWMm);
                $hMm = $mm($height, $defaultHMm);

                return [
                    'top' => (string) ($rec['top'] ?? $linea['top']),
                    'left' => (string) ($rec['left'] ?? $linea['left']),
                    'width' => $width,
                    'height' => $height,
                    'stroke' => $mmCss(max(0.35, $mm($rec['diagonal_stroke'] ?? '0.2mm', 0.2))),
                    'deg' => number_format(rad2deg(atan2($hMm, max($wMm, 0.001))), 3, '.', ''),
                    'hyp' => $mmCss(hypot($wMm, $hMm)),
                ];
            };

            $lenguaDiag = $diagRecuadro($sinLengua, $f['lengua_recuadro'] ?? null, $lineaLengua, 52.0, 5.0);
            $artesDiag = $diagRecuadro($sinArtes, $f['artes_recuadro'] ?? null, $lineaArtes, 52.0, 5.0);

            $lineaDescripcion = $mergeLine(
                [
                    'top' => $mmCss(max(0.0, $asistTopMm - 3.0)),
                    'left' => $lineaAsistenciasGrado['left'] ?? '120mm',
                    'width' => $lineaAsistenciasGrado['width'] ?? '36mm',
                    'font' => $fPromAsist,
                ],
                $pdf['linea_descripcion'] ?? null,
                $f['descripcion'] ?? null
            );
            $descripcionDiag = $diagRecuadro($sinDescripcion, $f['descripcion_recuadro'] ?? null, $lineaDescripcion, 52.0, 5.0);
            $lineaFolio = $mergeLine(
                ['top' => '41.5mm', 'left' => '24mm', 'width' => '95mm', 'font' => '10px'],
                $pdf['linea_folio'] ?? null,
                $f['folio'] ?? null
            );

            $calCfg = array_replace(
                [
                    'top' => $tbl['top'] ?? '58mm',
                    'row_h' => $tbl['row_height'] ?? '5.2mm',
                    'cols' => ['48mm', '78mm', '108mm', '138mm'],
                    'font' => '8px',
                    'cell_width' => '26mm',
                ],
                $pdf['calificaciones'] ?? []
            );
            $calTopMm = $mm($calCfg['top'] ?? '58mm', 58.0);
            $calCols = array_values($calCfg['cols'] ?? ['48mm', '78mm', '108mm', '138mm']);
            $calSubjectCount = count($calCols);
            $calRowHmm = $mm($calCfg['row_h'] ?? '5.2mm', 5.2);
            $calFont = (string) ($calCfg['font'] ?? '8px');
            $calCellW = (string) ($calCfg['cell_width'] ?? '26mm');

            $promCfg = $pdf['promedios_fila'] ?? [];
            $promGapMm = $mm($promCfg['gap_after_cal'] ?? '2.5mm', 2.5);
            $promTopMm = $calTopMm + (3 * $calRowHmm) + $promGapMm;
            if (isset($promCfg['top'])) {
                $promTopMm = $mm((string) $promCfg['top'], $promTopMm);
            }
            $promTopCss = $mmCss($promTopMm);
            $promFont = (string) ($promCfg['font'] ?? '8px');
            $promLefts = $promCfg['cols'] ?? $calCols;

            $obsCfg = $pdf['observaciones'] ?? [];
            $obsTopMm = $mm($obsCfg['top'] ?? '86mm', 86.0);
            $obsRowHmm = $mm($obsCfg['row_h'] ?? $obsCfg['block_h'] ?? '8.5mm', 8.5);
            $obsCellClipHmm = $mm($obsCfg['cell_h'] ?? (string) ($obsCfg['row_h'] ?? '8.5mm'), $obsRowHmm);
            // Si `cell_h` < `row_h`, el texto se “parte” respecto a la fila de la plantilla.
            if ($obsCellClipHmm + 0.01 < $obsRowHmm) {
                $obsCellClipHmm = $obsRowHmm;
            }
            $obsHmm = $obsRowHmm;
            $obsLeft = (string) ($obsCfg['left'] ?? '18mm');
            $obsWidth = (string) ($obsCfg['width'] ?? '175mm');
            $obsFont = (string) ($obsCfg['font'] ?? '7px');
            $obsCellW = (string) ($obsCfg['cell_w'] ?? $obsWidth);
            $obsCellH = $mmCss($obsCellClipHmm);
            $obsLineH = (string) ($obsCfg['line_h'] ?? '1.1');
            $obsTextAlign = (string) ($obsCfg['text_align'] ?? 'left');
            $obsCellWMm = $mm($obsCellW, $mm($obsWidth, 154.0));
            $obsCellHMm = $obsCellClipHmm;
            $obsDiagStroke = $mm($obsCfg['diagonal_stroke'] ?? '0.2mm', 0.2);
            $obsDiagPeriods = is_array($obsCfg['diagonal_periods'] ?? null)
                ? array_values(array_filter(array_map(
                    static fn ($v): string => strtolower(trim((string) $v)),
                    $obsCfg['diagonal_periods']
                )))
                : ['p3'];
            $obsIndividual = is_array($obsCfg['individual'] ?? null) ? $obsCfg['individual'] : [];
            // Diagonal acotada a la caja (no debe salirse ni amontonarse con otras celdas).
            // xRun = avance horizontal dentro de la celda; yDrop = bajada vertical dentro de la celda.
            $obsDiagLenFactor = max(0.05, (float) ($obsCfg['diagonal_length_factor'] ?? 1.0));
            $obsDiagMaxWidthMm = $mm($obsCfg['diagonal_max_width'] ?? ($obsCfg['diagonal_length_width'] ?? ''), 0.0);
            $obsDiagMaxDropMm = $mm($obsCfg['diagonal_max_drop_mm'] ?? '', 0.0);

            $obsXRunMm = $obsCellWMm * $obsDiagLenFactor;
            if ($obsDiagMaxWidthMm > 0.0 && $obsXRunMm > $obsDiagMaxWidthMm) {
                $obsXRunMm = $obsDiagMaxWidthMm;
            }
            // Hard clamp: nunca salir del ancho de celda.
            $obsXRunMm = min($obsXRunMm, $obsCellWMm);

            $obsYDropMm = $obsCellHMm;
            if ($obsDiagMaxDropMm > 0.0 && $obsYDropMm > $obsDiagMaxDropMm) {
                $obsYDropMm = $obsDiagMaxDropMm;
            }
            // Hard clamp: nunca salir del alto de celda.
            $obsYDropMm = min($obsYDropMm, $obsCellHMm);

            $obsDiagDeg = rad2deg(atan2($obsYDropMm, max($obsXRunMm, 0.001)));
            $obsDiagLenMm = hypot($obsXRunMm, $obsYDropMm);
            $obsHypCss = $mmCss($obsDiagLenMm);
            $obsDiagBorderCss = $mmCss(max(0.35, $obsDiagStroke));

            $pieCfg = $pdf['pie'] ?? [];
            $pieTop = (string) ($pieCfg['top'] ?? '168mm');
            $pieLeftLbl = (string) ($pieCfg['left_labels'] ?? '18mm');
            $pieLeftVal = (string) ($pieCfg['left_values'] ?? '62mm');
            $pieLblW = (string) ($pieCfg['labels_width'] ?? '42mm');
            $pieValW = (string) ($pieCfg['values_width'] ?? '130mm');
            $pieFont = (string) ($pieCfg['font'] ?? '7px');
            $pieRowGap = (string) ($pieCfg['row_gap'] ?? '8mm');
            $pieSelloFont = (string) ($pieCfg['sello_font'] ?? $pieFont);
            $pieSelloLineH = (string) ($pieCfg['sello_line_h'] ?? '1.0');

            // Evita recorte horizontal: el ancho del bloque no puede salir de la hoja.
            $pieLeftMm = $mm($pieLeftLbl, 18.0);
            $pieRequestedWidthMm = $mm($pieValW, 130.0);
            $pieRightLimitMm = $mm($pieCfg['right_limit'] ?? '205mm', 205.0);
            $pieAvailableWidthMm = max(20.0, $pieRightLimitMm - $pieLeftMm);
            $pieWidthMm = min($pieRequestedWidthMm, $pieAvailableWidthMm);
            $pieWidthCss = $mmCss($pieWidthMm);

            $qr = $f['qr'] ?? ['top' => '247mm', 'left' => '171mm', 'size' => '21mm'];
            $qrTop = (string) ($qr['top'] ?? '247mm');
            $qrLeft = (string) ($qr['left'] ?? '171mm');
            $qrSize = (string) ($qr['size'] ?? '21mm');

            $promovPdf = $pdf['promovido'] ?? [];
            $mostrarPromovido = ($pdf['mostrar_promovido'] ?? true) !== false;
            $lineaPromovidoSi = $mergeLine(
                [
                    'top' => $promovPdf['top'] ?? '200mm',
                    'left' => '48mm',
                    'width' => '10mm',
                    'font' => $promovPdf['font'] ?? '12px',
                ],
                $pdf['promovido_si'] ?? null,
                $f['promovido_marca_si'] ?? null
            );
            $lineaPromovidoNo = $mergeLine(
                [
                    'top' => $lineaPromovidoSi['top'],
                    'left' => '175mm',
                    'width' => '10mm',
                    'font' => $lineaPromovidoSi['font'],
                ],
                $pdf['promovido_no'] ?? null,
                $f['promovido_marca_no'] ?? null
            );
        @endphp

        <div class="t" style="top: {{ $lineaCurp['top'] }}; left: {{ $lineaCurp['left'] }}; width: {{ $lineaCurp['width'] }}; font-size: {{ $lineaCurp['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['curp'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaNombre['top'] }}; left: {{ $lineaNombre['left'] }}; width: {{ $lineaNombre['width'] }}; font-size: {{ $lineaNombre['font'] }};">
            {{ trim($boleta['nombre'] ?? '') }}
        </div>

        <div class="t" style="top: {{ $lineaEscuela['top'] }}; left: {{ $lineaEscuela['left'] }}; width: {{ $lineaEscuela['width'] }}; font-size: {{ $lineaEscuela['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['escuela'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaCctEscuela['top'] }}; left: {{ $lineaCctEscuela['left'] }}; width: {{ $lineaCctEscuela['width'] }}; font-size: {{ $lineaCctEscuela['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['clave_ct'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaTurnoEscuela['top'] }}; left: {{ $lineaTurnoEscuela['left'] }}; width: {{ $lineaTurnoEscuela['width'] }}; font-size: {{ $lineaTurnoEscuela['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['turno'] ?? '') }}
        </div>
        <div class="t" style="top: {{ $lineaGrupoEscuela['top'] }}; left: {{ $lineaGrupoEscuela['left'] }}; width: {{ $lineaGrupoEscuela['width'] }}; font-size: {{ $lineaGrupoEscuela['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['grupo'] ?? '') }}
        </div>

        <div class="t" style="top: {{ $lineaPromedioGeneral['top'] }}; left: {{ $lineaPromedioGeneral['left'] }}; width: {{ $lineaPromedioGeneral['width'] }}; font-size: {{ $lineaPromedioGeneral['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['promedio_grado'] ?? '') }}
        </div>
        @if($lenguaDiag)
            <div class="t" style="top: {{ $lenguaDiag['top'] }}; left: {{ $lenguaDiag['left'] }}; width: {{ $lenguaDiag['width'] }}; height: {{ $lenguaDiag['height'] }}; overflow: hidden;">
                <div style="position:absolute; left:0; top:0; width:100%; height:100%; overflow:hidden;">
                    <div style="position:absolute; left:0; top:0; width: {{ $lenguaDiag['hyp'] }}; height: 0; border-top: {{ $lenguaDiag['stroke'] }} solid #000; transform-origin: 0 0; transform: rotate({{ $lenguaDiag['deg'] }}deg);"></div>
                </div>
            </div>
        @else
            <div class="t" style="top: {{ $lineaLengua['top'] }}; left: {{ $lineaLengua['left'] }}; width: {{ $lineaLengua['width'] }}; font-size: {{ $lineaLengua['font'] }}; white-space: nowrap; overflow: hidden;">
                {{ trim($boleta['lengua'] ?? '') }}
            </div>
        @endif
        @if($artesDiag)
            <div class="t" style="top: {{ $artesDiag['top'] }}; left: {{ $artesDiag['left'] }}; width: {{ $artesDiag['width'] }}; height: {{ $artesDiag['height'] }}; overflow: hidden;">
                <div style="position:absolute; left:0; top:0; width:100%; height:100%; overflow:hidden;">
                    <div style="position:absolute; left:0; top:0; width: {{ $artesDiag['hyp'] }}; height: 0; border-top: {{ $artesDiag['stroke'] }} solid #000; transform-origin: 0 0; transform: rotate({{ $artesDiag['deg'] }}deg);"></div>
                </div>
            </div>
        @else
            <div class="t" style="top: {{ $lineaArtes['top'] }}; left: {{ $lineaArtes['left'] }}; width: {{ $lineaArtes['width'] }}; font-size: {{ $lineaArtes['font'] }}; white-space: nowrap; overflow: hidden;">
                {{ trim($boleta['artes'] ?? '') }}
            </div>
        @endif
        @if($descripcionDiag)
            <div class="t" style="top: {{ $descripcionDiag['top'] }}; left: {{ $descripcionDiag['left'] }}; width: {{ $descripcionDiag['width'] }}; height: {{ $descripcionDiag['height'] }}; overflow: hidden;">
                <div style="position:absolute; left:0; top:0; width:100%; height:100%; overflow:hidden;">
                    <div style="position:absolute; left:0; top:0; width: {{ $descripcionDiag['hyp'] }}; height: 0; border-top: {{ $descripcionDiag['stroke'] }} solid #000; transform-origin: 0 0; transform: rotate({{ $descripcionDiag['deg'] }}deg);"></div>
                </div>
            </div>
        @else
            <div class="t" style="top: {{ $lineaDescripcion['top'] }}; left: {{ $lineaDescripcion['left'] }}; width: {{ $lineaDescripcion['width'] }}; font-size: {{ $lineaDescripcion['font'] }}; white-space: nowrap; overflow: hidden;">
                {{ trim($boleta['descripcion'] ?? '') }}
            </div>
        @endif
        <div class="t" style="top: {{ $lineaAsistenciasGrado['top'] }}; left: {{ $lineaAsistenciasGrado['left'] }}; width: {{ $lineaAsistenciasGrado['width'] }}; font-size: {{ $lineaAsistenciasGrado['font'] }}; white-space: nowrap; overflow: hidden;">
            {{ trim($boleta['asistencias'] ?? '') }}
        </div>

        <div class="t bold" style="top: {{ $lineaFolio['top'] }}; left: {{ $lineaFolio['left'] }}; width: {{ $lineaFolio['width'] }}; font-size: {{ $lineaFolio['font'] }};">
            {{ trim($boleta['folio'] ?? '') }}
        </div>

        @foreach(['b1', 'b2', 'b3'] as $rowIdx => $bk)
            @php
                $top = $mmCss($calTopMm + ($rowIdx * $calRowHmm));
            @endphp
            @for($cf = 0; $cf < $calSubjectCount; $cf++)
                @php
                    $cell = $cal[$cf] ?? [];
                    $left = $calCols[$cf] ?? $calCols[0];
                @endphp
                <div class="t" style="top: {{ $top }}; left: {{ $left }}; width: {{ $calCellW }}; text-align:center; font-size: {{ $calFont }};">
                    {{ is_array($cell) ? ($cell[$bk] ?? '') : '' }}
                </div>
            @endfor
        @endforeach

        @foreach($proms as $i => $p)
            @if($i >= $calSubjectCount)
                @break
            @endif
            @php $left = $promLefts[$i] ?? ($calCols[$i] ?? '48mm'); @endphp
            <div class="t" style="top: {{ $promTopCss }}; left: {{ $left }}; width: {{ $calCellW }}; text-align:center; font-size: {{ $promFont }};">
                {{ $p }}
            </div>
        @endforeach

        @php
            // Orden requerido por boleta: 1er periodo (todas las materias), luego 2do, luego 3ro.
            $obsEntries = [];
            foreach (['p1', 'p2', 'p3'] as $bk) {
                foreach ($obs as $cfIdx => $bloque) {
                    $b = is_array($bloque) ? $bloque : [];
                    $cf = ((int) $cfIdx) + 1;
                    $obsEntries[] = [
                        'key' => $bk . '_cf' . $cf, // ej. p1_cf1, p2_cf3, p3_cf4
                        'periodo' => $bk,
                        'txt' => trim((string) ($b[$bk] ?? '')),
                    ];
                }
            }
        @endphp
        @foreach($obsEntries as $i => $entry)
            @php
                $rowCfg = is_array($obsIndividual[$entry['key']] ?? null)
                    ? $obsIndividual[$entry['key']]
                    : (is_array($obsIndividual[$i] ?? null) ? $obsIndividual[$i] : []);

                $rowTopMm = $obsTopMm + ($i * $obsHmm);
                if (isset($rowCfg['delta_top'])) {
                    $rowTopMm += $mm($rowCfg['delta_top'], 0.0);
                }
                $top = isset($rowCfg['top']) ? (string) $rowCfg['top'] : $mmCss($rowTopMm);
                $left = (string) ($rowCfg['left'] ?? $obsLeft);
                $width = (string) ($rowCfg['width'] ?? $obsCellW);
                $height = (string) ($rowCfg['cell_h'] ?? $obsCellH);
                $font = (string) ($rowCfg['font'] ?? $obsFont);
                $lineH = (string) ($rowCfg['line_h'] ?? $obsLineH);
                $textAlign = (string) ($rowCfg['text_align'] ?? $obsTextAlign);

                $obsLine = trim(preg_replace('/\s+/u', ' ', $entry['txt']));
                $obsIsEmpty = $obsLine === '';
                $obsPeriodo = strtolower(trim((string) ($entry['periodo'] ?? '')));
                $obsShowDiag = $obsIsEmpty && in_array($obsPeriodo, $obsDiagPeriods, true);
            @endphp
            <div class="t wrap" style="top: {{ $top }}; left: {{ $left }}; width: {{ $width }}; height: {{ $height }}; max-height: {{ $height }}; overflow: hidden; line-height: {{ $lineH }}; font-size: {{ $font }}; text-align: {{ $textAlign }}; position: absolute; box-sizing: border-box; padding: {{ $obsShowDiag ? '0' : '0.2mm 0.4mm 0 0.4mm' }};">
                @if(!$obsIsEmpty)
                    {{ $obsLine }}
                @elseif($obsShowDiag)
                    {{-- geometría global usa cell_w/`row_h`; cada fila puede sobrescribir width/cell_h en `individual` --}}
                    @php
                        $diagCellWMm = $mm($width, $obsCellWMm);
                        $diagCellHMm = $mm($height, $obsCellHMm);
                        $dxRunMm = $diagCellWMm * $obsDiagLenFactor;
                        if ($obsDiagMaxWidthMm > 0.0 && $dxRunMm > $obsDiagMaxWidthMm) {
                            $dxRunMm = $obsDiagMaxWidthMm;
                        }
                        $dxRunMm = min($dxRunMm, $diagCellWMm);
                        $dyDropMm = $diagCellHMm;
                        if ($obsDiagMaxDropMm > 0.0 && $dyDropMm > $obsDiagMaxDropMm) {
                            $dyDropMm = $obsDiagMaxDropMm;
                        }
                        $dyDropMm = min($dyDropMm, $diagCellHMm);
                        $diagDegRow = rad2deg(atan2($dyDropMm, max($dxRunMm, 0.001)));
                        $hypCssRow = $mmCss(hypot($dxRunMm, $dyDropMm));
                    @endphp
                    <div style="position:absolute; left:0; top:0; width:100%; height:100%; overflow:hidden;">
                        <div style="position:absolute; left:0; top:0; width: {{ $hypCssRow }}; height: 0; border-top: {{ $obsDiagBorderCss }} solid #000; transform-origin: 0 0; transform: rotate({{ number_format($diagDegRow, 3, '.', '') }}deg);"></div>
                    </div>
                @endif
            </div>
        @endforeach

        @php
            $lblAutoridad = trim((string) ($boleta['etiqueta_autoridad_educativa'] ?? ''));
            if ($lblAutoridad === '') {
                $lblAutoridad = 'Autoridad Educativa:';
            }
            $lblCert = trim((string) ($boleta['etiqueta_certificado'] ?? ''));
            if ($lblCert === '') {
                $lblCert = 'No. Certificado Autoridad Educativa:';
            }
            $lblSello = trim((string) ($boleta['etiqueta_sello'] ?? ''));
            if ($lblSello === '') {
                $lblSello = 'Sello digital autoridad educativa:';
            }
            $lblExp = trim((string) ($boleta['etiqueta_lugar_fecha'] ?? ''));
            if ($lblExp === '') {
                $lblExp = 'Lugar y fecha de expedición:';
            }
        @endphp

        @php
            $vAutoridadPdf = trim((string) ($boleta['autoridad_educativa'] ?? ''));
            if ($vAutoridadPdf === '') {
                $vAutoridadPdf = trim((string) ($boleta['autoeduca'] ?? ''));
            }

            $vCertPdf = trim((string) ($boleta['certificado_autoridad'] ?? ''));
            if ($vCertPdf === '') {
                $vCertPdf = trim((string) ($boleta['no_cert_autor_edu'] ?? ''));
            }

            $vSelloPdf = trim((string) ($boleta['sello_digital'] ?? ''));
            if ($vSelloPdf === '' || strcasecmp($vSelloPdf, 'SelloDig') === 0 || preg_match('/^Resource id #\d+$/i', $vSelloPdf)) {
                $vSelloPdf = trim((string) ($boleta['sello_dig'] ?? ''));
            }
            if ($vSelloPdf === '' || strcasecmp($vSelloPdf, 'SelloDig') === 0 || preg_match('/^Resource id #\d+$/i', $vSelloPdf)) {
                $vSelloPdf = '';
            }
            if ($vSelloPdf === '' && is_array($boleta['raw'] ?? null)) {
                $vSelloPdf = \App\Support\SelloFromBoletaRow::extract($boleta['raw']);
            }

            if ((bool) env('BOLETA_DEBUG_SELLO', false)) {
                \Illuminate\Support\Facades\Log::info('boleta.sello_debug.view', [
                    'curp' => trim((string) ($boleta['curp'] ?? '')),
                    'source_key' => trim((string) ($boleta['source_key'] ?? '')),
                    'sello_len' => strlen(trim((string) $vSelloPdf)),
                    'sello_head20' => substr(trim((string) $vSelloPdf), 0, 20),
                ]);
            }

            $vExpedicionPdf = trim((string) ($boleta['expedicion'] ?? ''));
            if ($vExpedicionPdf === '') {
                $vExpedicionPdf = trim((string) ($boleta['lug_y_fech_exp'] ?? ''));
            }
        @endphp
        <div class="t xs wrap" style="top: {{ $pieTop }}; left: {{ $pieLeftLbl }}; width: {{ $pieWidthCss }}; max-width: {{ $pieWidthCss }}; font-size: {{ $pieFont }}; line-height: 1.08; word-break: break-all; overflow-wrap: anywhere;">
            <div style="margin-bottom: {{ $pieRowGap }}; word-break: break-all; overflow-wrap: anywhere;"><strong>{{ $lblAutoridad }}</strong> {{ $vAutoridadPdf }}</div>
            <div style="margin-bottom: {{ $pieRowGap }}; word-break: break-all; overflow-wrap: anywhere;"><strong>{{ $lblCert }}</strong> {{ $vCertPdf }}</div>
            <div style="margin-bottom: {{ $pieRowGap }}; word-break: break-all; overflow-wrap: anywhere; font-size: {{ $pieSelloFont }}; line-height: {{ $pieSelloLineH }};"><strong>{{ $lblSello }}</strong> {{ $vSelloPdf }}</div>
            <div style="word-break: break-all; overflow-wrap: anywhere;"><strong>{{ $lblExp }}</strong> {{ $vExpedicionPdf }}</div>
        </div>

        @if(!empty($qrBase64))
            <img class="t" style="top: {{ $qrTop }}; left: {{ $qrLeft }}; width: {{ $qrSize }}; height: {{ $qrSize }};" src="{{ $qrBase64 }}" alt="QR">
        @else
            <div class="t xs wrap" style="top: {{ $qrTop }}; left: {{ $qrLeft }}; width: {{ $qrSize }}; font-size: 6px;">
                QR: {{ $qrPayload }}
            </div>
        @endif

        @php
            $marcaX = static function (mixed $v): bool {
                return strtoupper(trim((string) $v)) === 'X';
            };
        @endphp
        @if($mostrarPromovido)
        <div class="t bold" style="top: {{ $lineaPromovidoSi['top'] }}; left: {{ $lineaPromovidoSi['left'] }}; width: {{ $lineaPromovidoSi['width'] }}; font-size: {{ $lineaPromovidoSi['font'] }}; text-align: center;">
            @if($marcaX($boleta['promovido_si'] ?? ''))
                X
            @endif
        </div>
        <div class="t bold" style="top: {{ $lineaPromovidoNo['top'] }}; left: {{ $lineaPromovidoNo['left'] }}; width: {{ $lineaPromovidoNo['width'] }}; font-size: {{ $lineaPromovidoNo['font'] }}; text-align: center;">
            @if($marcaX($boleta['promovido_no'] ?? ''))
                X
            @endif
        </div>
        @endif

    </div>
</div>
</body>
</html>
