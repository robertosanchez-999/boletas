<?php

$src = __DIR__ . '/../public/images/fondo-layout.png';
$dst = __DIR__ . '/../public/images/fondo-layout.webp';

if (!extension_loaded('gd')) {
    fwrite(STDERR, "GD no disponible\n");
    exit(1);
}

$img = imagecreatefrompng($src);
if ($img === false) {
    fwrite(STDERR, "No se pudo leer PNG\n");
    exit(1);
}

imagepalettetotruecolor($img);
imagealphablending($img, true);
imagesavealpha($img, true);

if (!imagewebp($img, $dst, 88)) {
    fwrite(STDERR, "No se pudo escribir WebP\n");
    exit(1);
}

imagedestroy($img);

$webp = imagecreatefromwebp($dst);
printf(
    "OK png=%.1fKB webp=%.1fKB size=%dx%d\n",
    filesize($src) / 1024,
    filesize($dst) / 1024,
    imagesx($webp),
    imagesy($webp),
);
imagedestroy($webp);
