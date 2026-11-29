<?php
declare(strict_types=1);

// Rebuilds a JPEG (and a WebP) from the pixel buffer.
// imagejpeg writes a new file, so the source EXIF segment is not copied.
// https://www.php.net/manual/en/function.imagejpeg.php
// https://www.php.net/manual/en/function.imagecreatefromjpeg.php

function reencodeImage(string $source, string $jpegDest, ?string $webpDest, int $maxEdge = 1600): array
{
    $image = imagecreatefromjpeg($source);
    if ($image === false) {
        throw new RuntimeException('Could not read JPEG: ' . basename($source));
    }
    $width = imagesx($image);
    $height = imagesy($image);
    $edge = max($width, $height);
    if ($edge > $maxEdge) {
        $scale = $maxEdge / $edge;
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        $image = $resized;
        $width = $newWidth;
        $height = $newHeight;
    }
    $dir = dirname($jpegDest);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create the media folder.');
    }
    if (!imagejpeg($image, $jpegDest, 82)) {
        throw new RuntimeException('Could not write JPEG: ' . basename($jpegDest));
    }
    if ($webpDest !== null && function_exists('imagewebp')) {
        imagewebp($image, $webpDest, 80);
    }
    return ['width' => $width, 'height' => $height];
}

function safeBasename(string $name): ?string
{
    if (!preg_match('/^[A-Za-z0-9._-]+\.jpe?g$/', $name)) {
        return null;
    }
    if (str_contains($name, '..')) {
        return null;
    }
    return $name;
}
