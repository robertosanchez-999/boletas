<?php

namespace App\Services;

use App\Exceptions\BoletaFolioInvalidoException;
use App\Exceptions\BoletaFolioRequeridoException;
use App\Repositories\InformixBoletaRepository;
use App\Support\BoletaQueryMap;
use App\Support\BoletaTemplateResolver;
use App\Support\EscuelaParticular;
use App\Support\SelloFromBoletaRow;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class BoletaService
{
    public function __construct(
        private readonly InformixBoletaRepository $repository,
        private readonly BoletaNormalizer $normalizer,
        private readonly BoletaPdfGenerator $pdfGenerator,
    ) {
    }

    public function generatePdfByCurp(
        string $curp,
        ?int $grado = null,
        ?string $nivel = null,
        bool $skipDbExtras = false,
        ?string $cct = null,
        ?string $folioBoleta = null,
    ): array {
        $profile = $this->profileEnabled();
        $t0 = microtime(true);
        $curp = strtoupper(trim($curp));
        $nivel = $nivel !== null ? strtolower(trim($nivel)) : null;
        $cct = $cct !== null ? strtoupper(preg_replace('/[^A-Z0-9]/', '', trim(explode(' - ', $cct, 2)[0])) ?? '') : null;
        if ($cct === '') {
            $cct = null;
        }
        $map = BoletaQueryMap::all();
        $timings = ['detect_ms' => 0, 'informix_main_ms' => 0];
        $detected = null;

        if ($cct !== null && ($nivel === null || $grado === null)) {
            $tDetect = microtime(true);
            $detectedCct = $this->repository->detectNivelGradoByCurpAndCct($curp, $cct);
            $timings['detect_ms'] = (int) round((microtime(true) - $tDetect) * 1000);

            if ($detectedCct === null) {
                throw new RuntimeException($this->notFoundMessage($curp, $cct));
            }

            $nivel = $detectedCct['nivel'];
            $grado = $detectedCct['grado'];
        } elseif ($nivel === null || $grado === null) {
            $tDetect = microtime(true);
            $detected = $this->repository->detectNivelGradoByCurp($curp, $grado, $nivel);
            $timings['detect_ms'] = (int) round((microtime(true) - $tDetect) * 1000);
        }

        if ($nivel !== null && $grado !== null) {
            $key = "{$nivel}_{$grado}";
            if (!isset($map[$key])) {
                throw new RuntimeException("No existe query configurado para {$nivel} grado {$grado}");
            }
            $config = $map[$key];
            $tQuery = microtime(true);
            $match = $this->safeFindByCurpFromConfig($config, $curp, $grado, $nivel, $cct);
            $timings['informix_main_ms'] = (int) round((microtime(true) - $tQuery) * 1000);
            if ($match !== null) {
                return $this->deliverPdf(
                    $curp,
                    $key,
                    $config,
                    $match,
                    $skipDbExtras,
                    $timings,
                    $t0,
                    $profile,
                    $folioBoleta
                );
            }

            if ($cct !== null) {
                foreach ($map as $tryKey => $tryConfig) {
                    if (strtolower((string) $tryConfig['nivel']) !== $nivel) {
                        continue;
                    }
                    if ((int) $tryConfig['grado'] === $grado) {
                        continue;
                    }

                    $tQuery = microtime(true);
                    $tryMatch = $this->safeFindByCurpFromConfig(
                        $tryConfig,
                        $curp,
                        (int) $tryConfig['grado'],
                        $nivel,
                        $cct,
                    );
                    $timings['informix_main_ms'] += (int) round((microtime(true) - $tQuery) * 1000);
                    if ($tryMatch !== null) {
                        return $this->deliverPdf(
                            $curp,
                            $tryKey,
                            $tryConfig,
                            $tryMatch,
                            $skipDbExtras,
                            $timings,
                            $t0,
                            $profile,
                            $folioBoleta
                        );
                    }
                }
            }

            throw new RuntimeException($this->notFoundMessage($curp, $cct));
        }

        if ($detected !== null) {
            $key = $detected['nivel'] . '_' . $detected['grado'];
            if (isset($map[$key])) {
                $config = $map[$key];
                $tQuery = microtime(true);
                $match = $this->safeFindByCurpFromConfig($config, $curp, $grado, $detected['nivel'], null);
                $timings['informix_main_ms'] += (int) round((microtime(true) - $tQuery) * 1000);
                if ($match !== null) {
                    return $this->deliverPdf(
                        $curp,
                        $key,
                        $config,
                        $match,
                        $skipDbExtras,
                        $timings,
                        $t0,
                        $profile,
                        $folioBoleta
                    );
                }
            }
        }

        $candidateMap = array_filter($map, static function (array $cfg) use ($grado, $nivel): bool {
            $byGrado = $grado === null || (int) $cfg['grado'] === $grado;
            $byNivel = $nivel === null || strtolower((string) $cfg['nivel']) === $nivel;
            return $byGrado && $byNivel;
        });

        foreach ($candidateMap as $key => $config) {
            $tQuery = microtime(true);
            $match = $this->safeFindByCurpFromConfig($config, $curp, $grado, $config['nivel'] ?? $nivel, null);
            $timings['informix_main_ms'] += (int) round((microtime(true) - $tQuery) * 1000);
            if ($match !== null) {
                return $this->deliverPdf(
                    $curp,
                    $key,
                    $config,
                    $match,
                    $skipDbExtras,
                    $timings,
                    $t0,
                    $profile,
                    $folioBoleta
                );
            }
        }

        throw new RuntimeException($this->notFoundMessage($curp, $cct));
    }

    private function notFoundMessage(string $curp, ?string $cct): string
    {
        if ($cct !== null && $cct !== '') {
            return "No se encontró información para CURP {$curp} en la escuela (CCT) {$cct}";
        }

        return "No se encontró información para CURP {$curp}";
    }

    /**
     * @param  array<string, mixed>  $match
     * @param  array<string, mixed>  $config
     * @param  array<string, int>  $timings
     * @return array<string, mixed>
     */
    private function deliverPdf(
        string $curp,
        string $key,
        array $config,
        array $match,
        bool $skipDbExtras,
        array $timings,
        float $t0,
        bool $profile,
        ?string $folioBoleta,
    ): array {
        $this->assertFolioIfParticular($match, $folioBoleta);

        return $this->finalizeResult(
            $this->buildResult($curp, $key, $config, $match, [], $skipDbExtras, $timings),
            $t0,
            $profile,
            $skipDbExtras
        );
    }

    /**
     * @param  array<string, mixed>  $match
     */
    private function assertFolioIfParticular(array $match, ?string $folioBoleta): void
    {
        if (!EscuelaParticular::esParticular(EscuelaParticular::claveFromRow($match))) {
            return;
        }

        $capturado = EscuelaParticular::normalizeFolio((string) $folioBoleta);
        if ($capturado === '') {
            throw new BoletaFolioRequeridoException();
        }

        $registrado = EscuelaParticular::folioFromRow($match);
        if (!EscuelaParticular::folioCoincide($capturado, $registrado)) {
            throw new BoletaFolioInvalidoException();
        }
    }

    /**
     * @param  array{osello?: string, min_ifecins?: string, oexpedicion?: string}  $prefetched
     */
    /**
     * @param  array{detect_ms?: int, informix_main_ms?: int, informix_extra_ms?: int, normalize_ms?: int, pdf_ms?: int, total_ms?: int}  $timings
     * @return array{pdf: string, filename: string, normalized: array, source_key: string, profile?: array<string, int|bool>}
     */
    public function buildResult(string $curp, string $key, array $config, array $match, array $prefetched = [], bool $skipDbExtras = false, array $timings = []): array
    {
        $tExtras = microtime(true);
        $informixProfile = (string) ($match['_informix_profile'] ?? InformixBoletaRepository::PROFILE_CURRENT);
        unset($match['_informix_profile']);
        $forcedOsello = trim(SelloFromBoletaRow::extract($match));
        $forcedExpedicion = trim((string) ($match['oexpedicion'] ?? ''));
        $minIfechains = '';
        $pdfConfig = $this->resolvePdfConfig($key, $config);
        $manualFechaGeneracion = trim((string) ($pdfConfig['fecha_generacion_manual'] ?? ''));
        $fechaPorCiclo = is_array($pdfConfig['fecha_generacion_por_ciclo'] ?? null)
            ? $pdfConfig['fecha_generacion_por_ciclo']
            : [];

        $folioEarly = trim((string) ($match['ofolioboleta'] ?? $match['folio'] ?? ''));
        $fechaCicloEarly = $this->resolveFechaGeneracionPorCiclo($folioEarly, $fechaPorCiclo);

        if ($forcedOsello === '') {
            $forcedOsello = trim((string) ($prefetched['osello'] ?? ''));
        }

        if ($forcedOsello === '') {
            if (str_starts_with($key, 'primaria_')) {
                $forcedOsello = $this->repository->findPrimariaOselloByCurp($curp, (int) $config['grado'], $informixProfile);
            } elseif (str_starts_with($key, 'secundaria_')) {
                $secData = $this->repository->findSecundariaOselloExpedicionByCurp($curp, (int) $config['grado'], $informixProfile);
                $forcedOsello = trim((string) ($secData['osello'] ?? ''));
                if ($forcedExpedicion === '') {
                    $forcedExpedicion = trim((string) ($secData['oexpedicion'] ?? ''));
                }
            } elseif (str_starts_with($key, 'preescolar_')) {
                $forcedOsello = $this->repository->findPreescolarOselloByCurp($curp, (int) $config['grado'], $informixProfile);
            }
        }

        if (str_starts_with($key, 'primaria_')) {
            if ($manualFechaGeneracion === '' && $fechaCicloEarly === '' && !$skipDbExtras) {
                $minIfechains = trim((string) ($prefetched['min_ifecins'] ?? ''));
                if ($minIfechains === '') {
                    $minIfechains = $this->repository->findPrimariaMinIfechainsByCurp($curp, (int) $config['grado'], $informixProfile);
                }
            }
            if ($forcedOsello !== '') {
                $match['osello'] = $forcedOsello;
            }
        } elseif (str_starts_with($key, 'secundaria_')) {
            if ($forcedOsello !== '') {
                $match['osello'] = $forcedOsello;
            }
            if ($forcedExpedicion !== '') {
                $currentExp = trim((string) ($match['oexpedicion'] ?? ''));
                if ($currentExp === '') {
                    $match['oexpedicion'] = $forcedExpedicion;
                }
            }
        } elseif (str_starts_with($key, 'preescolar_') && $forcedOsello !== '') {
            $match['osello'] = $forcedOsello;
        }

        $timings['informix_extra_ms'] = (int) round((microtime(true) - $tExtras) * 1000);

        $tNorm = microtime(true);
        $normalized = $this->normalizer->normalize($match, [
            'key' => $key,
            'nivel' => $config['nivel'],
            'grado' => $config['grado'],
            'template' => $config['template'],
        ]);
        $timings['normalize_ms'] = (int) round((microtime(true) - $tNorm) * 1000);

        if ($forcedOsello !== '') {
            $normalized['sello_digital'] = $forcedOsello;
        }
        $fechaCicloDinamica = $this->resolveFechaExpedicionByCicloEscolar(
            $this->pickFechaReferenciaForCiclo($match, $minIfechains)
        );
        $fechaCiclo = $this->resolveFechaGeneracionPorCiclo((string) ($normalized['folio'] ?? ''), $fechaPorCiclo);
        if ($manualFechaGeneracion !== '') {
            $normalized['fecha_generacion'] = $manualFechaGeneracion;
            $normalized['expedicion'] = $this->applyFechaGeneracionToExpedicion(
                (string) ($normalized['expedicion'] ?? ''),
                $manualFechaGeneracion
            );
        } elseif ($fechaCicloDinamica !== '') {
            $normalized['fecha_generacion'] = $fechaCicloDinamica;
            $normalized['expedicion'] = $this->applyFechaGeneracionToExpedicion(
                (string) ($normalized['expedicion'] ?? ''),
                $fechaCicloDinamica
            );
        } elseif ($fechaCiclo !== '') {
            $normalized['fecha_generacion'] = $fechaCiclo;
            $normalized['expedicion'] = $this->applyFechaGeneracionToExpedicion(
                (string) ($normalized['expedicion'] ?? ''),
                $fechaCiclo
            );
        } elseif ($minIfechains !== '') {
            $normalized['fecha_generacion'] = $minIfechains;
            $normalized['expedicion'] = $this->applyFechaGeneracionToExpedicion(
                (string) ($normalized['expedicion'] ?? ''),
                $minIfechains
            );
        }

        $normalized['template'] = BoletaTemplateResolver::resolve(
            (string) ($config['nivel'] ?? ''),
            (int) ($config['grado'] ?? 0),
            (string) ($normalized['folio'] ?? ''),
            (string) ($normalized['nombrearchivo'] ?? ''),
            (string) ($config['template'] ?? $normalized['template'] ?? ''),
            $informixProfile,
        );

        if ((bool) env('BOLETA_DEBUG_SELLO', false)) {
            $selloDebug = trim((string) ($normalized['sello_digital'] ?? ''));
            $matchOsello = trim((string) ($match['osello'] ?? ''));
            Log::info('boleta.sello_debug.service', [
                'curp' => $curp,
                'source_key' => $key,
                'forced_osello' => $forcedOsello !== '',
                'forced_len' => strlen(trim($forcedOsello)),
                'forced_head20' => substr(trim($forcedOsello), 0, 20),
                'min_ifechains' => $minIfechains,
                'fecha_ciclo_dinamica' => $fechaCicloDinamica,
                'match_osello_len' => strlen($matchOsello),
                'match_osello_head20' => substr($matchOsello, 0, 20),
                'sello_len' => strlen($selloDebug),
                'sello_head20' => substr($selloDebug, 0, 20),
            ]);
        }

        $tPdf = microtime(true);
        $pdf = $this->pdfGenerator->build($normalized);
        $timings['pdf_ms'] = (int) round((microtime(true) - $tPdf) * 1000);

        $out = [
            'pdf' => $pdf,
            'filename' => ($normalized['nombrearchivo'] ?: ('boleta_' . $curp)) . '.pdf',
            'normalized' => $normalized,
            'source_key' => $key,
        ];

        if ($this->profileEnabled()) {
            $out['profile'] = array_merge($timings, ['skip_db_extras' => $skipDbExtras]);
        }

        return $out;
    }

    private function profileEnabled(): bool
    {
        return (bool) env('BOLETA_PROFILE', false);
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function finalizeResult(array $result, float $startedAt, bool $profile, bool $skipDbExtras): array
    {
        if (!$profile) {
            return $result;
        }

        $totalMs = (int) round((microtime(true) - $startedAt) * 1000);
        $result['profile'] = array_merge(
            is_array($result['profile'] ?? null) ? $result['profile'] : [],
            ['total_ms' => $totalMs, 'skip_db_extras' => $skipDbExtras]
        );

        Log::info('boleta.profile', [
            'source_key' => $result['source_key'] ?? '',
            'profile' => $result['profile'],
        ]);

        return $result;
    }

    public function diagnoseCurp(string $curp): array
    {
        return $this->repository->diagnoseCurp($curp);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function safeFindByCurpFromConfig(
        array $config,
        string $curp,
        ?int $grado = null,
        ?string $nivel = null,
        ?string $cct = null,
    ): ?array {
        foreach (BoletaQueryMap::queryPaths($config) as $queryPath) {
            $match = $this->safeFindByCurp($queryPath, $curp, $grado, $nivel, $cct);
            if ($match !== null) {
                return $match;
            }
        }

        return null;
    }

    private function safeFindByCurp(
        string $queryPath,
        string $curp,
        ?int $grado = null,
        ?string $nivel = null,
        ?string $cct = null,
    ): ?array {
        try {
            if ($cct !== null && $cct !== '') {
                return $this->repository->findFirstByCurpAndCctFromFile($queryPath, $curp, $cct, $grado, $nivel);
            }

            return $this->repository->findFirstByCurpFromFile($queryPath, $curp, $grado, $nivel);
        } catch (Throwable $e) {
            Log::warning('boleta.find_by_curp_failed', [
                'query' => $queryPath,
                'curp' => $curp,
                'cct' => $cct,
                'grado' => $grado,
                'nivel' => $nivel,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePdfConfig(string $key, array $config): array
    {
        $all = config('boleta_layouts', []);
        if (!is_array($all)) {
            return [];
        }

        $nivel = strtolower((string) ($config['nivel'] ?? ''));
        $byNivel = is_array($all[$nivel]['pdf'] ?? null) ? $all[$nivel]['pdf'] : [];
        $byKey = $this->resolveLayoutPdfNode($all, $key);

        if ($byKey === [] && $byNivel === []) {
            return [];
        }

        return array_replace_recursive($byNivel, $byKey);
    }

    /**
     * @param  array<string, mixed>  $all
     * @return array<string, mixed>
     */
    private function resolveLayoutPdfNode(array $all, string $key): array
    {
        $key = trim($key);
        if ($key === '' || !isset($all[$key]) || !is_array($all[$key])) {
            return [];
        }

        $node = $all[$key];
        $parentKey = trim((string) ($node['inherit_from'] ?? ''));
        $parentPdf = ($parentKey !== '' && $parentKey !== $key)
            ? $this->resolveLayoutPdfNode($all, $parentKey)
            : [];

        $nodePdf = is_array($node['pdf'] ?? null) ? $node['pdf'] : [];

        return array_replace_recursive($parentPdf, $nodePdf);
    }

    private function applyFechaGeneracionToExpedicion(string $expedicion, string $ifechains): string
    {
        $fecha = $this->formatIfechainsDate($ifechains);
        if ($fecha === '') {
            return $expedicion;
        }

        $expedicion = trim($expedicion);
        if ($expedicion === '') {
            return $fecha . '.';
        }

        // Ya trae la misma fecha al final (p. ej. vía etiquetafecha en el SQL).
        if (preg_match('/' . preg_quote($fecha, '/') . '\.?\s*$/u', $expedicion) === 1) {
            return $expedicion;
        }

        // Reemplaza una fecha final distinta por la de generación calculada.
        if (preg_match('/\d{2}\/\d{2}\/\d{4}\.?\s*$/', $expedicion) === 1) {
            $replaced = preg_replace('/\d{2}\/\d{2}\/\d{4}\.?\s*$/', $fecha . '.', $expedicion);

            return is_string($replaced) ? trim($replaced) : $expedicion;
        }

        return rtrim($expedicion, " .") . ', ' . $fecha . '.';
    }

    private function formatIfechainsDate(string $value): string
    {
        $v = trim($value);
        if ($v === '') {
            return '';
        }

        // Si ya viene en formato de salida, respétalo.
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $v) === 1) {
            return $v;
        }

        // Reusa parser flexible para soportar YYYY-MM-DD, YYYY-MM-DD HH:ii, dd/mm/YYYY, etc.
        $dt = $this->parseDateFlexible($v);
        if ($dt instanceof DateTimeImmutable) {
            return $dt->format('d/m/Y');
        }

        $digits = preg_replace('/\D+/', '', $v) ?? '';
        if (strlen($digits) >= 8) {
            $y = (int) substr($digits, 0, 4);
            $m = (int) substr($digits, 4, 2);
            $d = (int) substr($digits, 6, 2);
            if (checkdate($m, $d, $y)) {
                return sprintf('%02d/%02d/%04d', $d, $m, $y);
            }
        }

        return '';
    }

    /**
     * Fecha de expedición por ciclo escolar:
     * - Mes >= 7  => 16/07 del mismo año
     * - Mes < 7   => 16/07 del año anterior
     */
    private function resolveFechaExpedicionByCicloEscolar(string $fechaBase): string
    {
        $dt = $this->parseDateFlexible($fechaBase);
        if ($dt === null) {
            return '';
        }

        $year = (int) $dt->format('Y');
        $month = (int) $dt->format('n');
        $cicloYear = $month >= 7 ? $year : ($year - 1);

        return sprintf('16/07/%04d', $cicloYear);
    }

    /**
     * Selecciona una fecha de referencia de negocio en orden de prioridad.
     *
     * @param array<string,mixed> $row
     */
    private function pickFechaReferenciaForCiclo(array $row, string $fallback): string
    {
        $keys = ['ifecmod', 'ifecins', 'fecha_mod', 'ifechains'];
        $index = [];
        foreach ($row as $k => $v) {
            $index[strtolower((string) $k)] = trim((string) $v);
        }

        foreach ($keys as $k) {
            $v = trim((string) ($index[$k] ?? ''));
            if ($v !== '') {
                return $v;
            }
        }

        return trim($fallback);
    }

    private function parseDateFlexible(string $value): ?DateTimeImmutable
    {
        $v = trim($value);
        if ($v === '') {
            return null;
        }

        $formats = [
            'Y-m-d H:i:s',
            'Y-m-d H:i',
            'Y-m-d',
            'YmdHis',
            'Ymd',
            'd/m/Y',
            'd-m-Y',
        ];
        foreach ($formats as $format) {
            $dt = DateTimeImmutable::createFromFormat($format, $v);
            if ($dt instanceof DateTimeImmutable) {
                return $dt;
            }
        }

        $generic = date_create($v);
        if ($generic !== false) {
            return DateTimeImmutable::createFromMutable($generic);
        }

        $digits = preg_replace('/\D+/', '', $v) ?? '';
        if (strlen($digits) >= 8) {
            $y = (int) substr($digits, 0, 4);
            $m = (int) substr($digits, 4, 2);
            $d = (int) substr($digits, 6, 2);
            if (checkdate($m, $d, $y)) {
                return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d));
            }
        }

        return null;
    }

    /**
     * Resuelve fecha fija por ciclo usando el prefijo del folio (ej. BF1525… => 25, BF1526… => 26).
     *
     * @param array<string,mixed> $map
     */
    private function resolveFechaGeneracionPorCiclo(string $folio, array $map): string
    {
        $folio = strtoupper(trim($folio));
        if ($folio === '' || $map === []) {
            return '';
        }

        $cycle = \App\Support\BoletaCicloMap::extractCicloFromFolio($folio);
        if ($cycle === '') {
            return '';
        }

        $v = trim((string) ($map[$cycle] ?? ''));
        if ($v !== '') {
            return $v;
        }

        return \App\Support\BoletaCicloMap::fechaForCiclo($cycle);
    }
}
