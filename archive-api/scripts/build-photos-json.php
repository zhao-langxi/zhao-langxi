<?php
declare(strict_types=1);

// Writes data/photos.json from the committed database so GitHub Pages
// can show the same rows when PHP is not running.
// Image width and height come from the files on disk (getimagesize).

$root = dirname(__DIR__, 2);
$dbPath = $root . '/data/archive.db';
$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON');

require_once dirname(__DIR__) . '/src/http.php';
require_once dirname(__DIR__) . '/src/photos.php';

$photos = listPhotos($pdo, '', '', '');
foreach ($photos as &$photo) {
    $filename = $photo['filename'];
    $jpg = $root . '/photos/madrid/' . $filename;
    $webp = preg_replace('/\.jpe?g$/i', '.webp', $filename) ?? $filename;
    $photo['src'] = 'photos/madrid/' . $filename;
    $photo['webp'] = 'photos/madrid/' . $webp;
    $info = is_file($jpg) ? getimagesize($jpg) : false;
    if (is_array($info)) {
        $photo['width'] = $info[0];
        $photo['height'] = $info[1];
    }
}
unset($photo);

$meta = listMeta($pdo);
$payload = [
    'note' => 'Placeholder catalogue for the archive demo. Titles, alt text, captions, places, and tags are TODO. The curated captions stay on photos.html.',
    'source' => 'static-fallback',
    'places' => $meta['places'],
    'tags' => $meta['tags'],
    'photos' => $photos,
];
$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false) {
    fwrite(STDERR, "Could not encode JSON.\n");
    exit(1);
}
file_put_contents($root . '/data/photos.json', $json . "\n");
echo 'Wrote data/photos.json (' . count($photos) . " photos)\n";
