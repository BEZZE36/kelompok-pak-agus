<?php

declare(strict_types=1);

$sourcePath = $argv[1] ?? 'public/assets/tnll-logo.png';

if (!extension_loaded('gd') || !is_file($sourcePath)) {
    fwrite(STDERR, "Logo source or GD extension is unavailable.\n");
    exit(1);
}

$source = imagecreatefrompng($sourcePath);
$canonicalSize = 512;
$canonical = imagecreatetruecolor($canonicalSize, $canonicalSize);
imagealphablending($canonical, false);
imagesavealpha($canonical, true);
$transparent = imagecolorallocatealpha($canonical, 0, 0, 0, 127);
imagefilledrectangle($canonical, 0, 0, $canonicalSize, $canonicalSize, $transparent);
imagecopyresampled(
    $canonical,
    $source,
    0,
    0,
    0,
    0,
    $canonicalSize,
    $canonicalSize,
    imagesx($source),
    imagesy($source),
);

// The government source image contains navy corner blocks outside the emblem.
// Mask those pixels so the canonical website asset matches the circular mark.
$center = ($canonicalSize - 1) / 2;
$radius = $canonicalSize / 2 - 2;
for ($y = 0; $y < $canonicalSize; $y++) {
    for ($x = 0; $x < $canonicalSize; $x++) {
        $distance = sqrt((($x - $center) ** 2) + (($y - $center) ** 2));
        if ($distance > $radius) {
            imagesetpixel($canonical, $x, $y, $transparent);
        }
    }
}

imagedestroy($source);
$temporaryCanonicalPath = $sourcePath . '.generated.png';
imagepng($canonical, $temporaryCanonicalPath, 9);
rename($temporaryCanonicalPath, $sourcePath);

$targets = [
    [192, 'public/images/icons/tnll-icon-192.png'],
    [512, 'public/images/icons/tnll-icon-512.png'],
    [180, 'public/images/icons/apple-touch-icon.png'],
    [64, 'public/images/icons/favicon-64.png'],
];

foreach ($targets as [$size, $targetPath]) {
    $target = imagecreatetruecolor($size, $size);
    imagealphablending($target, false);
    imagesavealpha($target, true);
    $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
    imagefilledrectangle($target, 0, 0, $size, $size, $transparent);
    imagecopyresampled(
        $target,
        $canonical,
        0,
        0,
        0,
        0,
        $size,
        $size,
        imagesx($canonical),
        imagesy($canonical),
    );
    imagepng($target, $targetPath, 9);
    imagedestroy($target);
}

imagedestroy($canonical);
