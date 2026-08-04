<?php

// Tras editar este archivo: si usas `php artisan config:cache`, ejecuta `php artisan config:clear`
// (o `optimize:clear`) para que Laravel vuelva a leer los milímetros.

return [
    'debug' => [
        'show_grid' => env('BOLETA_DEBUG_GRID', false),
        'step_mm' => 10,
    ],

    'default' => [
        'font_size' => '9px',
        'fields' => [
            'nombre' => ['top' => '27mm', 'left' => '22mm', 'width' => '150mm'],
            'curp' => ['top' => '34mm', 'left' => '22mm', 'width' => '60mm'],
            'nivel' => ['top' => '34mm', 'left' => '85mm', 'width' => '35mm'],
            'grado' => ['top' => '34mm', 'left' => '122mm', 'width' => '15mm'],
            'grupo' => ['top' => '34mm', 'left' => '140mm', 'width' => '15mm'],
            'escuela' => ['top' => '40mm', 'left' => '22mm', 'width' => '160mm'],
            'docente' => ['top' => '46mm', 'left' => '22mm', 'width' => '100mm'],
            'asistencias' => ['top' => '46mm', 'left' => '140mm', 'width' => '25mm'],
            'folio' => ['top' => '52mm', 'left' => '22mm', 'width' => '50mm'],
            'expedicion' => ['top' => '52mm', 'left' => '90mm', 'width' => '70mm'],
            'autoridad_educativa' => ['top' => '274mm', 'left' => '20mm', 'width' => '170mm'],
            'certificado_autoridad' => ['top' => '280mm', 'left' => '20mm', 'width' => '170mm'],
            'sello_digital' => ['top' => '271mm', 'left' => '20mm', 'width' => '155mm', 'font' => '6px'],
            'qr' => ['top' => '248mm', 'left' => '170mm', 'size' => '22mm'],
        ],
        'table' => [
            'top' => '62mm',
            'left' => '15mm',
            'width' => '180mm',
            'row_height' => '5mm',
            'max_rows' => 10,
        ],
    ],

    'preescolar' => [
        'table' => ['max_rows' => 6],
        'fields' => [
            'qr' => ['top' => '255mm', 'left' => '175mm', 'size' => '20mm'],
        ],
        'pdf' => [
            'linea_nombre' => ['top' => '27mm', 'left' => '22mm', 'width' => '150mm', 'font' => '9px'],
            'linea_curp' => ['top' => '34mm', 'left' => '22mm', 'width' => '60mm', 'font' => '9px'],
            'linea_nivel' => ['top' => '34mm', 'left' => '85mm', 'width' => '35mm', 'font' => '9px'],
            'linea_grado' => ['top' => '34mm', 'left' => '122mm', 'width' => '15mm', 'font' => '9px'],
            'linea_grupo' => ['top' => '34mm', 'left' => '140mm', 'width' => '15mm', 'font' => '9px'],
            'linea_escuela' => ['top' => '40mm', 'left' => '22mm', 'width' => '90mm', 'font' => '9px'],
            'linea_cct_escuela' => ['top' => '40mm', 'left' => '120mm', 'width' => '32mm', 'font' => '9px'],
            'linea_turno' => ['top' => '52mm', 'left' => '169mm', 'width' => '20mm', 'font' => '9px'],
            'linea_docente' => ['top' => '46mm', 'left' => '22mm', 'width' => '100mm', 'font' => '9px'],
            'linea_asistencias' => ['top' => '46mm', 'left' => '140mm', 'width' => '25mm', 'font' => '9px'],
            'linea_folio' => ['top' => '52mm', 'left' => '22mm', 'width' => '50mm', 'font' => '9px'],
            'linea_lengua' => ['top' => '46mm', 'left' => '22mm', 'width' => '60mm', 'font' => '9px'],
            'linea_expedicion' => ['top' => '52mm', 'left' => '90mm', 'width' => '70mm', 'font' => '9px'],

            'observaciones' => [
                'top' => '69mm',
                'row_h' => '11mm',
                'cell_h' => '11mm',
                'left' => '45mm',
                'width' => '154mm',
                'font' => '8px',
                'line_h' => '1.05',
                'individual' => [
                    'b1_cf1' => ['top' => '69mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b1_cf2' => ['top' => '82mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b1_cf3' => ['top' => '95.5mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b1_cf4' => ['top' => '107.5mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b2_cf1' => ['top' => '122mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b2_cf2' => ['top' => '136mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b2_cf3' => ['top' => '149.7mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b2_cf4' => ['top' => '163.5mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b3_cf1' => ['top' => '176.6mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b3_cf2' => ['top' => '190mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b3_cf3' => ['top' => '203.6mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                    'b3_cf4' => ['top' => '217.7mm', 'left' => '45mm', 'width' => '154mm', 'cell_h' => '11mm'],
                ],
            ],

            'pie' => [
                'top' => '250mm',
                'left' => '35mm',
                'width' => '150mm',
                'font' => '8px',
                'row_gap' => '1.0mm',
                'sello_font' => '8px',
                'sello_line_h' => '1.0',
            ],

            'fecha_generacion_manual' => '',
            'fecha_generacion_por_ciclo' => [
                '25' => '16/07/2025',
                '26' => '15/07/2026',
            ],
        ],
    ],

    'primaria' => [
        'table' => ['max_rows' => 4],
    ],

    'secundaria' => [
        'table' => ['max_rows' => 10],
    ],

    // Ajustes finos por grado. Modifica estos valores para alinear al formato oficial.
    'preescolar_1' => [
        'fields' => [
            'nombre' => ['top' => '43mm', 'left' => '64mm', 'width' => '150mm'],
            'curp' => ['top' => '43.2mm', 'left' => '164mm', 'width' => '60mm'],
            'nivel' => ['top' => '34mm', 'left' => '85mm', 'width' => '35mm'],
            'grupo' => ['top' => '52mm', 'left' => '195mm', 'width' => '15mm'],
            'escuela' => ['top' => '52mm', 'left' => '32mm', 'width' => '160mm'],
            'cct_escuela' => ['top' => '52mm', 'left' => '133mm', 'width' => '32mm'],
            'turno_escuela' => ['top' => '52mm', 'left' => '180mm', 'width' => '20mm'],
            'grupo_escuela' => ['top' => '52mm', 'left' => '200mm', 'width' => '15mm'],
            'asistencias' => ['top' => '234.5mm', 'left' => '106mm', 'width' => '25mm'],
            'lengua' => ['top' => '234.5mm', 'left' => '35mm', 'width' => '60mm'],
            'lengua_recuadro' => ['top' => '234mm', 'left' => '31.6mm', 'width' => '48.8mm', 'height' => '4.4mm', 'diagonal_stroke' => '0.1mm'],
            'folio' => ['top' => '241mm', 'left' => '35mm', 'width' => '50mm'],
            'expedicion' => ['top' => '52mm', 'left' => '92mm', 'width' => '70mm'],
            'autoridad_educativa' => ['top' => '274mm', 'left' => '35mm', 'width' => '170mm'],
            'qr' => ['top' => '255mm', 'left' => '7mm', 'size' => '22mm'],

            'pie' => [
                'top' => '254mm',
                'left' => '34mm',
                'width' => '170mm',
                'font' => '8px',
                'row_gap' => '1.0mm',
                'sello_font' => '8px',
                'sello_line_h' => '1.0',
            ],
        ],
        'pdf' => [
            'pie' => [
                'top' => '254mm',
                'left' => '34mm',
                'width' => '170mm',
                'font' => '8px',
                'row_gap' => '1.0mm',
                'sello_font' => '8px',
                'sello_line_h' => '1.0',
            ],
        ],
    ],
    'preescolar_2' => ['inherit_from' => 'preescolar_1'],
    'preescolar_3' => ['inherit_from' => 'preescolar_1'],
    'primaria_1' => [
        'inherit_from' => 'primaria_6',
        'fields' => [
            'promedio_general' => ['top' => '69mm', 'left' => '173mm', 'width' => '30mm'],
            'asistencias_grado' => ['top' => '82.5mm', 'left' => '173mm', 'width' => '30mm'],
        ],
        'pdf' => [
            'mostrar_promovido' => false,
            'linea_promedio_general' => ['top' => '69mm', 'left' => '173mm', 'width' => '30mm', 'font' => '9px'],
            'linea_asistencias' => ['top' => '82.5mm', 'left' => '173mm', 'width' => '30mm', 'font' => '9px'],
        ],
    ],
    'primaria_2' => ['inherit_from' => 'primaria_6'],
    'primaria_3' => ['inherit_from' => 'primaria_6'],
    'primaria_4' => ['inherit_from' => 'primaria_6'],
    'primaria_5' => ['inherit_from' => 'primaria_6'],
    'primaria_6' => [
        // Posiciones `top`/`left`/`width` aquí mueven el PDF (tienen prioridad sobre `pdf.linea_*`).
        'fields' => [
            // CURP + nombre en cajas distintas (ver `pdf.linea_curp` / `pdf.linea_nombre`).
            // Nombre: +0,3 cm abajo respecto a la fila de la CURP (CURP 35.5mm, nombre 38.8mm).
            // CURP: “10 cm a la izquierda” desde 10mm → quedaría fuera de hoja; se usa 2mm (máximo izquierda). Si era 1 cm, usa left ~12mm.
            'nombre' => ['top' => '38.2mm', 'left' => '63.5mm', 'width' => '165mm'],
            'curp' => ['top' => '38.2mm', 'left' => '163mm', 'width' => '165mm'],
            'nivel' => ['top' => '52mm', 'left' => '88mm', 'width' => '33mm'],
            'grado' => ['top' => '52mm', 'left' => '123mm', 'width' => '12mm'],
            'grupo' => ['top' => '52mm', 'left' => '138mm', 'width' => '12mm'],
            // Misma fila: nombre CT (solo texto escuela) + CCT + turno + grupo en cajas aparte (`cct_escuela`, etc.).
            'escuela' => ['top' => '45.17mm', 'left' => '31.8mm', 'width' => '82mm'],
            'cct_escuela' => ['top' => '45.17mm', 'left' => '130.4mm', 'width' => '82mm'],
            'turno_escuela' => ['top' => '45.17mm', 'left' => '166.4mm', 'width' => '82mm'],
            'grupo_escuela' => ['top' => '45.17mm', 'left' => '193mm', 'width' => '18mm'],
            // Promedio y asistencias (grados 2–6; grado 1 sobreescribe en `primaria_1`).
            'lengua' => ['top' => '56mm', 'left' => '170mm', 'width' => '52mm'],
            'lengua_recuadro' => ['top' => '52.9mm', 'left' => '150mm', 'width' => '52.2mm', 'height' => '7.4mm', 'diagonal_stroke' => '0.1mm'],
            'promedio_general' => ['top' => '82.7mm', 'left' => '154mm', 'width' => '36mm'],
            'asistencias_grado' => ['top' => '82.7mm', 'left' => '193mm', 'width' => '36mm'],
            'asistencias' => ['top' => '90mm', 'left' => '150mm', 'width' => '20mm'],
            'folio' => ['top' => '95mm', 'left' => '163mm', 'width' => '55mm'],
            // Marcas promovido SI / NO (solo "X"); posiciones distintas en la plantilla.
            'promovido_marca_si' => ['top' => '68mm', 'left' => '151mm', 'width' => '10mm'],
            'promovido_marca_no' => ['top' => '68mm', 'left' => '193mm', 'width' => '10mm'],
            'expedicion' => ['top' => '70.5mm', 'left' => '92mm', 'width' => '75mm'],
            'autoridad_educativa' => ['top' => '273mm', 'left' => '20mm', 'width' => '172mm'],
            'certificado_autoridad' => ['top' => '279mm', 'left' => '38mm', 'width' => '172mm'],
            'qr' => ['top' => '255mm', 'left' => '7mm', 'size' => '23mm'],
        ],
        // Layout específico para `resources/views/pdf/primaria_6.blade.php` (sin tabla HTML encima del fondo).
        // Ajusta milímetros aquí hasta que coincida con tu JPG oficial.
        'pdf' => [
            'linea_curp' => ['top' => '35.5mm', 'left' => '2mm', 'width' => '72mm', 'font' => '10px'],
            'linea_nombre' => ['top' => '38.8mm', 'left' => '30mm', 'width' => '165mm', 'font' => '10px'],
            'linea_alumno' => ['top' => '38.8mm', 'left' => '30mm', 'width' => '165mm', 'font' => '10px'],
            'linea_escuela' => ['top' => '45.5mm', 'left' => '31.8mm', 'width' => '82mm', 'font' => '9px'],
            'linea_cct_escuela' => ['left' => '118mm', 'width' => '32mm', 'font' => '9px'],
            'linea_turno_escuela' => ['left' => '152mm', 'width' => '24mm', 'font' => '9px'],
            'linea_grupo_escuela' => ['left' => '178mm', 'width' => '18mm', 'font' => '9px'],
            'linea_prom_asist' => ['top' => '82.7mm', 'font' => '9px'],
            'linea_promedio_general' => ['left' => '154mm', 'width' => '36mm', 'font' => '9px'],
            'linea_asistencias' => ['left' => '193mm', 'width' => '36mm', 'font' => '9px'],
            'linea_folio' => ['top' => '61.5mm', 'left' => '24mm', 'width' => '95mm', 'font' => '11px'],

            // Filas = bimestres (B1,B2,B3); columnas = campos formativos (CF1..CF4), como en la boleta impresa.
            'calificaciones' => [
                'top' => '70mm',
                'row_h' => '9mm',
                'cols' => ['22mm', '45mm', '70mm', '98mm'],
                'font' => '8px',
            ],

            'promedios_fila' => [
                'gap_after_cal' => '0.2mm',
                'font' => '8px',
                'cols' => ['22mm', '45mm', '70mm', '98mm'],
            ],

            'observaciones' => [
                'top' => '111mm',
                // Lista vertical: 12 renglones (4 materias x 3 periodos)
                'row_h' => '9mm',
                'left' => '39.7mm',
                'width' => '154mm',
                'font' => '8.5px',
                'cell_w' => '154mm',
                // Debe coincidir con `row_h` para que no “corte” el texto en medio de la fila
                'cell_h' => '9mm',
                // Interlineado CSS (no mm)
                'line_h' => '1.0',
                'text_align' => 'left',
                // Grosor de la diagonal en celdas vacías.
                'diagonal_stroke' => '0.20mm',
              
                'diagonal_periods' => ['p1', 'p2', 'p3'],
                'diagonal_length_factor' => 1.0,
                'diagonal_max_width' => '',
                'diagonal_max_drop_mm' => '',
                
                'individual' => [

                    'p1_cf1' => ['top' => '111.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p1_cf2' => ['top' => '120.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p1_cf3' => ['top' => '129.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p1_cf4' => ['top' => '138.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],

                    'p2_cf1' => ['top' => '147.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p2_cf2' => ['top' => '156.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p2_cf3' => ['top' => '165.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p2_cf4' => ['top' => '174.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    
                    'p3_cf1' => ['top' => '183.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p3_cf2' => ['top' => '192.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p3_cf3' => ['top' => '201.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                    'p3_cf4' => ['top' => '210.0mm', 'left' => '39.7mm', 'width' => '154mm', 'cell_h' => '8.2mm'],
                ],
            ],

            'pie' => [
                'top' => '256mm',
                'left_labels' => '35mm',
                'left_values' => '75mm',
                'labels_width' => '50mm',
                'values_width' => '190mm',
                'right_limit' => '203mm',
                'row_gap' => '1.0mm',
                'font' => '8px',
                'sello_font' => '8px',
                'sello_line_h' => '0.95',
            ],

            
            'fecha_generacion_manual' => '',
            
            'fecha_generacion_por_ciclo' => [
                '25' => '16/07/2025',
                '26' => '15/07/2026',
            ],

            
            'promovido' => ['top' => '10mm', 'font' => '12px'],
            'mostrar_promovido' => true,
            'promovido_si' => ['left' => '140mm', 'width' => '10mm'],
            'promovido_no' => ['left' => '175mm', 'width' => '10mm'],
        ],
        'table' => [
            'top' => '79mm',
            'left' => '14mm',
            'width' => '182mm',
            'max_rows' => 4,
        ],
    ],

    // Boleta tipo primaria_6 pero con 10 materias; afinar `cols` y `cell_width` al JPG sec_*.jpg de cada ciclo.
    // Secundaria: 8 materias en PDF (sin Artes ni Tecnología: oprommat9/ocalmat9 y *10). Ajusta `fields`/`pdf` si la plantilla sec_*.jpg difiere.
    'secundaria_pdf' => [
        'inherit_from' => 'primaria_6',
        'table' => [
            'max_rows' => 10,
        ],
        'fields' => [
            'nombre' => ['top' => '42.8mm', 'left' => '63.9mm', 'width' => '165mm'],
            'curp' => ['top' => '42.8mm', 'left' => '163.8mm', 'width' => '72mm'],
            'escuela' => ['top' => '52mm', 'left' => '32.3mm', 'width' => '82mm'],
            'cct_escuela' => ['top' => '52mm', 'left' => '133mm', 'width' => '32mm'],
            'turno_escuela' => ['top' => '52mm', 'left' => '168.8mm', 'width' => '24mm'],
            'grupo_escuela' => ['top' => '52mm', 'left' => '195mm', 'width' => '20mm'],
            'nivel' => ['top' => '51.8mm', 'left' => '88mm', 'width' => '33mm'],
            'grado' => ['top' => '51.8mm', 'left' => '123mm', 'width' => '12mm'],
            'grupo' => ['top' => '51.8mm', 'left' => '138mm', 'width' => '12mm'],
            'promedio_general' => ['top' => '174.5mm', 'left' => '188mm', 'width' => '20mm'],
            'lengua' => ['top' => '156mm', 'left' => '137mm', 'width' => '52mm'],
            'lengua_recuadro' => ['top' => '153.9mm', 'left' => '134.8mm', 'width' => '67mm', 'height' => '8mm', 'diagonal_stroke' => '0.2mm'],
            'artes' => ['top' => '156mm', 'left' => '35.5mm', 'width' => '52mm'],
            'artes_recuadro' => ['top' => '153.9mm', 'left' => '33.2mm', 'width' => '67mm', 'height' => '8mm', 'diagonal_stroke' => '0.2mm'],
            'descripcion' => ['top' => '173.6mm', 'left' => '35.5mm', 'width' => '108mm'],
            'descripcion_recuadro' => ['top' => '171.1mm', 'left' => '33.2mm', 'width' => '111mm', 'height' => '9mm', 'diagonal_stroke' => '0.2mm'],
            'asistencias_grado' => ['top' => '192mm', 'left' => '35.5mm', 'width' => '28mm'],
            'folio' => ['top' => '209.5mm', 'left' => '35.5mm', 'width' => '58mm'],
            'expedicion' => ['top' => '69.2mm', 'left' => '91mm', 'width' => '76mm'],
            'qr' => ['top' => '233mm', 'left' => '6mm', 'size' => '23mm'],
        ],
        'pdf' => [
            'mostrar_promovido' => false,
            'linea_curp' => ['top' => '34.8mm', 'left' => '2mm', 'width' => '72mm', 'font' => '10px'],
            'linea_nombre' => ['top' => '38mm', 'left' => '30mm', 'width' => '165mm', 'font' => '10px'],
            'linea_escuela' => ['top' => '44.5mm', 'left' => '31.8mm', 'width' => '82mm', 'font' => '9px'],
            'linea_cct_escuela' => ['left' => '118mm', 'width' => '32mm', 'font' => '9px'],
            'linea_turno_escuela' => ['left' => '152mm', 'width' => '24mm', 'font' => '9px'],
            'linea_grupo_escuela' => ['left' => '178mm', 'width' => '20mm', 'font' => '9px'],
            'linea_prom_asist' => ['top' => '81.8mm', 'font' => '9px'],
            'linea_promedio_general' => ['left' => '128mm', 'width' => '36mm', 'font' => '12px'],
            'linea_lengua' => ['font' => '12px'],
            'linea_artes' => ['font' => '12px'],
            'linea_descripcion' => ['font' => '12px'],
            'linea_asistencias' => ['left' => '168mm', 'width' => '36mm', 'font' => '12px'],
            'linea_folio' => ['top' => '60mm', 'left' => '24mm', 'width' => '95mm', 'font' => '12px'],
            'calificaciones' => [
                'top' => '79mm',
                'row_h' => '7.5mm',
                'font' => '10px',
                'cell_width' => '8.2mm',
                'cols' => [
                    '28mm', '36mm', '45mm', '56mm', '60mm',
                    '52.2mm', '60.4mm', '68.6mm',
                ],
            ],
            'promedios_fila' => [
                'gap_after_cal' => '0.5mm',
                'font' => '10px',
                'cols' => [
                    '11.2mm', '19.4mm', '27.6mm', '35.8mm', '44.0mm',
                    '52.2mm', '60.4mm', '68.6mm',
                ],
            ],
            'observaciones' => [
                'top' => '108mm',
                'row_h' => '7.8mm',
                'left' => '39mm',
                'width' => '154mm',
                'font' => '8px',
                'cell_h' => '7.8mm',
            ],
            'pie' => [
                'top' => '233mm',
            ],
        ],
    ],
    'secundaria_1' => [
        'inherit_from' => 'secundaria_pdf',
        'pdf' => [
            'calificaciones' => [
                'top' => '89mm',
                'cell_width' => '0mm',
                'row_h' => '15mm',
                'cols' => [
                    '37mm', '54mm', '73mm', '89mm', '106mm',
                    '123mm', '142mm', '159mm', '176.0mm', '193mm',
                ],
            ],
            'promedios_fila' => [
                'cols' => [
                    '37mm', '54mm', '73mm', '89mm', '106mm',
                    '123mm', '142mm', '159mm', '176.0mm', '193mm',
                ],
            ],
        ],
    ],
    'secundaria_2' => [
        'inherit_from' => 'secundaria_pdf',
        'pdf' => [
            'calificaciones' => [
                'top' => '89mm',
                'cell_width' => '0mm',
                'row_h' => '15mm',
                'cols' => [
                    '35mm', '54mm', '73mm', '93mm', '113mm',
                    '133mm', '153mm', '173mm', '193mm', '209mm',
                ],
            ],
            'promedios_fila' => [
                'cols' => [
                    '35mm', '54mm', '73mm', '93mm', '113mm',
                    '133mm', '153mm', '173mm', '193mm', '209mm',
                ],
            ],
        ],
    ],
    'secundaria_3' => [
        'inherit_from' => 'secundaria_pdf',
        'pdf' => [
            'calificaciones' => [
                'top' => '89mm',
                'cell_width' => '0mm',
                'row_h' => '15mm',
                'cols' => [
                    '35mm', '54mm', '73mm', '93mm', '113mm',
                    '133mm', '153mm', '173mm', '193mm', '209mm',
                ],
            ],
            'promedios_fila' => [
                'cols' => [
                    '35mm', '54mm', '73mm', '93mm', '113mm',
                    '133mm', '153mm', '173mm', '193mm', '209mm',
                ],
            ],
        ],
    ],
];
