<?php
declare(strict_types=1);

// Runs the API against a temporary database. No network server required.

$root = dirname(__DIR__, 2);
$dbPath = tempnam(sys_get_temp_dir(), 'archive');
if ($dbPath === false) {
    fwrite(STDERR, "Could not create a temp file\n");
    exit(1);
}
unlink($dbPath);
putenv('ADMIN_PASSWORD=test-password-please-change');
putenv('ARCHIVE_DB=' . $dbPath);
putenv('CORS_ORIGINS=https://zhao-langxi.github.io,http://localhost:8000');

require_once dirname(__DIR__) . '/src/dispatch.php';
require_once dirname(__DIR__) . '/scripts/images.php';

$failed = 0;

function check(bool $ok, string $label): void
{
    global $failed;
    if ($ok) {
        echo "PASS $label\n";
        return;
    }
    echo "FAIL $label\n";
    $failed++;
}

$pdo = connectArchive($dbPath);
$session = [];

function call(PDO $pdo, array &$session, string $method, string $path, array $query = [], ?array $body = null, string $csrf = '', string $ip = '127.0.0.1'): array
{
    return dispatchArchive($pdo, $session, $method, $path, $query, $body, $csrf, $ip);
}

$list = call($pdo, $session, 'GET', '/api/photos');
check($list['status'] === 200 && count($list['body']['photos']) === 21, 'lists 21 photos');

$injected = call($pdo, $session, 'GET', '/api/photos', ['q' => "' OR 1=1 --"]);
check($injected['status'] === 200 && count($injected['body']['photos']) === 0, 'quote injection returns no rows');

$percent = call($pdo, $session, 'GET', '/api/photos', ['q' => '%']);
check($percent['status'] === 200 && count($percent['body']['photos']) === 0, 'percent wildcard is not a match-all');

$one = call($pdo, $session, 'GET', '/api/photos', ['q' => 'madrid_001']);
check($one['status'] === 200 && count($one['body']['photos']) === 1, 'filename search returns one row');

$badPlace = call($pdo, $session, 'GET', '/api/photos', ['place' => '1 OR 1=1']);
check($badPlace['status'] === 400, 'non-numeric place is rejected');

$missing = call($pdo, $session, 'GET', '/api/photos/999');
check($missing['status'] === 404, 'unknown id is 404');

$weird = call($pdo, $session, 'GET', '/api/photos/1 OR 1=1');
check($weird['status'] === 404, 'id with SQL text is not a route');

$method = call($pdo, $session, 'POST', '/api/photos');
check($method['status'] === 405, 'POST to the collection is not allowed');

$sessionView = call($pdo, $session, 'GET', '/api/session');
$token = $sessionView['body']['csrfToken'] ?? '';
check($sessionView['status'] === 200 && strlen($token) >= 32, 'session issues a token');

$noToken = call($pdo, $session, 'POST', '/api/login', [], ['password' => 'test-password-please-change']);
check($noToken['status'] === 403, 'login without the token is forbidden');

$wrong = call($pdo, $session, 'POST', '/api/login', [], ['password' => 'nope'], $token);
check($wrong['status'] === 401, 'wrong password is 401');

for ($i = 0; $i < 5; $i++) {
    call($pdo, $session, 'POST', '/api/login', [], ['password' => 'nope'], $token, '10.0.0.8');
}
$locked = call($pdo, $session, 'POST', '/api/login', [], ['password' => 'test-password-please-change'], $token, '10.0.0.8');
check($locked['status'] === 429, 'sixth attempt from one address is rate limited');

$signed = call($pdo, $session, 'POST', '/api/login', [], ['password' => 'test-password-please-change'], $token, '10.1.1.1');
check($signed['status'] === 200 && $signed['body']['authenticated'] === true, 'right password signs in');
$token = $signed['body']['csrfToken'];

$other = [];
$unauth = dispatchArchive($pdo, $other, 'PATCH', '/api/photos/1', [], [
    'title' => 'Hello',
    'altText' => 'A real description',
    'caption' => 'Note',
    'tagIds' => [],
], $token, '10.9.9.9');
check($unauth['status'] === 401, 'update without sign-in is 401');

$noCsrf = call($pdo, $session, 'PATCH', '/api/photos/1', [], [
    'title' => 'Hello',
    'altText' => 'A real description',
    'caption' => 'Note',
    'tagIds' => [],
], 'not-the-token');
check($noCsrf['status'] === 403, 'update with the wrong token is 403');

$bad = call($pdo, $session, 'PATCH', '/api/photos/1', [], [
    'title' => '',
    'altText' => 'TODO alt text',
    'caption' => 'TODO caption',
    'tagIds' => [1],
], $token);
check($bad['status'] === 400 && isset($bad['body']['fields']['title']), 'empty title is 400');

$evilTag = call($pdo, $session, 'PATCH', '/api/photos/1', [], [
    'title' => "x' OR 1=1",
    'altText' => 'A street photograph. TODO until Jade replaces this.',
    'caption' => 'TODO caption',
    'tagIds' => [99],
], $token);
check($evilTag['status'] === 400, 'unknown tag is 400');
$still = call($pdo, $session, 'GET', '/api/photos/1');
check(($still['body']['photo']['title'] ?? '') === 'TODO title', 'failed update did not change the title');

$saved = call($pdo, $session, 'PATCH', '/api/photos/1', [], [
    'title' => "x' OR 1=1",
    'altText' => 'A street photograph.',
    'caption' => 'TODO caption',
    'tagIds' => [],
], $token);
check($saved['status'] === 200 && $saved['body']['photo']['title'] === "x' OR 1=1", 'stores the quote as text');
check($saved['body']['photo']['altMissing'] === false, 'real alt text is no longer missing');
check($saved['body']['photo']['tags'] === [], 'tag list was replaced inside the transaction');

$literal = call($pdo, $session, 'GET', '/api/photos', ['q' => "x' OR 1=1"]);
check($literal['status'] === 200 && count($literal['body']['photos']) === 1, 'search for the quote finds only that row');

$admin = call($pdo, $session, 'GET', '/api/admin/missing-alt');
check($admin['status'] === 200 && count($admin['body']['photos']) === 20, 'admin view lists the remaining TODO alt text');

check(originIsAllowed('https://zhao-langxi.github.io'), 'Pages origin is allowed');
check(!originIsAllowed('https://evil.example'), 'other origins are rejected');
check(!originIsAllowed('*'), 'a wildcard is not an origin');

$src = tempnam(sys_get_temp_dir(), 'jpg');
$dest = tempnam(sys_get_temp_dir(), 'out');
$img = imagecreatetruecolor(30, 12);
imagejpeg($img, $src, 90);
unset($img);
file_put_contents($src, file_get_contents($src) . 'GPSLatitudeFAKE', FILE_APPEND);
$size = reencodeImage($src, $dest, null);
$bytes = file_get_contents($dest);
check($size['width'] === 30 && is_string($bytes) && !str_contains($bytes, 'GPSLatitude'), 're-encode drops a trailing GPS marker');
unlink($src);
unlink($dest);

unlink($dbPath);
if ($failed > 0) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "PHP tests passed\n";
