<?php

namespace App\Services\Normalizers;

use App\Support\SelloFromBoletaRow;

class PreescolarBoletaNormalizer
{
    public function normalize(array $raw, array $context): array
    {
        $base = $this->base($raw, $context);

        if ($this->usesCalmatPeriodoFormat($raw)) {
            $base['materias'] = ['Campo 1', 'Campo 2', 'Campo 3', 'Campo 4'];
            $base['calificaciones'] = $this->collectCalmatByPeriodo($raw, 4);
        } else {
            $base['materias'] = ['Campo 1', 'Campo 2', 'Campo 3', 'Campo 4', 'Campo 5', 'Campo 6'];
            $base['calificaciones'] = $this->collectPrefixByTrimester($raw, 'ocalmat', 6);
        }

        $base['promedios'] = [];

        return $base;
    }

    private function base(array $raw, array $context): array
    {
        $nombre = trim((string) (($this->value($raw, 'nombrealumno') ?? '') ?: (($this->value($raw, 'opaterno') ?? '') . ' ' . ($this->value($raw, 'omaterno') ?? '') . ' ' . ($this->value($raw, 'onombre') ?? ''))));

        $olengua = $this->value($raw, 'olengua');
        $mostrarLengua = $olengua !== null && trim((string) $olengua) !== '';

        return [
            'nivel' => $context['nivel'],
            'grado' => (string) $context['grado'],
            'nombre' => $nombre,
            'curp' => (string) ($this->value($raw, 'CURP', 'ocurp', 'curp') ?? ''),
            'grupo' => (string) ($this->value($raw, 'ogrupo', 'grupo') ?? ''),
            'turno' => (string) ($this->value($raw, 'oturno', 'turno') ?? ''),
            'materias' => [],
            'calificaciones' => [],
            'promedios' => [],
            'asistencias' => (string) ($this->value($raw, 'oasistencias') ?? ''),
            'clave_ct' => (string) ($this->value($raw, 'oclavect', 'oclave') ?? ''),
            'escuela' => (string) ($this->value($raw, 'onombrect', 'onombre_ct') ?? ''),
            'docente' => (string) ($this->value($raw, 'onomdocente') ?? ''),
            'director' => (string) ($this->value($raw, 'onomdir') ?? ''),
            'folio' => (string) ($this->value($raw, 'ofolioboleta') ?? ''),
            'expedicion' => $this->buildExpedicion($raw),
            'lengua' => (string) ($olengua ?? ''),
            'lengua_descripcion' => (string) ($this->value($raw, 'odescripcion') ?? ''),
            'mostrar_lengua' => $mostrarLengua,
            'autoridad_educativa' => (string) ($this->value($raw, 'oautoridadedu') ?? ''),
            'certificado_autoridad' => (string) ($this->value($raw, 'ocertautoedu') ?? ''),
            'sello_digital' => SelloFromBoletaRow::extract($raw),
            'template' => $context['template'],
            'nombrearchivo' => (string) ($this->value($raw, 'nombrearchivo') ?? ''),
            'raw' => $raw,
        ];
    }

    private function collectPrefixByTrimester(array $raw, string $prefix, int $subjects): array
    {
        $result = [];
        for ($subject = 1; $subject <= $subjects; $subject++) {
            $result[] = [
                'b1' => $this->value($raw, $prefix . $subject . 'b1'),
                'b2' => $this->value($raw, $prefix . $subject . 'b2'),
                'b3' => $this->value($raw, $prefix . $subject . 'b3'),
            ];
        }
        return $result;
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
                'b1' => $this->value($raw, "calmat{$subject}per1"),
                'b2' => $this->value($raw, "calmat{$subject}per2"),
                'b3' => $this->value($raw, "calmat{$subject}per3"),
            ];
        }

        return $result;
    }

    private function buildExpedicion(array $raw): string
    {
        $full = trim((string) ($this->value($raw, 'lugyfechexp', 'LugyFechExp') ?? ''));
        if ($full !== '' && strcasecmp($full, 'LugyFechExp') !== 0) {
            return $full;
        }

        $lugar = trim((string) ($this->value($raw, 'oexpedicion') ?? ''));
        $fecha = trim((string) ($this->value($raw, 'etiquetafecha', 'etiqueta_fecha', 'ofechaexpedicion', 'fecha_expedicion') ?? ''));

        if ($lugar !== '' && $fecha !== '') {
            return rtrim($lugar, " ,.") . ', ' . ltrim($fecha);
        }

        return $lugar;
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
}
