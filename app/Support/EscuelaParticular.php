<?php

declare(strict_types=1);

namespace App\Support;

final class EscuelaParticular
{
    /** Prefijos de CCT que identifican escuelas particulares. Solo estas nomenclaturas. */
    private const PREFIXES = [
        '15PBA',
        '15PDI',
        '15PES',
        '15PJN',
        '15PNE',
        '15PPR',
        '15PST',
    ];

    public static function esParticular(?string $oclave): bool
    {
        $clave = self::normalizeClave((string) $oclave);
        if ($clave === '') {
            return false;
        }

        foreach (self::PREFIXES as $prefix) {
            if (str_starts_with($clave, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function claveFromRow(array $row): string
    {
        $index = array_change_key_case($row, CASE_LOWER);
        foreach (['oclave', 'oclavect', 'cct'] as $key) {
            $value = trim((string) ($index[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * Folio tal como se imprime en el documento (valor ya formateado por el query).
     *
     * @param  array<string, mixed>  $row
     */
    public static function folioFromRow(array $row): string
    {
        $index = array_change_key_case($row, CASE_LOWER);

        return self::normalizeFolio((string) ($index['ofolioboleta'] ?? $index['folio'] ?? ''));
    }

    public static function folioCoincide(string $capturado, string $registrado): bool
    {
        $a = self::normalizeFolio($capturado);
        $b = self::normalizeFolio($registrado);
        if ($a === '' || $b === '') {
            return false;
        }

        return hash_equals($b, $a);
    }

    public static function normalizeFolio(string $folio): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($folio)) ?? '');
    }

    private static function normalizeClave(string $oclave): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($oclave)) ?? '';
    }
}
