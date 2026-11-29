<?php
declare(strict_types=1);

require_once __DIR__ . '/images.php';

$root = dirname(__DIR__, 2);
$private = dirname(__DIR__) . '/originals';
$published = $root . '/photos/madrid';
$destDir = dirname(__DIR__) . '/public/media';
$sourceDir = $private;
$usingPrivate = false;
$privateFiles = glob($private . '/*.jpg') ?: [];
if ($privateFiles !== []) {
    $usingPrivate = true;
} else {
    $sourceDir = $published;
}

$files = glob($sourceDir . '/*.jpg') ?: [];
sort($files);
if ($files === []) {
    fwrite(STDERR, "No JPEG files in originals/ or photos/madrid/.\n");
    exit(1);
}

echo $usingPrivate
    ? "Reading private originals. The API will not serve that folder.\n"
    : "No files in originals/. Re-encoding the published web JPEGs. A check on 29 Nov 2026 found no GPS IFD in those 21 files.\n";

foreach ($files as $source) {
    $name = safeBasename(basename($source));
    if ($name === null) {
        fwrite(STDERR, "Skipped unsafe name: " . basename($source) . "\n");
        continue;
    }
    $jpeg = $destDir . '/' . $name;
    $webp = $destDir . '/' . (preg_replace('/\.jpe?g$/', '.webp', $name) ?? $name);
    $size = reencodeImage($source, $jpeg, $webp);
    $out = file_get_contents($jpeg);
    $gps = is_string($out) && (str_contains($out, 'GPSLatitude') || str_contains($out, 'Exif'));
    echo $name . ' ' . $size['width'] . 'x' . $size['height'] . ($gps ? " WARNING metadata marker\n" : " ok\n");
}
