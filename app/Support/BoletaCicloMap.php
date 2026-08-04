<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\InformixBoletaRepository;

/**
 * Ciclo escolar, prefijo de folio y fecha de expedición por base Informix.
 *
 * SINCE  (2425): folio BF1525…, fecha 16/07/2025
 * SINCE2 (2526): folio BF1526…, fecha 15/07/2026
 */
final class BoletaCicloMap
{
    /** @var array<string, string> */
    private const FECHA_POR_CICLO = [
        '25' => '16/07/2025',
        '26' => '15/07/2026',
    ];

    public static function cicloForProfile(string $profile): string
    {
        return match ($profile) {
            InformixBoletaRepository::PROFILE_CURRENT => trim((string) env('BOLETA_CICLO_CURRENT', '26')),
            InformixBoletaRepository::PROFILE_PREVIOUS => trim((string) env('BOLETA_CICLO_PREVIOUS', '25')),
            default => trim((string) env('BOLETA_CICLO_PREVIOUS', '25')),
        };
    }

    public static function folioPrefixForProfile(string $profile): string
    {
        return 'BF15' . self::cicloForProfile($profile);
    }

    public static function etiquetaFechaForProfile(string $profile): string
    {
        $fecha = self::fechaForCiclo(self::cicloForProfile($profile));

        return $fecha !== '' ? $fecha . '.' : '';
    }

    public static function fechaForCiclo(string $ciclo): string
    {
        $ciclo = trim($ciclo);

        return trim((string) (self::FECHA_POR_CICLO[$ciclo] ?? ''));
    }

    /**
     * Extrae ciclo (25, 26…) desde folio BF1525… o BF1526….
     */
    public static function extractCicloFromFolio(string $folio): string
    {
        $folio = strtoupper(trim($folio));
        if ($folio !== '' && preg_match('/BF15(\d{2})/', $folio, $m) === 1) {
            return $m[1];
        }

        return '';
    }

    /** @return array<string, string> */
    public static function fechaPorCicloMap(): array
    {
        return self::FECHA_POR_CICLO;
    }

    /**
     * Ajusta SQL estático (BF1525, ciclo '25', fecha) al perfil ODBC consultado.
     */
    public static function adaptSqlForProfile(string $sql, string $profile): string
    {
        if (str_contains($sql, '__CICLO__')) {
            return str_replace(
                ['__CICLO__', '__FOLIO_PREFIX__', '__ETIQUETA_FECHA__'],
                [
                    self::cicloForProfile($profile),
                    self::folioPrefixForProfile($profile),
                    self::etiquetaFechaForProfile($profile),
                ],
                $sql,
            );
        }

        $ciclo = self::cicloForProfile($profile);
        $folioPrefix = self::folioPrefixForProfile($profile);
        $etiquetaFecha = self::etiquetaFechaForProfile($profile);

        $sql = preg_replace("/'BF15\d{2}'/i", "'{$folioPrefix}'", $sql) ?? $sql;
        $sql = preg_replace(
            "/(\|\|(?:\s*'_'\s*\|\|)+)'\d{2}'(\s*\|\|\s*url\.ocode)/i",
            "$1'{$ciclo}'$2",
            $sql,
        ) ?? $sql;
        $sql = preg_replace(
            "/'(\d{2}\/\d{2}\/\d{4})\.'/",
            "'{$etiquetaFecha}'",
            $sql,
        ) ?? $sql;

        return $sql;
    }
}
