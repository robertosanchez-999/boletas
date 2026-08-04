<?php

namespace App\Support;

final class BoletaCurpCctMap
{
    /**
     * Consultas ligeras (SELECT FIRST 1) para ubicar nivel/grado con CURP + CCT.
     *
     * @return array<string, string> nivel => ruta relativa al .sql
     */
    public static function detectQueries(): array
    {
        return [
            'preescolar' => 'queries/curp_cct/detect_preescolar.sql',
            'primaria' => 'queries/curp_cct/detect_primaria.sql',
            'secundaria' => 'queries/curp_cct/detect_secundaria.sql',
        ];
    }
}
