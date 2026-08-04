<?php

namespace App\Repositories;

use App\Support\BoletaCicloMap;
use App\Support\SelloFromBoletaRow;
use Illuminate\Support\Facades\Log;
use PDO;
use RuntimeException;
use Throwable;

class InformixBoletaRepository
{
    public const PROFILE_CURRENT = 'current';

    public const PROFILE_PREVIOUS = 'previous';

    /** @var array<string, PDO> */
    private array $connections = [];

    /**
     * Perfiles ODBC a consultar en orden (actual → anterior).
     *
     * @return list<string>
     */
    public function searchProfiles(): array
    {
        $profiles = [self::PROFILE_CURRENT];
        $previousDsn = trim((string) env('INFORMIX_DSN_PREVIOUS', ''));
        $currentDsn = $this->dsnForProfile(self::PROFILE_CURRENT);

        if ($previousDsn !== '' && $previousDsn !== $currentDsn) {
            $profiles[] = self::PROFILE_PREVIOUS;
        }

        return $profiles;
    }

    private function connection(string $profile = self::PROFILE_CURRENT): PDO
    {
        if (isset($this->connections[$profile])) {
            return $this->connections[$profile];
        }

        $dsn = $this->dsnForProfile($profile);
        $user = env('INFORMIX_USER', 'usud1');
        $password = env('INFORMIX_PASSWORD', 'usud11');

        $pdo = new PDO($dsn, $user, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        try {
            $pdo->setAttribute(PDO::ATTR_TIMEOUT, (int) env('INFORMIX_TIMEOUT', 25));
        } catch (Throwable) {
            // Algunos drivers ODBC no soportan ATTR_TIMEOUT.
        }

        $this->connections[$profile] = $pdo;

        return $pdo;
    }

    private function dsnForProfile(string $profile): string
    {
        if ($profile === self::PROFILE_PREVIOUS) {
            $previous = trim((string) env('INFORMIX_DSN_PREVIOUS', ''));
            if ($previous !== '') {
                return $previous;
            }
        }

        return (string) env('INFORMIX_DSN', 'odbc:SINCE');
    }

    /**
     * Ejecuta una operación por perfil ODBC (SINCE2 → SINCE). Si un perfil no conecta,
     * continúa con el siguiente en lugar de abortar toda la consulta.
     *
     * @template T
     * @param  callable(string): ?T  $callback
     * @return T|null
     */
    private function withProfileFallback(callable $callback): mixed
    {
        $profiles = $this->searchProfiles();
        $connectionErrors = 0;

        foreach ($profiles as $profile) {
            try {
                $result = $callback($profile);
                if ($result !== null) {
                    return $result;
                }
            } catch (Throwable $e) {
                if ($this->isInformixConnectionError($e)) {
                    $connectionErrors++;
                    Log::warning('boleta.informix_profile_connection_failed', [
                        'profile' => $profile,
                        'message' => $e->getMessage(),
                    ]);
                    continue;
                }

                throw $e;
            }
        }

        if ($connectionErrors > 0 && $connectionErrors === count($profiles)) {
            throw new RuntimeException(
                'No se pudo conectar con la base de datos de boletas. Verifique credenciales Informix o contacte al administrador.'
            );
        }

        return null;
    }

    private function isInformixConnectionError(Throwable $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'sqlconnect')
            || str_contains($message, 'connect permission')
            || str_contains($message, 'incorrect password')
            || str_contains($message, 'is not known on the database server');
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function tagRowWithProfile(array $row, string $profile): array
    {
        $row['_informix_profile'] = $profile;

        return $row;
    }

    public function runQueryFromFile(string $relativePath): array
    {
        $sqlPath = base_path($relativePath);
        if (!file_exists($sqlPath)) {
            throw new RuntimeException("No existe el query: {$relativePath}");
        }

        $sql = file_get_contents($sqlPath);
        $stmt = null;
        try {
            $stmt = $this->connection()->query($sql);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $i => $row) {
                $rows[$i] = $this->normalizeRowStreams($row);
            }

            return $this->toUtf8($rows);
        } finally {
            $this->releaseStatement($stmt);
        }
    }

    public function findFirstByCurpFromFile(string $relativePath, string $curp, ?int $grado = null, ?string $nivel = null): ?array
    {
        return $this->withProfileFallback(function (string $profile) use ($relativePath, $curp, $grado, $nivel): ?array {
            $row = $this->findFirstByCurpFromFileOnProfile($relativePath, $curp, $grado, $nivel, $profile);

            return $row !== null ? $this->tagRowWithProfile($row, $profile) : null;
        });
    }

    private function findFirstByCurpFromFileOnProfile(
        string $relativePath,
        string $curp,
        ?int $grado,
        ?string $nivel,
        string $profile,
    ): ?array {
        $this->extendExecutionTime();

        $sqlPath = base_path($relativePath);
        if (!file_exists($sqlPath)) {
            throw new RuntimeException("No existe el query: {$relativePath}");
        }

        $sql = file_get_contents($sqlPath);
        $curp = strtoupper(trim($curp));
        $sql = BoletaCicloMap::adaptSqlForProfile($sql, $profile);
        $sql = $this->injectCurpFilterIntoSql($sql, $curp);

        $stmt = null;
        try {
            $stmt = $this->connection($profile)->query($sql);
            $bestRow = null;
            $bestScore = -1;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->extendExecutionTime();
                if ($this->hasDeletedStatus($row)) {
                    continue;
                }
                if (!$this->matchesCurp($row, $curp)) {
                    continue;
                }
                if ($grado !== null && $this->rowGradoMismatch($row, $grado)) {
                    continue;
                }

                $normalized = $this->normalizeRowStreams($row);
                $score = $this->scoreBoletaRow($normalized);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestRow = $normalized;
                }
            }

            if ($bestRow !== null) {
                return $this->toUtf8([$bestRow])[0];
            }
        } finally {
            $this->releaseStatement($stmt);
        }

        return null;
    }

    public function findFirstByCurpAndCctFromFile(
        string $relativePath,
        string $curp,
        string $cct,
        ?int $grado = null,
        ?string $nivel = null,
    ): ?array {
        return $this->withProfileFallback(function (string $profile) use ($relativePath, $curp, $cct, $grado, $nivel): ?array {
            $row = $this->findFirstByCurpAndCctFromFileOnProfile($relativePath, $curp, $cct, $grado, $nivel, $profile);

            return $row !== null ? $this->tagRowWithProfile($row, $profile) : null;
        });
    }

    private function findFirstByCurpAndCctFromFileOnProfile(
        string $relativePath,
        string $curp,
        string $cct,
        ?int $grado,
        ?string $nivel,
        string $profile,
    ): ?array {
        $this->extendExecutionTime();

        $sqlPath = base_path($relativePath);
        if (!file_exists($sqlPath)) {
            throw new RuntimeException("No existe el query: {$relativePath}");
        }

        $curp = strtoupper(trim($curp));
        $cct = $this->normalizeCct($cct);
        if ($cct === '') {
            throw new RuntimeException('CCT inválida');
        }

        $sql = file_get_contents($sqlPath);
        $sql = BoletaCicloMap::adaptSqlForProfile($sql, $profile);
        $sql = $this->injectCctFilterIntoSql($sql, $cct);
        $sql = $this->injectCurpFilterIntoSql($sql, $curp);

        $stmt = null;
        try {
            $stmt = $this->connection($profile)->query($sql);
            $bestRow = null;
            $bestScore = -1;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->extendExecutionTime();
                if ($this->hasDeletedStatus($row)) {
                    continue;
                }
                if (!$this->matchesCurp($row, $curp)) {
                    continue;
                }
                if ($grado !== null && $this->rowGradoMismatch($row, $grado)) {
                    continue;
                }

                $normalized = $this->normalizeRowStreams($row);
                $score = $this->scoreBoletaRow($normalized);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestRow = $normalized;
                }
            }

            if ($bestRow !== null) {
                return $this->toUtf8([$bestRow])[0];
            }
        } finally {
            $this->releaseStatement($stmt);
        }

        return null;
    }

    private function normalizeCct(string $cct): string
    {
        $cct = trim(explode(' - ', $cct, 2)[0]);

        return strtoupper(preg_replace('/[^A-Z0-9]/', '', $cct) ?? '');
    }

    private function matchesCct(array $row, string $cct): bool
    {
        $expected = $this->normalizeCct($cct);
        if ($expected === '') {
            return false;
        }

        $index = array_change_key_case($row, CASE_LOWER);
        foreach (['oclave', 'oclavect', 'cct'] as $key) {
            $value = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) ($index[$key] ?? '')) ?? '');
            if ($value !== '' && $value === $expected) {
                return true;
            }
        }

        return false;
    }

    private function rowGradoMismatch(array $row, int $grado): bool
    {
        $rowGrado = $this->extractNumericValue($row, ['ogrado', 'grado']);

        return $rowGrado !== null && $rowGrado !== $grado;
    }

    /**
     * Prioriza filas con calificaciones/promedio sobre filas que solo traen sello.
     */
    private function scoreBoletaRow(array $row): int
    {
        $score = 0;
        if ($this->hasAcademicData($row)) {
            $score += 100;
        }
        if ($this->hasMeaningfulSello($row)) {
            $score += 10;
        }

        return $score;
    }

    private function hasAcademicData(array $row): bool
    {
        $index = array_change_key_case($row, CASE_LOWER);
        foreach (['ocalmat1b1', 'calmat1per1', 'oprommat1', 'opromediogrado', 'ofolioboleta'] as $key) {
            if (!array_key_exists($key, $index)) {
                continue;
            }
            $value = $index[$key];
            if ($value === null) {
                continue;
            }
            if (is_string($value) && trim($value) === '') {
                continue;
            }

            return true;
        }

        return false;
    }

    private function hasDeletedStatus(array $row): bool
    {
        $index = array_change_key_case($row, CASE_LOWER);
        return strtoupper(trim((string) ($index['istatus'] ?? ''))) === 'B';
    }

    private function hasMeaningfulSello(array $row): bool
    {
        return trim(SelloFromBoletaRow::extract($row)) !== '';
    }

    private function injectCurpFilterIntoSql(string $sql, string $curp): string
    {
        $safeCurp = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($curp))) ?? '';
        if ($safeCurp === '') {
            return $sql;
        }

        $quotedCurp = "'" . $safeCurp . "'";

        if (!preg_match('/ppm\.ocurp\s*=\s*' . preg_quote($quotedCurp, '/') . '/i', $sql)
            && !preg_match('/UPPER\s*\(\s*TRIM\s*\(\s*ppm\.ocurp\s*\)\s*\)\s*=\s*' . preg_quote($quotedCurp, '/') . '/i', $sql)) {
            $curpCondition = "UPPER(TRIM(ppm.ocurp)) = {$quotedCurp} AND ";
            $out = preg_replace('/\bWHERE\s+ppm\./i', "WHERE {$curpCondition}ppm.", $sql, 1, $countSec);
            if (is_string($out) && $countSec > 0) {
                $sql = $out;
            }
        }

        if (!preg_match('/UPPER\s*\(\s*TRIM\s*\(\s*pb\.ocurp\s*\)\s*\)\s*=\s*' . preg_quote($quotedCurp, '/') . '/i', $sql)) {
            $curpConditionPre = "UPPER(TRIM(pb.ocurp)) = {$quotedCurp} AND ";
            $out = preg_replace('/\bWHERE\s+pb\./i', "WHERE {$curpConditionPre}pb.", $sql, 1, $countPre);
            if (is_string($out) && $countPre > 0) {
                $sql = $out;
            }
        }

        if (!preg_match('/UPPER\s*\(\s*TRIM\s*\(\s*pe\.ocurp\s*\)\s*\)\s*=\s*' . preg_quote($quotedCurp, '/') . '/i', $sql)) {
            $curpConditionEspecial = "UPPER(TRIM(pe.ocurp)) = {$quotedCurp} AND ";
            $out = preg_replace('/\bWHERE\s+pe\./i', "WHERE {$curpConditionEspecial}pe.", $sql, 1, $countPe);
            if (is_string($out) && $countPe > 0) {
                $sql = $out;
            }
        }

        if (!preg_match('/UPPER\s*\(\s*TRIM\s*\(\s*prom\.ocurp\s*\)\s*\)\s*=\s*' . preg_quote($quotedCurp, '/') . '/i', $sql)
            && !preg_match('/prom\.ocurp\s*=\s*' . preg_quote($quotedCurp, '/') . '/i', $sql)) {
            $curpConditionSecEspecial = "UPPER(TRIM(prom.ocurp)) = {$quotedCurp} AND ";
            $out = preg_replace('/\bWHERE\s+prom\./i', "WHERE {$curpConditionSecEspecial}prom.", $sql, 1, $countProm);
            if (is_string($out) && $countProm > 0) {
                $sql = $out;
            }
        }

        return $sql;
    }

    private function extendExecutionTime(): void
    {
        $seconds = (int) env('BOLETA_MAX_EXECUTION_SECONDS', 900);
        if ($seconds < 120) {
            $seconds = 120;
        }

        @set_time_limit($seconds);
        @ini_set('max_execution_time', (string) $seconds);
    }

    private function extractCurp(array $row): string
    {
        foreach ($row as $key => $value) {
            $normalizedKey = strtolower(trim((string) $key));
            if ($normalizedKey === 'curp' || $normalizedKey === 'ocurp' || str_contains($normalizedKey, 'curp')) {
                return strtoupper(trim((string) $value));
            }
        }

        return '';
    }

    private function matchesCurp(array $row, string $curp): bool
    {
        $target = $this->normalizeCurp($curp);
        if ($target === '') {
            return false;
        }

        $byKey = $this->normalizeCurp($this->extractCurp($row));
        if ($byKey !== '' && $byKey === $target) {
            return true;
        }

        foreach ($row as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $candidate = $this->normalizeCurp((string) $value);
            if ($candidate === $target) {
                return true;
            }
            if ($candidate !== '' && str_contains($candidate, $target)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeCurp(string $value): string
    {
        $value = strtoupper(trim($value));
        return preg_replace('/[^A-Z0-9]/', '', $value) ?? '';
    }

    public function detectNivelGradoByCurp(string $curp, ?int $grado = null, ?string $nivel = null): ?array
    {
        return $this->withProfileFallback(
            fn (string $profile): ?array => $this->detectNivelGradoByCurpOnProfile($curp, $grado, $nivel, $profile)
        );
    }

    private function detectNivelGradoByCurpOnProfile(
        string $curp,
        ?int $grado,
        ?string $nivel,
        string $profile,
    ): ?array {
        $curp = strtoupper(trim($curp));
        $nivel = $nivel !== null ? strtolower(trim($nivel)) : null;

        $queries = [
            "SELECT FIRST 1 'preescolar' AS nivel, pb.ogrado AS grado
             FROM d1preboleta pb
             WHERE UPPER(TRIM(pb.ocurp)) = ?
               AND pb.istatus != 'B'",
            "SELECT FIRST 1 'preescolar' AS nivel, pe.ogrado AS grado
             FROM d1preEspecial pe
             WHERE UPPER(TRIM(pe.ocurp)) = ?
               AND pe.istatus != 'B'",
            "SELECT FIRST 1 'primaria' AS nivel, ppm.ogrado AS grado
             FROM d1ppromediosxmateria_p ppm
             WHERE UPPER(TRIM(ppm.ocurp)) = ?
               AND ppm.istatus != 'B'
               AND ppm.omodalidad = 'PR'",
            "SELECT FIRST 1 'primaria' AS nivel, pe.ogrado AS grado
             FROM d1priEspecial pe
             WHERE UPPER(TRIM(pe.ocurp)) = ?
               AND pe.istatus != 'B'
               AND pe.omodalidad = 'DML'",
            "SELECT FIRST 1 'secundaria' AS nivel,
                    CASE ppm.rcvegrado WHEN 10 THEN 1 WHEN 11 THEN 2 WHEN 12 THEN 3 ELSE ppm.ogrado END AS grado
             FROM d1spromediosxmateria_p ppm
             WHERE UPPER(TRIM(ppm.ocurp)) = ?
               AND ppm.istatus != 'B'
               AND ppm.omodalidad != 'SN'
               AND ppm.rcvegrado IN (10,11,12)",
            "SELECT FIRST 1 'secundaria' AS nivel, prom.ogrado AS grado
             FROM d1SecEspecial prom
             WHERE UPPER(TRIM(prom.ocurp)) = ?
               AND prom.istatus != 'B'
               AND prom.omodalidad = 'DML'",
        ];

        $qCurp = $this->quotedCurp($curp);
        if ($qCurp === "''") {
            return null;
        }

        foreach ($queries as $sql) {
            $stmt = null;
            try {
                $stmt = $this->connection($profile)->query(str_replace('?', $qCurp, $sql));
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row !== false) {
                    $rowNivel = strtolower((string) ($row['nivel'] ?? ''));
                    $rowGrado = isset($row['grado']) ? (int) $row['grado'] : null;

                    if ($grado !== null && $rowGrado !== null && $rowGrado !== $grado) {
                        continue;
                    }
                    if ($nivel !== null && $rowNivel !== '' && $rowNivel !== $nivel) {
                        continue;
                    }

                    return [
                        'nivel' => strtolower((string) ($row['nivel'])),
                        'grado' => (int) $row['grado'],
                        '_informix_profile' => $profile,
                    ];
                }
            } finally {
                $this->releaseStatement($stmt);
            }
        }

        return null;
    }

    public function detectNivelGradoByCurpAndCct(string $curp, string $cct): ?array
    {
        return $this->withProfileFallback(
            fn (string $profile): ?array => $this->detectNivelGradoByCurpAndCctOnProfile($curp, $cct, $profile)
        );
    }

    private function detectNivelGradoByCurpAndCctOnProfile(string $curp, string $cct, string $profile): ?array
    {
        $this->extendExecutionTime();

        $curp = $this->normalizeCurp($curp);
        $cct = $this->normalizeCct($cct);
        if ($curp === '' || $cct === '') {
            return null;
        }

        foreach (\App\Support\BoletaCurpCctMap::detectQueries() as $nivel => $relativePath) {
            $sqlPath = base_path($relativePath);
            if (!file_exists($sqlPath)) {
                throw new RuntimeException("No existe el query: {$relativePath}");
            }

            $sql = file_get_contents($sqlPath);
            if (!is_string($sql)) {
                continue;
            }

            $sql = str_replace(
                ['__CURP__', '__CCT__'],
                ["'{$curp}'", "'{$cct}'"],
                $sql,
            );

            $stmt = null;
            try {
                $stmt = $this->connection($profile)->query($sql);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row !== false && isset($row['grado']) && (int) $row['grado'] > 0) {
                    return [
                        'nivel' => $nivel,
                        'grado' => (int) $row['grado'],
                        '_informix_profile' => $profile,
                    ];
                }
            } finally {
                $this->releaseStatement($stmt);
            }
        }

        return null;
    }

    public function diagnoseCurp(string $curp): array
    {
        $curp = strtoupper(trim($curp));

        $checks = [
            'pre_total' => "SELECT COUNT(*) AS total FROM d1preboleta WHERE UPPER(TRIM(ocurp)) = ?",
            'pre_activo' => "SELECT COUNT(*) AS total FROM d1preboleta WHERE UPPER(TRIM(ocurp)) = ? AND istatus != 'B'",
            'pri_total' => "SELECT COUNT(*) AS total FROM d1ppromediosxmateria_p WHERE UPPER(TRIM(ocurp)) = ?",
            'pri_activo_pr' => "SELECT COUNT(*) AS total FROM d1ppromediosxmateria_p WHERE UPPER(TRIM(ocurp)) = ? AND istatus != 'B' AND omodalidad = 'PR'",
            'pri_con_acreditacion' => "SELECT COUNT(*) AS total
                                      FROM d1ppromediosxmateria_p ppm, d1priacreditacion pa
                                      WHERE UPPER(TRIM(ppm.ocurp)) = ?
                                        AND ppm.istatus != 'B'
                                        AND ppm.omodalidad = 'PR'
                                        AND pa.rcvealumno = ppm.rcvealumno
                                        AND pa.istatus != 'B'",
            'pri_con_url' => "SELECT COUNT(*) AS total
                              FROM d1ppromediosxmateria_p ppm, d1priacreditacion pa, d1url_ct url
                              WHERE UPPER(TRIM(ppm.ocurp)) = ?
                                AND ppm.istatus != 'B'
                                AND ppm.omodalidad = 'PR'
                                AND pa.rcvealumno = ppm.rcvealumno
                                AND pa.istatus != 'B'
                                AND url.rcvect = ppm.rcvect",
            'sec_total' => "SELECT COUNT(*) AS total FROM d1spromediosxmateria_p WHERE UPPER(TRIM(ocurp)) = ?",
            'sec_activo' => "SELECT COUNT(*) AS total FROM d1spromediosxmateria_p WHERE UPPER(TRIM(ocurp)) = ? AND istatus != 'B' AND omodalidad != 'SN'",
        ];

        $result = [];
        foreach ($checks as $key => $sql) {
            $result[$key] = $this->safeScalarByCurp($sql, $curp, $key);
        }

        $qCurp = $this->quotedCurp($curp);
        $gradoStmt = null;
        try {
            if ($qCurp !== "''") {
                $gradoStmt = $this->connection()->query(
                    "SELECT FIRST 1 ppm.ogrado AS ogrado
                     FROM d1ppromediosxmateria_p ppm
                     WHERE UPPER(TRIM(ppm.ocurp)) = {$qCurp}
                       AND ppm.istatus != 'B'
                       AND ppm.omodalidad = 'PR'
                     ORDER BY ppm.ogrado DESC"
                );
                $value = $gradoStmt->fetchColumn(0);
                $result['pri_grado_detectado'] = $value === false ? 0 : (int) $value;
            } else {
                $result['pri_grado_detectado'] = 0;
            }
        } catch (Throwable $e) {
            $result['pri_grado_detectado'] = 0;
            Log::warning('boleta.diagnose_curp.grado_failed', [
                'curp' => $curp,
                'message' => $e->getMessage(),
            ]);
        } finally {
            $this->releaseStatement($gradoStmt);
        }

        return $result;
    }

    public function findPrimariaOselloByCurp(string $curp, ?int $grado = null, string $profile = self::PROFILE_CURRENT): string
    {
        $curp = strtoupper(trim($curp));
        if ($curp === '') {
            return '';
        }

        // En este ODBC, leer osello con prepare/fetch(PDO::FETCH_ASSOC) puede fallar.
        // Se usa query + fetchColumn() para evitar el problema de cursores.
        try {
            $safeCurp = preg_replace('/[^A-Z0-9]/', '', strtoupper($curp)) ?? '';
            if ($safeCurp === '') {
                return '';
            }
            $qCurp = "'" . $safeCurp . "'";
            $statusFilters = [
                " AND (istatus IS NULL OR istatus != 'B')", // prioridad
                '', // fallback: cualquier estatus
            ];

            foreach ($statusFilters as $statusFilter) {
                $sql = "SELECT osello
                        FROM d1ppromediosxmateria_p
                        WHERE ocurp = {$qCurp}{$statusFilter}";
                $stmt = null;
                try {
                    $stmt = $this->connection($profile)->query($sql);
                    while (($value = $stmt->fetchColumn(0)) !== false) {
                        if (is_resource($value)) {
                            @rewind($value);
                            $raw = (string) @stream_get_contents($value);
                        } else {
                            $raw = (string) $value;
                        }
                        $raw = trim($raw);
                        if ($raw === '' || strcasecmp($raw, 'SelloDig') === 0 || preg_match('/^Resource id #\d+$/i', $raw)) {
                            continue;
                        }
                        return $raw;
                    }
                } finally {
                    $this->releaseStatement($stmt);
                }

                // Fallback por si la CURP viene con espacios/mayúsculas distintas en BD.
                $sql2 = "SELECT osello
                         FROM d1ppromediosxmateria_p
                         WHERE UPPER(TRIM(ocurp)) = UPPER(TRIM({$qCurp})){$statusFilter}";
                $stmt2 = null;
                try {
                    $stmt2 = $this->connection($profile)->query($sql2);
                    while (($value = $stmt2->fetchColumn(0)) !== false) {
                        if (is_resource($value)) {
                            @rewind($value);
                            $raw = (string) @stream_get_contents($value);
                        } else {
                            $raw = (string) $value;
                        }
                        $raw = trim($raw);
                        if ($raw !== '' && strcasecmp($raw, 'SelloDig') !== 0 && !preg_match('/^Resource id #\d+$/i', $raw)) {
                            return $raw;
                        }
                    }
                } finally {
                    $this->releaseStatement($stmt2);
                }
            }
        } catch (Throwable $e) {
            if ((bool) env('BOLETA_DEBUG_SELLO', false)) {
                Log::warning('boleta.sello_debug.repository_error', [
                    'curp' => $curp,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $this->findOselloInTableViaOdbc('d1ppromediosxmateria_p', $curp, '', $profile)
            ?: $this->findOselloInTableViaOdbc('d1priEspecial', $curp, $grado !== null ? ' AND ogrado = ' . (int) $grado : '', $profile);
    }

    private function findOselloInTableViaOdbc(
        string $table,
        string $curp,
        string $extraWhere = '',
        string $profile = self::PROFILE_CURRENT,
    ): string {
        if (!function_exists('odbc_connect')) {
            return '';
        }

        $safeCurp = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($curp))) ?? '';
        if ($safeCurp === '') {
            return '';
        }

        $dsn = $this->dsnForProfile($profile);
        $user = (string) env('INFORMIX_USER', 'usud1');
        $password = (string) env('INFORMIX_PASSWORD', 'usud11');

        $dsnForOdbc = str_starts_with(strtolower($dsn), 'odbc:') ? substr($dsn, 5) : $dsn;
        if ($dsnForOdbc === '') {
            return '';
        }

        $statusFilters = [
            " AND (istatus IS NULL OR istatus != 'B')",
            " AND istatus != 'B'",
            '',
        ];

        try {
            $conn = @odbc_connect($dsnForOdbc, $user, $password);
            if (!$conn) {
                return '';
            }

            foreach ($statusFilters as $statusFilter) {
                $sqls = [
                    "SELECT FIRST 1 osello FROM {$table} WHERE ocurp = '{$safeCurp}'{$statusFilter}{$extraWhere}",
                    "SELECT FIRST 1 osello FROM {$table} WHERE UPPER(TRIM(ocurp)) = '{$safeCurp}'{$statusFilter}{$extraWhere}",
                ];

                foreach ($sqls as $sql) {
                    $rs = @odbc_exec($conn, $sql);
                    if (!$rs || !@odbc_fetch_row($rs)) {
                        continue;
                    }
                    $value = $this->normalizeOselloScalar(@odbc_result($rs, 1));
                    if ($value !== '') {
                        @odbc_close($conn);

                        return $value;
                    }
                }
            }

            @odbc_close($conn);
        } catch (Throwable) {
            return '';
        }

        return '';
    }

    public function findPrimariaMinIfechainsByCurp(
        string $curp,
        ?int $grado = null,
        string $profile = self::PROFILE_CURRENT,
    ): string {
        $curp = strtoupper(trim($curp));
        if ($curp === '') {
            return '';
        }

        // En unixODBC + Informix, prepare/fetch(PDO::FETCH_ASSOC) puede provocar segfault.
        // Usar query + fetchColumn() como en findPrimariaOselloByCurp.
        try {
            $safeCurp = preg_replace('/[^A-Z0-9]/', '', $curp) ?? '';
            if ($safeCurp === '') {
                return '';
            }

            $qCurp = "'" . $safeCurp . "'";
            $gradoFilter = $grado !== null ? ' AND ppm.ogrado = ' . (int) $grado : '';
            $sql = "SELECT ppm.ifecins AS ifecins
                    FROM d1ppromediosxmateria_p ppm
                    WHERE UPPER(TRIM(ppm.ocurp)) = UPPER(TRIM({$qCurp}))
                      AND ppm.istatus != 'B'
                      AND ppm.omodalidad = 'PR'{$gradoFilter}";

            $stmt = null;
            try {
                $stmt = $this->connection($profile)->query($sql);
                $min = '';
                while (($value = $stmt->fetchColumn(0)) !== false) {
                    if (is_resource($value)) {
                        @rewind($value);
                        $v = trim((string) @stream_get_contents($value));
                    } else {
                        $v = trim((string) $value);
                    }
                    if ($v === '') {
                        continue;
                    }
                    if ($min === '' || strcmp($v, $min) < 0) {
                        $min = $v;
                    }
                }

                return $min;
            } finally {
                $this->releaseStatement($stmt);
            }
        } catch (Throwable) {
            return '';
        }
    }

    public function findPreescolarOselloByCurp(
        string $curp,
        ?int $grado = null,
        string $profile = self::PROFILE_CURRENT,
    ): string {
        $curp = strtoupper(trim($curp));
        if ($curp === '') {
            return '';
        }

        $gradoFilter = $grado !== null ? ' AND ogrado = ' . (int) $grado : '';

        // En preescolar, osello suele ser TEXT/BLOB: PDO fetchColumn falla (SL009).
        foreach (['d1preboleta', 'd1preEspecial'] as $table) {
            $sello = $this->findOselloInTableViaOdbc($table, $curp, $gradoFilter, $profile);
            if ($sello !== '') {
                return $sello;
            }
        }

        return '';
    }

    /**
     * @return array{osello:string,oexpedicion:string}
     */
    public function findSecundariaOselloExpedicionByCurp(
        string $curp,
        ?int $grado = null,
        string $profile = self::PROFILE_CURRENT,
    ): array {
        $curp = strtoupper(trim($curp));
        if ($curp === '') {
            return ['osello' => '', 'oexpedicion' => ''];
        }

        $qCurp = $this->quotedCurp($curp);
        if ($qCurp === "''") {
            return ['osello' => '', 'oexpedicion' => ''];
        }

        $rcvegrado = match ((int) $grado) {
            1 => 10,
            2 => 11,
            3 => 12,
            default => null,
        };

        $gradoFilter = $rcvegrado !== null ? ' AND rcvegrado = ' . (int) $rcvegrado : '';
        $gradoFilterAliased = $rcvegrado !== null ? ' AND ppm.rcvegrado = ' . (int) $rcvegrado : '';
        $extraWhere = " AND omodalidad != 'SN'{$gradoFilter}";

        // osello en secundaria es TEXT/BLOB: PDO fetchColumn falla (SL009), usar ODBC nativo.
        $bestSello = $this->findOselloInTableViaOdbc('d1spromediosxmateria_p', $curp, $extraWhere, $profile);
        if ($bestSello === '') {
            $gradoFilterEspecial = $grado !== null ? ' AND ogrado = ' . (int) $grado : '';
            $bestSello = $this->findOselloInTableViaOdbc(
                'd1SecEspecial',
                $curp,
                " AND omodalidad = 'DML'{$gradoFilterEspecial}",
                $profile,
            );
        }

        $baseWhere = "WHERE UPPER(TRIM(ppm.ocurp)) = UPPER(TRIM({$qCurp}))
                      AND ppm.istatus != 'B'
                      AND ppm.omodalidad != 'SN'{$gradoFilterAliased}";
        $bestExp = trim($this->firstScalarFromSql(
            "SELECT FIRST 1 oexpedicion FROM d1spromediosxmateria_p ppm {$baseWhere}",
            $profile,
        ));
        if ($bestExp === '' && $grado !== null) {
            $bestExp = trim($this->firstScalarFromSql(
                "SELECT FIRST 1 oexpedicion FROM d1SecEspecial prom
                 WHERE UPPER(TRIM(prom.ocurp)) = UPPER(TRIM({$qCurp}))
                   AND prom.istatus != 'B'
                   AND prom.omodalidad = 'DML'
                   AND prom.ogrado = " . (int) $grado,
                $profile,
            ));
        }

        return ['osello' => $bestSello, 'oexpedicion' => $bestExp];
    }

    /**
     * Lee valor de fila sin importar mayúsculas/minúsculas de la clave.
     *
     * @param array<string,mixed> $row
     */
    private function rowValue(array $row, string $key): mixed
    {
        $target = strtolower($key);
        foreach ($row as $k => $v) {
            if (strtolower((string) $k) === $target) {
                return $v;
            }
        }
        return null;
    }

    private function extractNumericValue(array $row, array $candidateKeys): ?int
    {
        foreach ($row as $key => $value) {
            $normalizedKey = strtolower(trim((string) $key));
            if (in_array($normalizedKey, $candidateKeys, true) && $value !== null && $value !== '') {
                return (int) $value;
            }
        }

        return null;
    }

    private function toUtf8(array $rows): array
    {
        array_walk_recursive($rows, static function (&$value): void {
            if (is_string($value)) {
                $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8,ISO-8859-1,CP1252');
            }
        });

        return $rows;
    }

    /**
     * @return list<array{cct: string, escuela: string}>
     */
    public function listCctsByNivelGrado(string $nivel, int $grado): array
    {
        $this->extendExecutionTime();

        $sql = match ($nivel) {
            'preescolar' => "SELECT DISTINCT pb.oclavect AS cct, pb.onombrect AS escuela
                             FROM d1preboleta pb
                             WHERE pb.ogrado = ? AND pb.istatus != 'B'
                             ORDER BY pb.oclavect",
            'primaria' => "SELECT DISTINCT ppm.oclave AS cct, ppm.onombre_ct AS escuela
                           FROM d1ppromediosxmateria_p ppm
                           WHERE ppm.ogrado = ? AND ppm.istatus != 'B' AND ppm.omodalidad = 'PR'
                           ORDER BY ppm.oclave",
            'secundaria' => "SELECT DISTINCT ppm.oclave AS cct, ppm.onombre_ct AS escuela
                             FROM d1spromediosxmateria_p ppm
                             WHERE ppm.rcvegrado = ? AND ppm.istatus != 'B' AND ppm.omodalidad != 'SN'
                             ORDER BY ppm.oclave",
            default => throw new RuntimeException("Nivel no soportado: {$nivel}"),
        };

        $rcvegrado = $nivel === 'secundaria' ? match ($grado) {
            1 => 10, 2 => 11, 3 => 12, default => $grado,
        } : $grado;

        $stmt = null;
        try {
            $stmt = $this->connection()->prepare($sql);
            $stmt->execute([$rcvegrado]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $result = [];
            foreach ($this->toUtf8($rows) as $row) {
                $cct = trim((string) ($row['cct'] ?? ''));
                $escuela = trim((string) ($row['escuela'] ?? ''));
                if ($cct !== '') {
                    $result[] = ['cct' => $cct, 'escuela' => $escuela];
                }
            }

            return $result;
        } finally {
            $this->releaseStatement($stmt);
        }
    }

    /**
     * Precarga sello/fecha por CURP para generación masiva (1 consulta vs N por alumno).
     *
     * @return array<string, array{osello: string, min_ifecins: string, oexpedicion: string}>
     */
    public function fetchMassGenerationExtras(string $nivel, int $grado, string $cct): array
    {
        $this->extendExecutionTime();

        $safeCct = preg_replace('/[^A-Za-z0-9]/', '', trim($cct)) ?? '';
        if ($safeCct === '') {
            return [];
        }

        $extras = [];

        if ($nivel === 'primaria') {
            $sql = "SELECT ppm.ocurp, ppm.osello, ppm.ifecins
                    FROM d1ppromediosxmateria_p ppm
                    WHERE ppm.oclave = ?
                      AND ppm.ogrado = ?
                      AND ppm.istatus != 'B'
                      AND ppm.omodalidad = 'PR'";
            $stmt = null;
            try {
                $stmt = $this->connection()->prepare($sql);
                $stmt->execute([$safeCct, $grado]);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $this->extendExecutionTime();
                    $row = $this->normalizeRowStreams(is_array($row) ? $row : []);
                    $curp = $this->normalizeCurp($this->extractCurp($row));
                    if ($curp === '') {
                        continue;
                    }

                    if (!isset($extras[$curp])) {
                        $extras[$curp] = ['osello' => '', 'min_ifecins' => '', 'oexpedicion' => ''];
                    }

                    $sello = trim(SelloFromBoletaRow::extract($row));
                    if ($extras[$curp]['osello'] === '' && $sello !== '') {
                        $extras[$curp]['osello'] = $sello;
                    }

                    $ifecins = trim((string) ($this->rowValue($row, 'ifecins') ?? ''));
                    if ($ifecins !== '') {
                        $current = $extras[$curp]['min_ifecins'];
                        if ($current === '' || strcmp($ifecins, $current) < 0) {
                            $extras[$curp]['min_ifecins'] = $ifecins;
                        }
                    }
                }
            } finally {
                $this->releaseStatement($stmt);
            }

            return $extras;
        }

        if ($nivel === 'secundaria') {
            $rcvegrado = match ($grado) {
                1 => 10, 2 => 11, 3 => 12, default => $grado,
            };

            $sql = "SELECT ppm.ocurp, ppm.osello, ppm.oexpedicion
                    FROM d1spromediosxmateria_p ppm
                    WHERE ppm.oclave = ?
                      AND ppm.rcvegrado = ?
                      AND ppm.istatus != 'B'
                      AND ppm.omodalidad != 'SN'";
            $stmt = null;
            try {
                $stmt = $this->connection()->prepare($sql);
                $stmt->execute([$safeCct, $rcvegrado]);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $this->extendExecutionTime();
                    $row = $this->normalizeRowStreams(is_array($row) ? $row : []);
                    $curp = $this->normalizeCurp($this->extractCurp($row));
                    if ($curp === '') {
                        continue;
                    }

                    if (!isset($extras[$curp])) {
                        $extras[$curp] = ['osello' => '', 'min_ifecins' => '', 'oexpedicion' => ''];
                    }

                    $sello = trim(SelloFromBoletaRow::extract($row));
                    $exp = trim((string) ($this->rowValue($row, 'oexpedicion') ?? ''));
                    if ($extras[$curp]['oexpedicion'] === '' && $exp !== '') {
                        $extras[$curp]['oexpedicion'] = $exp;
                    }
                    if ($sello !== '') {
                        $extras[$curp]['osello'] = $sello;
                        if ($extras[$curp]['oexpedicion'] !== '') {
                            continue;
                        }
                    }
                }
            } finally {
                $this->releaseStatement($stmt);
            }

            return $extras;
        }

        return [];
    }

    public function fetchAllByCct(string $queryPath, string $cct, ?int $grado = null, ?string $nivel = null): \Generator
    {
        $this->extendExecutionTime();

        $sqlPath = base_path($queryPath);
        if (!file_exists($sqlPath)) {
            throw new RuntimeException("No existe el query: {$queryPath}");
        }

        $sql = file_get_contents($sqlPath);
        $safeCct = preg_replace('/[^A-Za-z0-9]/', '', trim($cct)) ?? '';
        if ($safeCct === '') {
            throw new RuntimeException("CCT invalida");
        }

        $sql = $this->injectCctFilterIntoSql($sql, $safeCct);
        $sql = $this->injectMassFiltersIntoSql($sql, $grado, $nivel);

        $stmt = null;
        try {
            $stmt = $this->connection()->query($sql);
            $bestByCurp = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->extendExecutionTime();
                $normalized = $this->normalizeRowStreams(is_array($row) ? $row : []);
                if ($this->hasDeletedStatus($normalized)) {
                    continue;
                }

                $curpKey = $this->extractCurp($normalized);
                if ($curpKey === '') {
                    $curpKey = '_sin_curp_' . count($bestByCurp);
                }

                $score = $this->scoreBoletaRow($normalized);
                if (!isset($bestByCurp[$curpKey]) || $score > $bestByCurp[$curpKey]['score']) {
                    $bestByCurp[$curpKey] = ['row' => $normalized, 'score' => $score];
                }
            }

            foreach ($bestByCurp as $item) {
                yield $this->toUtf8([$item['row']])[0];
            }
        } finally {
            $this->releaseStatement($stmt);
        }
    }

    private function injectMassFiltersIntoSql(string $sql, ?int $grado, ?string $nivel): string
    {
        if ($grado === null || $nivel === null) {
            return $sql;
        }

        $nivel = strtolower(trim($nivel));

        if ($nivel === 'primaria' && !preg_match('/WHERE\s+ppm\.ogrado\s*=/i', $sql)) {
            $filters = "ppm.ogrado = {$grado} AND ppm.omodalidad = 'PR' AND ";
            $out = preg_replace('/\bWHERE\s+ppm\./i', "WHERE {$filters}ppm.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        if ($nivel === 'primaria' && str_contains($sql, 'd1priEspecial') && !preg_match('/WHERE\s+pe\.ogrado\s*=/i', $sql)) {
            $filters = "pe.ogrado = {$grado} AND pe.omodalidad = 'DML' AND ";
            $out = preg_replace('/\bWHERE\s+pe\./i', "WHERE {$filters}pe.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        if ($nivel === 'preescolar' && !preg_match('/WHERE\s+pb\.ogrado\s*=/i', $sql)) {
            $filters = "pb.ogrado = {$grado} AND ";
            $out = preg_replace('/\bWHERE\s+pb\./i', "WHERE {$filters}pb.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        if ($nivel === 'preescolar' && !preg_match('/WHERE\s+pe\.ogrado\s*=/i', $sql)) {
            $filters = "pe.ogrado = {$grado} AND ";
            $out = preg_replace('/\bWHERE\s+pe\./i', "WHERE {$filters}pe.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        if ($nivel === 'secundaria' && str_contains($sql, 'd1SecEspecial') && !preg_match('/WHERE\s+prom\.ogrado\s*=/i', $sql)) {
            $filters = "prom.ogrado = {$grado} AND prom.omodalidad = 'DML' AND ";
            $out = preg_replace('/\bWHERE\s+prom\./i', "WHERE {$filters}prom.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        return $sql;
    }

    private function injectCctFilterIntoSql(string $sql, string $cct): string
    {
        $safeCct = $this->normalizeCct($cct);
        if ($safeCct === '') {
            return $sql;
        }

        $quotedCct = "'" . $safeCct . "'";

        if (!preg_match('/UPPER\s*\(\s*TRIM\s*\(\s*ppm\.oclave\s*\)\s*\)\s*=\s*' . preg_quote($quotedCct, '/') . '/i', $sql)
            && !preg_match('/ppm\.oclave\s*=\s*' . preg_quote($quotedCct, '/') . '/i', $sql)) {
            $cctCondition = "UPPER(TRIM(ppm.oclave)) = {$quotedCct} AND ";
            $out = preg_replace('/\bWHERE\s+ppm\./i', "WHERE {$cctCondition}ppm.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        if (!preg_match('/UPPER\s*\(\s*TRIM\s*\(\s*pb\.oclavect\s*\)\s*\)\s*=\s*' . preg_quote($quotedCct, '/') . '/i', $sql)
            && !preg_match('/pb\.oclavect\s*=\s*' . preg_quote($quotedCct, '/') . '/i', $sql)) {
            $cctConditionPre = "UPPER(TRIM(pb.oclavect)) = {$quotedCct} AND ";
            $out = preg_replace('/\bWHERE\s+pb\./i', "WHERE {$cctConditionPre}pb.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        if (!preg_match('/UPPER\s*\(\s*TRIM\s*\(\s*pe\.oclavect\s*\)\s*\)\s*=\s*' . preg_quote($quotedCct, '/') . '/i', $sql)
            && !preg_match('/pe\.oclavect\s*=\s*' . preg_quote($quotedCct, '/') . '/i', $sql)) {
            $cctConditionEspecial = "UPPER(TRIM(pe.oclavect)) = {$quotedCct} AND ";
            $out = preg_replace('/\bWHERE\s+pe\./i', "WHERE {$cctConditionEspecial}pe.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        if (str_contains($sql, 'd1SecEspecial')
            && !preg_match('/UPPER\s*\(\s*TRIM\s*\(\s*prom\.oclavect\s*\)\s*\)\s*=\s*' . preg_quote($quotedCct, '/') . '/i', $sql)
            && !preg_match('/prom\.oclavect\s*=\s*' . preg_quote($quotedCct, '/') . '/i', $sql)) {
            $cctConditionSecEspecial = "UPPER(TRIM(prom.oclavect)) = {$quotedCct} AND ";
            $out = preg_replace('/\bWHERE\s+prom\./i', "WHERE {$cctConditionSecEspecial}prom.", $sql, 1, $count);
            if (is_string($out) && $count > 0) {
                return $out;
            }
        }

        return $sql;
    }

    private function quotedCurp(string $curp): string
    {
        $safeCurp = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($curp))) ?? '';

        return "'" . $safeCurp . "'";
    }

    private function firstOselloFromSql(string $sql): string
    {
        $stmt = null;
        try {
            $stmt = $this->connection()->query($sql);
            while (($value = $stmt->fetchColumn(0)) !== false) {
                $raw = $this->normalizeOselloScalar($value);
                if ($raw !== '') {
                    return $raw;
                }
            }
        } catch (Throwable $e) {
            if ((bool) env('BOLETA_DEBUG_SELLO', false)) {
                Log::warning('boleta.sello_debug.repository_error', [
                    'message' => $e->getMessage(),
                ]);
            }
        } finally {
            $this->releaseStatement($stmt);
        }

        return '';
    }

    private function firstScalarFromSql(string $sql, string $profile = self::PROFILE_CURRENT): string
    {
        $stmt = null;
        try {
            $stmt = $this->connection($profile)->query($sql);
            while (($value = $stmt->fetchColumn(0)) !== false) {
                if (is_resource($value)) {
                    @rewind($value);
                    $raw = trim((string) @stream_get_contents($value));
                } else {
                    $raw = trim((string) $value);
                }
                if ($raw !== '') {
                    return $raw;
                }
            }
        } catch (Throwable) {
            return '';
        } finally {
            $this->releaseStatement($stmt);
        }

        return '';
    }

    private function normalizeOselloScalar(mixed $value): string
    {
        if (is_resource($value)) {
            @rewind($value);
            $value = (string) @stream_get_contents($value);
        }

        $raw = trim((string) $value);
        if ($raw === '' || strcasecmp($raw, 'SelloDig') === 0 || preg_match('/^Resource id #\d+$/i', $raw)) {
            return '';
        }

        return $raw;
    }

    private function safeScalarByCurp(string $sqlWithPlaceholder, string $curp, string $logContext = ''): int
    {
        $qCurp = $this->quotedCurp($curp);
        if ($qCurp === "''") {
            return 0;
        }

        $sql = str_replace('?', $qCurp, $sqlWithPlaceholder);
        $stmt = null;
        try {
            $stmt = $this->connection()->query($sql);
            $value = $stmt->fetchColumn(0);

            return $value === false ? 0 : (int) $value;
        } catch (Throwable $e) {
            if ($logContext !== '') {
                Log::warning('boleta.diagnose_curp.query_failed', [
                    'check' => $logContext,
                    'curp' => $curp,
                    'message' => $e->getMessage(),
                ]);
            }

            return 0;
        } finally {
            $this->releaseStatement($stmt);
        }
    }

    /**
     * Informix ODBC no tolera bien varios cursores abiertos en la misma conexión PDO.
     */
    private function releaseStatement(?\PDOStatement $stmt): void
    {
        if ($stmt === null) {
            return;
        }

        try {
            for ($i = 0; $i < 5000; $i++) {
                if ($stmt->fetch(PDO::FETCH_ASSOC) === false) {
                    break;
                }
            }
        } catch (Throwable) {
            // ignore
        }

        try {
            $stmt->closeCursor();
        } catch (Throwable) {
            // Algunos drivers ODBC no implementan closeCursor.
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRowStreams(array $row): array
    {
        foreach ($row as $k => $v) {
            if (!is_resource($v)) {
                continue;
            }
            $meta = @stream_get_meta_data($v);
            if (!is_array($meta) || !str_contains((string) ($meta['mode'] ?? ''), 'r')) {
                continue;
            }
            @rewind($v);
            $contents = @stream_get_contents($v);
            $row[$k] = $contents !== false ? $contents : '';
        }

        return $row;
    }
}
