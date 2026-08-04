<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Cache en memoria del JPG de plantilla (base64) para no releer disco en cada PDF.
 */
final class BoletaTemplateImage
{
    /** @var array<string, string|null> */
    private static array $cache = [];

    public static function base64DataUri(string $relativePath): ?string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        $path = public_path($relativePath);
        if (!is_file($path)) {
            return null;
        }

        if (!array_key_exists($path, self::$cache)) {
            self::$cache[$path] = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($path));
        }

        return self::$cache[$path];
    }
}
