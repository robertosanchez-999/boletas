<?php

namespace App\Services;

use App\Services\Normalizers\PreescolarBoletaNormalizer;
use App\Services\Normalizers\PrimariaBoletaNormalizer;
use App\Services\Normalizers\SecundariaBoletaNormalizer;
use RuntimeException;

class BoletaNormalizer
{
    public function __construct(
        private readonly PreescolarBoletaNormalizer $preescolarNormalizer,
        private readonly PrimariaBoletaNormalizer $primariaNormalizer,
        private readonly SecundariaBoletaNormalizer $secundariaNormalizer,
    ) {
    }

    public function normalize(array $raw, array $context): array
    {
        return match ($context['nivel']) {
            'preescolar' => $this->preescolarNormalizer->normalize($raw, $context),
            'primaria' => $this->primariaNormalizer->normalize($raw, $context),
            'secundaria' => $this->secundariaNormalizer->normalize($raw, $context),
            default => throw new RuntimeException('Nivel no soportado para normalizacion: ' . ($context['nivel'] ?? '')),
        };
    }
}
