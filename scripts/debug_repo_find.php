<?php

require dirname(__DIR__) . '/vendor/autoload.php';

$app = require dirname(__DIR__) . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$curp = strtoupper(trim($argv[1] ?? ''));
$query = $argv[2] ?? 'queries/primaria_6.sql';
$grado = isset($argv[3]) ? (int) $argv[3] : null;

/** @var App\Repositories\InformixBoletaRepository $repo */
$repo = app(App\Repositories\InformixBoletaRepository::class);
$row = $repo->findFirstByCurpFromFile($query, $curp, $grado);

if ($row === null) {
    echo "REPO_RESULT=NULL\n";
    exit(0);
}

echo "REPO_RESULT=FOUND\n";
echo "CURP=" . ($row['curp'] ?? $row['CURP'] ?? $row['ocurp'] ?? '') . "\n";
echo "NOMBREARCHIVO=" . ($row['nombrearchivo'] ?? '') . "\n";
