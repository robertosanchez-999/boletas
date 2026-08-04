<?php

require dirname(__DIR__) . '/vendor/autoload.php';

$app = require dirname(__DIR__) . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$curp = strtoupper(trim($argv[1] ?? ''));
$grado = isset($argv[2]) ? (int) $argv[2] : null;
$nivel = $argv[3] ?? null;

/** @var App\Services\BoletaService $svc */
$svc = app(App\Services\BoletaService::class);

try {
    $res = $svc->generatePdfByCurp($curp, $grado, $nivel);
    echo "SERVICE_RESULT=FOUND\n";
    echo "SOURCE_KEY=" . ($res['source_key'] ?? '') . "\n";
    echo "FILENAME=" . ($res['filename'] ?? '') . "\n";
} catch (Throwable $e) {
    echo "SERVICE_RESULT=ERROR\n";
    echo "ERROR_CLASS=" . get_class($e) . "\n";
    echo "ERROR_MESSAGE=" . $e->getMessage() . "\n";
}
