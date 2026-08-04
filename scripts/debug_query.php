<?php

$base = dirname(__DIR__);
$envPath = $base . DIRECTORY_SEPARATOR . '.env';
$env = [];
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

$dsn = $env['INFORMIX_DSN'] ?? 'odbc:SINCE';
$user = $env['INFORMIX_USER'] ?? 'usud1';
$pass = $env['INFORMIX_PASSWORD'] ?? 'usud11';
$curp = strtoupper(trim($argv[1] ?? ''));
$queryFile = $argv[2] ?? 'queries/primaria_6.sql';

$pdo = new PDO($dsn, $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$sql = file_get_contents($base . DIRECTORY_SEPARATOR . $queryFile);
$stmt = $pdo->query($sql);

$rowCount = 0;
$matchCount = 0;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $rowCount++;
    $joined = strtoupper(preg_replace('/[^A-Z0-9]/', '', implode('|', array_map(fn($v) => is_scalar($v) ? (string) $v : '', $row))));
    $target = preg_replace('/[^A-Z0-9]/', '', $curp);
    if ($target !== '' && str_contains($joined, $target)) {
        $matchCount++;
        echo "MATCH_ROW={$rowCount}\n";
        echo "KEYS=" . implode(',', array_keys($row)) . "\n";
        foreach ($row as $k => $v) {
            if (stripos((string) $k, 'curp') !== false || (is_string($v) && stripos($v, $curp) !== false)) {
                echo "{$k}={$v}\n";
            }
        }
        break;
    }
    if ($rowCount <= 1) {
        echo "FIRST_ROW_KEYS=" . implode(',', array_keys($row)) . "\n";
    }
}

echo "TOTAL_ROWS_SCANNED={$rowCount}\n";
echo "MATCH_COUNT={$matchCount}\n";
