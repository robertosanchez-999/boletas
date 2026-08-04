<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Formato de calificaciones SEP: truncar a un decimal, sin redondear hacia arriba.
 * Ej.: 9.999 → 9.9, 9.6666 → 9.6, 9.4566 → 9.4
 */
final class BoletaCalificacionFormat
{
    /**
     * Trunca a un decimal hacia abajo (calificaciones 0–10).
     */
    public static function truncateOneDecimal(float $value): float
    {
        if ($value >= 0.0) {
            return floor(($value * 10.0) + 1e-9) / 10.0;
        }

        return ceil(($value * 10.0) - 1e-9) / 10.0;
    }

    /**
     * Promedio final por materia o promedio final de grado: siempre un decimal (9.6, 10.0).
     */
    public static function formatPromedio(mixed $value): string
    {
        $f = self::toFiniteFloat($value);
        if ($f === null) {
            return is_string($value) ? trim($value) : '';
        }

        return number_format(self::truncateOneDecimal($f), 1, '.', '');
    }

    /**
     * Calificación de periodo: entero si aplica (8), si no un decimal truncado (7.3).
     */
    public static function formatCalificacion(mixed $value): string
    {
        $f = self::toFiniteFloat($value);
        if ($f === null) {
            return is_string($value) ? trim($value) : '';
        }

        $truncated = self::truncateOneDecimal($f);
        if (abs($truncated - round($truncated)) < 1e-9) {
            return (string) (int) round($truncated);
        }

        return number_format($truncated, 1, '.', '');
    }

    private static function toFiniteFloat(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return null;
            }
        }

        if (!is_numeric($value)) {
            return null;
        }

        $f = (float) $value;

        return is_finite($f) ? $f : null;
    }
}
