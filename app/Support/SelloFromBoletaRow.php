<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Obtiene el sello digital (osello) aunque el driver ODBC use otro nombre de columna
 * o venga mezclado con el placeholder literal "SelloDig" del SQL.
 */
final class SelloFromBoletaRow
{
    public static function extract(array $raw): string
    {
        $indexed = [];
        foreach ($raw as $k => $v) {
            $indexed[strtolower(trim((string) $k))] = $v;
        }

        foreach (['osello', 'sello_digital', 'sello'] as $key) {
            if (!array_key_exists($key, $indexed)) {
                continue;
            }
            $s = self::toString($indexed[$key]);
            if ($s === '' || $s === 'SelloDig') {
                continue;
            }

            return $s;
        }

        foreach ($indexed as $k => $v) {
            if (!str_contains($k, 'sello')) {
                continue;
            }
            if (str_contains($k, 'etiqueta')) {
                continue;
            }
            if ($k === 'sellodig') {
                continue;
            }

            $s = self::toString($v);
            if ($s === '' || $s === 'SelloDig') {
                continue;
            }
            if (strlen($s) < 12) {
                continue;
            }

            return $s;
        }

        return '';
    }

    private static function toString(mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if (is_string($v)) {
            return trim($v);
        }
        if (is_int($v) || is_float($v)) {
            return trim((string) $v);
        }
        if (is_resource($v)) {
            @rewind($v);
            $meta = @stream_get_meta_data($v);
            if (is_array($meta) && str_contains((string) ($meta['mode'] ?? ''), 'r')) {
                $contents = @stream_get_contents($v);
                if ($contents === false) {
                    return '';
                }

                return trim((string) $contents);
            }
        }

        return '';
    }
}
