<?php

namespace App\Services\Normalizers;

use App\Support\BoletaCalificacionFormat;
use App\Support\SelloFromBoletaRow;

class PrimariaBoletaNormalizer
{
    public function normalize(array $raw, array $context): array
    {
        $base = $this->base($raw, $context);
        $base['materias'] = ['Campo formativo 1', 'Campo formativo 2', 'Campo formativo 3', 'Campo formativo 4'];
        if ($this->usesCalmatPeriodoFormat($raw)) {
            $base['calificaciones'] = $this->collectCalmatByPeriodo($raw, 4);
        } else {
            $base['calificaciones'] = $this->collectPrefixByTrimester($raw, 'ocalmat', 4);
        }
        $base['promedios'] = $this->formatPromediosFila($this->collectSimplePrefix($raw, 'oprommat', 4));
        $base['observaciones'] = $this->collectObservaciones($raw, 4);
        if (trim((string) ($base['promedio_grado'] ?? '')) === '') {
            $base['promedio_grado'] = $this->promedioGradoFallback($raw, $base['promedios'] ?? []);
        }

        return $base;
    }

    private function base(array $raw, array $context): array
    {
        $paterno = trim((string) ($this->value($raw, 'PATERNO', 'opaterno') ?? ''));
        $materno = trim((string) ($this->value($raw, 'MATERNO', 'omaterno') ?? ''));
        $nombreAlumno = trim((string) ($this->value($raw, 'NOMBRE', 'onombre') ?? ''));

        // En el formato impreso SEP suele mostrarse: Nombre(s) Apellido1 Apellido2
        $nombre = trim(implode(' ', array_filter([$nombreAlumno, $paterno, $materno], static fn (string $p): bool => $p !== '')));

        $olengua = $this->value($raw, 'olengua');
        $mostrarLengua = $olengua !== null && trim((string) $olengua) !== '';

        return [
            'nivel' => $context['nivel'],
            'grado' => (string) $context['grado'],
            'source_key' => (string) ($context['key'] ?? ''),
            'nombre' => $nombre,
            'curp' => (string) ($this->value($raw, 'CURP', 'ocurp', 'curp') ?? ''),
            'clave_ct' => (string) ($this->value($raw, 'oclave', 'oclavect') ?? ''),
            'grupo' => (string) ($this->value($raw, 'ogrupo', 'grupo') ?? ''),
            'turno' => (string) ($this->value($raw, 'oturno', 'rcveturno', 'turno') ?? ''),
            'materias' => [],
            'calificaciones' => [],
            'promedios' => [],
            'asistencias' => (string) ($this->value($raw, 'oasistencias') ?? ''),
            'escuela' => (string) ($this->value($raw, 'onombre_ct', 'onombrect') ?? ''),
            // En primaria_6 no se imprime docente en el formato oficial.
            'docente' => '',
            'director' => (string) ($this->value($raw, 'onomdir') ?? ''),
            'folio' => (string) ($this->value($raw, 'ofolioboleta') ?? ''),
            'promedio_grado' => BoletaCalificacionFormat::formatPromedio(
                $this->value($raw, 'opromediogrado', 'opromedio_grado', 'promediogrado', 'promedio_grado')
            ),
            'expedicion' => $this->buildExpedicion($raw),
            'lengua' => (string) ($olengua ?? ''),
            'lengua_descripcion' => (string) ($this->value($raw, 'odescripcion') ?? ''),
            'mostrar_lengua' => $mostrarLengua,
            'autoridad_educativa' => (string) ($this->value($raw, 'oautoridadedu') ?? ''),
            'certificado_autoridad' => (string) ($this->value($raw, 'ocertautoedu') ?? ''),
            'sello_digital' => $this->extractSelloDigital($raw),
            'promovido_si' => (string) ($this->value($raw, 'promovido1') ?? ''),
            'promovido_no' => (string) ($this->value($raw, 'promovido2') ?? ''),
            'modalidad' => (string) ($this->value($raw, 'omodalidad') ?? ''),
            'etiqueta_autoridad_educativa' => (string) ($this->value($raw, 'etiqueta_autoridad_educativa') ?? ''),
            'etiqueta_certificado' => (string) ($this->value($raw, 'etiqueta_certificado') ?? ''),
            'etiqueta_sello' => (string) ($this->value($raw, 'etiqueta_sello') ?? ''),
            'etiqueta_lugar_fecha' => (string) ($this->value($raw, 'etiqueta_lugar_fecha') ?? ''),
            'autoeduca' => (string) ($this->value($raw, 'autoeduca', 'AutoEduca') ?? ''),
            'no_cert_autor_edu' => (string) ($this->value($raw, 'nocertautoredu', 'NoCertAutorEdu') ?? ''),
            'sello_dig' => (string) ($this->value($raw, 'sellodig', 'SelloDig') ?? ''),
            'lug_y_fech_exp' => (string) ($this->value($raw, 'lugyfechexp', 'LugyFechExp') ?? ''),
            'template' => $context['template'],
            'nombrearchivo' => (string) ($this->value($raw, 'nombrearchivo') ?? ''),
            'raw' => $raw,
        ];
    }

    private function usesCalmatPeriodoFormat(array $raw): bool
    {
        return $this->value($raw, 'calmat1per1') !== null
            || $this->value($raw, 'calmat1per2') !== null
            || $this->value($raw, 'calmat1per3') !== null;
    }

    private function collectCalmatByPeriodo(array $raw, int $subjects): array
    {
        $result = [];
        for ($subject = 1; $subject <= $subjects; $subject++) {
            $result[] = [
                'b1' => BoletaCalificacionFormat::formatCalificacion($this->value($raw, "calmat{$subject}per1")),
                'b2' => BoletaCalificacionFormat::formatCalificacion($this->value($raw, "calmat{$subject}per2")),
                'b3' => BoletaCalificacionFormat::formatCalificacion($this->value($raw, "calmat{$subject}per3")),
            ];
        }

        return $result;
    }

    private function collectPrefixByTrimester(array $raw, string $prefix, int $subjects): array
    {
        $result = [];
        for ($subject = 1; $subject <= $subjects; $subject++) {
            $result[] = [
                'b1' => BoletaCalificacionFormat::formatCalificacion($this->value($raw, $prefix . $subject . 'b1')),
                'b2' => BoletaCalificacionFormat::formatCalificacion($this->value($raw, $prefix . $subject . 'b2')),
                'b3' => BoletaCalificacionFormat::formatCalificacion($this->value($raw, $prefix . $subject . 'b3')),
            ];
        }
        return $result;
    }

    private function collectSimplePrefix(array $raw, string $prefix, int $count): array
    {
        $result = [];
        for ($i = 1; $i <= $count; $i++) {
            $result[] = $this->value($raw, $prefix . $i);
        }
        return $result;
    }

    private function collectObservaciones(array $raw, int $count): array
    {
        $result = [];
        for ($field = 1; $field <= $count; $field++) {
            $result[] = [
                'p1' => $this->value($raw, "oobservacioncf{$field}p1", "cal{$field}_obsp1"),
                'p2' => $this->value($raw, "oobservacioncf{$field}p2", "cal{$field}_obsp2"),
                'p3' => $this->value($raw, "oobservacioncf{$field}p3", "cal{$field}_obsp3"),
            ];
        }
        return $result;
    }

    /**
     * Promedios por campo formativo (fila bajo calificaciones): siempre un decimal (8 → 8.0).
     *
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    private function formatPromediosFila(array $values): array
    {
        $out = [];
        foreach ($values as $v) {
            $out[] = $this->formatPromedioFilaOne($v);
        }

        return $out;
    }

    private function formatPromedioFilaOne(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return '';
            }
        }

        if (!is_numeric($value)) {
            return (string) $value;
        }

        return BoletaCalificacionFormat::formatPromedio($value);
    }

    private function formatNumber(mixed $value): string
    {
        return BoletaCalificacionFormat::formatCalificacion($value);
    }

    /**
     * @param  array<int, string>  $promediosMaterias
     */
    private function promedioGradoFallback(array $raw, array $promediosMaterias): string
    {
        $nums = [];
        foreach ($promediosMaterias as $p) {
            $p = trim((string) $p);
            if ($p === '' || !is_numeric($p)) {
                continue;
            }
            $nums[] = (float) $p;
        }
        if ($nums === []) {
            for ($i = 1; $i <= 4; $i++) {
                $v = $this->value($raw, 'oprommat' . $i);
                if ($v === null) {
                    continue;
                }
                if (is_string($v)) {
                    $v = trim($v);
                }
                if ($v === '' || !is_numeric($v)) {
                    continue;
                }
                $nums[] = (float) $v;
            }
        }
        if ($nums === []) {
            return '';
        }

        return BoletaCalificacionFormat::formatPromedio(array_sum($nums) / count($nums));
    }

    private function value(array $row, string ...$keys): mixed
    {
        $index = [];
        foreach ($row as $k => $v) {
            $index[strtolower((string) $k)] = $v;
        }

        foreach ($keys as $key) {
            $k = strtolower($key);
            if (array_key_exists($k, $index)) {
                return $index[$k];
            }
        }

        return null;
    }

    private function extractSelloDigital(array $raw): string
    {
        $directRaw = $this->value($raw, 'osello');
        $direct = $this->normalizeSelloCandidate($directRaw);
        if ($direct !== '') {
            return $direct;
        }

        $fallback = $this->normalizeSelloCandidate(SelloFromBoletaRow::extract($raw));
        if ($fallback !== '') {
            return $fallback;
        }

        return '';
    }

    private function normalizeSelloCandidate(mixed $value): string
    {
        if (is_resource($value)) {
            $meta = @stream_get_meta_data($value);
            if (is_array($meta) && str_contains((string) ($meta['mode'] ?? ''), 'r')) {
                $contents = @stream_get_contents($value);
                $value = $contents !== false ? $contents : '';
            } else {
                $value = '';
            }
        }

        $s = trim((string) ($value ?? ''));
        if ($s === '') {
            return '';
        }

        // Placeholders/literales del SQL y conversiones inválidas del driver.
        if (strcasecmp($s, 'SelloDig') === 0 || preg_match('/^Resource id #\d+$/i', $s)) {
            return '';
        }

        // Sello típico largo (base64); no exigir 64+ para no descartar variantes válidas más cortas.
        if (strlen($s) < 24) {
            return '';
        }

        return $s;
    }

    private function buildExpedicion(array $raw): string
    {
        $full = trim((string) ($this->value($raw, 'lugyfechexp', 'LugyFechExp') ?? ''));
        if ($full !== '' && strcasecmp($full, 'LugyFechExp') !== 0) {
            return $full;
        }

        $lugar = trim((string) ($this->value($raw, 'oexpedicion') ?? ''));
        $fecha = trim((string) ($this->value($raw, 'etiquetafecha', 'ofechaexpedicion', 'fecha_expedicion') ?? ''));

        if ($lugar !== '' && $fecha !== '') {
            return rtrim($lugar, " ,.") . ', ' . ltrim($fecha);
        }

        return $lugar;
    }
}
