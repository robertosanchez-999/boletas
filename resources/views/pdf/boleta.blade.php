<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; size: A4 portrait; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #111; font-size: {{ $layout['font_size'] ?? '9px' }}; }
        .page { position: relative; width: 210mm; height: 297mm; overflow: visible; }
        .bg { position: absolute; top: 0; left: 0; width: 210mm; height: 297mm; z-index: 1; }
        .layer { position: absolute; inset: 0; z-index: 2; }
        .field { position: absolute; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .field-wrap { position: absolute; white-space: normal; word-break: break-all; line-height: 1.08; }
        .qr { position: absolute; z-index: 4; background: #fff; border: 0.2mm solid #666; }
        .grade-table { position: absolute; border-collapse: collapse; font-size: 8px; }
        .grade-table th, .grade-table td { border: 1px solid #777; padding: 0.6mm 0.8mm; text-align: center; background: rgba(255,255,255,0.87); }
        .grade-table td.label { text-align: left; }
        .grid-line-v, .grid-line-h { position: absolute; z-index: 3; background: rgba(255,0,0,0.25); }
        .grid-line-v { width: 0.2mm; top: 0; height: 297mm; }
        .grid-line-h { height: 0.2mm; left: 0; width: 210mm; }
    </style>
</head>
<body>
@php
    $imgBase64 = \App\Support\BoletaTemplateImage::base64DataUri((string) ($boleta['template'] ?? ''));
@endphp
<div class="page">
    @if($imgBase64)
        <img class="bg" src="{{ $imgBase64 }}" alt="Plantilla">
    @endif
    <div class="layer">
        @php
            $f = $layout['fields'] ?? [];
            $t = $layout['table'] ?? [];
            $rows = array_slice($boleta['calificaciones'] ?? [], 0, (int) ($t['max_rows'] ?? 10));
            $debug = config('boleta_layouts.debug.show_grid', false);
            $step = (int) config('boleta_layouts.debug.step_mm', 10);
        @endphp

        @if($debug)
            @for($x = 0; $x <= 210; $x += max($step, 5))
                <div class="grid-line-v" style="left: {{ $x }}mm;"></div>
            @endfor
            @for($y = 0; $y <= 297; $y += max($step, 5))
                <div class="grid-line-h" style="top: {{ $y }}mm;"></div>
            @endfor
        @endif

        <div class="field" style="top:{{ $f['nombre']['top'] ?? '25mm' }};left:{{ $f['nombre']['left'] ?? '20mm' }};width:{{ $f['nombre']['width'] ?? '150mm' }};">{{ $boleta['nombre'] }}</div>
        <div class="field" style="top:{{ $f['curp']['top'] ?? '32mm' }};left:{{ $f['curp']['left'] ?? '20mm' }};width:{{ $f['curp']['width'] ?? '50mm' }};">{{ $boleta['curp'] }}</div>
        <div class="field" style="top:{{ $f['nivel']['top'] ?? '32mm' }};left:{{ $f['nivel']['left'] ?? '80mm' }};width:{{ $f['nivel']['width'] ?? '35mm' }};">{{ strtoupper($boleta['nivel']) }}</div>
        <div class="field" style="top:{{ $f['grado']['top'] ?? '32mm' }};left:{{ $f['grado']['left'] ?? '120mm' }};width:{{ $f['grado']['width'] ?? '12mm' }};">{{ $boleta['grado'] }}</div>
        <div class="field" style="top:{{ $f['grupo']['top'] ?? '32mm' }};left:{{ $f['grupo']['left'] ?? '138mm' }};width:{{ $f['grupo']['width'] ?? '12mm' }};">{{ $boleta['grupo'] }}</div>
        <div class="field" style="top:{{ $f['escuela']['top'] ?? '38mm' }};left:{{ $f['escuela']['left'] ?? '20mm' }};width:{{ $f['escuela']['width'] ?? '160mm' }};">{{ $boleta['escuela'] }}</div>
        <div class="field" style="top:{{ $f['asistencias']['top'] ?? '44mm' }};left:{{ $f['asistencias']['left'] ?? '138mm' }};width:{{ $f['asistencias']['width'] ?? '20mm' }};">{{ $boleta['asistencias'] }}</div>
        <div class="field" style="top:{{ $f['folio']['top'] ?? '50mm' }};left:{{ $f['folio']['left'] ?? '20mm' }};width:{{ $f['folio']['width'] ?? '50mm' }};">{{ $boleta['folio'] }}</div>
        <div class="field" style="top:{{ $f['expedicion']['top'] ?? '50mm' }};left:{{ $f['expedicion']['left'] ?? '85mm' }};width:{{ $f['expedicion']['width'] ?? '80mm' }};">{{ $boleta['expedicion'] }}</div>

        <table class="grade-table" style="top:{{ $t['top'] ?? '60mm' }};left:{{ $t['left'] ?? '15mm' }};width:{{ $t['width'] ?? '180mm' }};">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Materia/Campo</th>
                    <th>B1</th>
                    <th>B2</th>
                    <th>B3</th>
                    <th>Prom.</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $i => $cal)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="label">{{ $boleta['materias'][$i] ?? ('Materia ' . ($i + 1)) }}</td>
                    <td>{{ $cal['b1'] ?? '' }}</td>
                    <td>{{ $cal['b2'] ?? '' }}</td>
                    <td>{{ $cal['b3'] ?? '' }}</td>
                    <td>{{ $boleta['promedios'][$i] ?? '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div class="field" style="top:{{ $f['autoridad_educativa']['top'] ?? '274mm' }};left:{{ $f['autoridad_educativa']['left'] ?? '20mm' }};width:{{ $f['autoridad_educativa']['width'] ?? '165mm' }};">{{ $boleta['autoridad_educativa'] }}</div>
        <div class="field" style="top:{{ $f['certificado_autoridad']['top'] ?? '280mm' }};left:{{ $f['certificado_autoridad']['left'] ?? '20mm' }};width:{{ $f['certificado_autoridad']['width'] ?? '165mm' }};">{{ $boleta['certificado_autoridad'] }}</div>
        @php
            $selloPdf = trim((string) ($boleta['sello_digital'] ?? ''));
            if ($selloPdf === '' && is_array($boleta['raw'] ?? null)) {
                $selloPdf = \App\Support\SelloFromBoletaRow::extract($boleta['raw']);
            }
        @endphp
        <div class="field-wrap" style="top:{{ $f['sello_digital']['top'] ?? '271mm' }};left:{{ $f['sello_digital']['left'] ?? '20mm' }};width:{{ $f['sello_digital']['width'] ?? '155mm' }};font-size:{{ $f['sello_digital']['font'] ?? '6px' }};">{{ $selloPdf }}</div>

        @php
            $qr = $f['qr'] ?? ['top' => '248mm', 'left' => '170mm', 'size' => '22mm'];
            $qrTop = $qr['top'] ?? '248mm';
            $qrLeft = $qr['left'] ?? '170mm';
            $qrSize = $qr['size'] ?? '22mm';
        @endphp
        @if(!empty($qrBase64))
            <img class="qr" style="top:{{ $qrTop }};left:{{ $qrLeft }};width:{{ $qrSize }};height:{{ $qrSize }};" src="{{ $qrBase64 }}" alt="QR">
        @else
            <div class="field" style="top:{{ $qrTop }};left:{{ $qrLeft }};width:{{ $qrSize }};">QR: {{ $qrPayload }}</div>
        @endif
    </div>
</div>
</body>
</html>
