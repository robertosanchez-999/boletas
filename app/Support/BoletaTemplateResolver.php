<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Resuelve la imagen JPG de fondo según nivel, grado y ciclo escolar.
 *
 * Convención de archivos en public/templates/:
 *   pre_125.jpg  → preescolar grado 1, ciclo 2024-2025 (25)
 *   pri_625.jpg  → primaria grado 6, ciclo 25
 *   sec_225.jpg  → secundaria grado 2, ciclo 25
 *
 * Si no existe la variante con ciclo, se usa {prefijo}_{grado}.jpg como respaldo.
 */
final class BoletaTemplateResolver
{
    /** @var array<string, string> */
    private const NIVEL_PREFIX = [
        'preescolar' => 'pre',
        'primaria' => 'pri',
        'secundaria' => 'sec',
    ];

    public static function resolve(
        string $nivel,
        int $grado,
        string $folio = '',
        string $nombrearchivo = '',
        string $fallbackTemplate = '',
        string $informixProfile = '',
    ): string {
        $nivel = strtolower(trim($nivel));
        $prefix = self::NIVEL_PREFIX[$nivel] ?? null;
        if ($prefix === null || $grado < 1) {
            return self::firstExisting([$fallbackTemplate]) ?? $fallbackTemplate;
        }

        $ciclo = self::extractCiclo($folio, $nombrearchivo, $grado);
        if ($ciclo === '' && $informixProfile !== '') {
            $ciclo = BoletaCicloMap::cicloForProfile($informixProfile);
        }
        $candidates = [];

        if ($ciclo !== '') {
            $candidates[] = "templates/{$prefix}_{$grado}{$ciclo}.jpg";
        }

        $candidates[] = "templates/{$prefix}_{$grado}.jpg";

        if ($fallbackTemplate !== '') {
            $candidates[] = ltrim(str_replace('\\', '/', $fallbackTemplate), '/');
        }

        return self::firstExisting($candidates) ?? "templates/{$prefix}_{$grado}.jpg";
    }

    /**
     * Ciclo escolar de 2 dígitos (25, 26…) desde folio BF1525…/BF1526… o nombrearchivo CCT_grado_25….
     */
    public static function extractCiclo(string $folio, string $nombrearchivo = '', ?int $grado = null): string
    {
        $fromFolio = BoletaCicloMap::extractCicloFromFolio($folio);
        if ($fromFolio !== '') {
            return $fromFolio;
        }

        $nombrearchivo = trim($nombrearchivo);
        if ($nombrearchivo !== '' && $grado !== null && $grado > 0) {
            $pattern = '/_' . preg_quote((string) $grado, '/') . '_(\d{2})/';
            if (preg_match($pattern, $nombrearchivo, $m) === 1) {
                return $m[1];
            }
        }

        if ($nombrearchivo !== '' && preg_match('/_(\d{2})(?:[^_]|$)/', $nombrearchivo, $m) === 1) {
            return $m[1];
        }

        return '';
    }

    /**
     * @param  list<string>  $relativePaths
     */
    private static function firstExisting(array $relativePaths): ?string
    {
        foreach ($relativePaths as $relativePath) {
            $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
            if ($relativePath === '') {
                continue;
            }
            if (is_file(public_path($relativePath))) {
                return $relativePath;
            }
        }

        return null;
    }
}
