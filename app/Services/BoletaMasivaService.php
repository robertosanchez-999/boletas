<?php

namespace App\Services;

use App\Repositories\InformixBoletaRepository;
use App\Support\BoletaQueryMap;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use ZipArchive;

class BoletaMasivaService
{
    public function __construct(
        private readonly InformixBoletaRepository $repository,
        private readonly BoletaService $boletaService,
    ) {
    }

    public function listCcts(string $nivel, int $grado): array
    {
        return $this->repository->listCctsByNivelGrado($nivel, $grado);
    }

    /**
     * @return array{zip_path: string, total: int, ok: int, errors: int}
     */
    public function generateZip(string $nivel, int $grado, string $cct): array
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $key = "{$nivel}_{$grado}";
        $map = BoletaQueryMap::all();

        if (!isset($map[$key])) {
            throw new RuntimeException("No existe configuracion para {$key}");
        }

        $config = $map[$key];
        Log::info('masivo.inicio', ['cct' => $cct, 'key' => $key, 't' => microtime(true)]);
        $generator = $this->repository->fetchAllByCct($config['query'], $cct, $grado, $nivel);

        $tempDir = storage_path('app/temp/masivo_' . time() . '_' . uniqid());
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $total = 0;
        $ok = 0;
        $errors = [];

        foreach ($generator as $i => $row) {
            if ($total === 0) {
                Log::info('masivo.datos_listos', ['cct' => $cct, 'key' => $key, 't' => microtime(true)]);
            }
            $total++;
            @set_time_limit(0);

            $curp = strtoupper(trim((string) ($row['curp'] ?? $row['CURP'] ?? $row['ocurp'] ?? '')));
            $label = $curp ?: "fila_{$i}";

            try {
                $result = $this->boletaService->buildResult($curp, $key, $config, $row, [], true);
                $filename = ($result['normalized']['nombrearchivo'] ?? '') ?: ('boleta_' . $label);
                $filename = preg_replace('/[^A-Za-z0-9_\-]/', '_', $filename);
                file_put_contents("{$tempDir}/{$filename}.pdf", $result['pdf']);
                unset($result);
                $ok++;
            } catch (Throwable $e) {
                $errors[] = "{$label}: {$e->getMessage()}";
                Log::warning('masivo.error_fila', [
                    'cct' => $cct,
                    'key' => $key,
                    'curp' => $label,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($total === 0) {
            $this->cleanDir($tempDir);
            throw new RuntimeException("No se encontraron alumnos para CCT {$cct} en {$key}");
        }

        if ($ok === 0) {
            $this->cleanDir($tempDir);
            throw new RuntimeException("No se pudo generar ninguna boleta. Errores: " . implode('; ', array_slice($errors, 0, 5)));
        }

        if ($errors !== []) {
            file_put_contents("{$tempDir}/errores.txt", implode("\n", $errors));
        }

        $zipPath = storage_path("app/temp/boletas_{$cct}_{$key}_" . date('Y-m-d_His') . '.zip');
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->cleanDir($tempDir);
            throw new RuntimeException("No se pudo crear el archivo ZIP");
        }

        $files = glob("{$tempDir}/*");
        foreach ($files as $file) {
            $zip->addFile($file, basename($file));
        }
        $zip->close();

        $this->cleanDir($tempDir);

        Log::info('masivo.completado', [
            'cct' => $cct,
            'key' => $key,
            'total' => $total,
            'ok' => $ok,
            'errors' => count($errors),
            't' => microtime(true),
        ]);

        return [
            'zip_path' => $zipPath,
            'total' => $total,
            'ok' => $ok,
            'errors' => count($errors),
        ];
    }

    private function cleanDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = glob("{$dir}/*");
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        @rmdir($dir);
    }
}
