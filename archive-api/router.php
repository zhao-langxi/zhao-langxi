<?php
declare(strict_types=1);

// Router for PHP's built-in server. Run from the repo root:
//   php -S localhost:8000 archive-api/router.php
// The built-in server is for local development, not a public host.
// https://www.php.net/manual/en/features.commandline.webserver.php

require_once __DIR__ . '/src/dispatch.php';
require_once __DIR__ . '/src/http.php';

$root = repoRoot();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($uri, PHP_URL_PATH);
if (!is_string($path) || $path === '') {
    $path = '/';
}
$path = rawurldecode($path);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!is_string($origin)) {
    $origin = '';
}

sendHeaders(securityHeaders());

if ($origin !== '' && !originIsAllowed($origin)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'This origin is not allowed to call the archive.'], JSON_UNESCAPED_SLASHES);
    return;
}
if ($origin !== '' && originIsAllowed($origin)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, OPTIONS');
}

if ($method === 'OPTIONS') {
    http_response_code(204);
    return;
}

if ($path === '/api' || str_starts_with($path, '/api/')) {
    serveApi($method, $path, $origin);
    return;
}

if ($method === 'GET' || $method === 'HEAD') {
    $file = resolvePublicFile($root, $path);
    if ($file !== null) {
        serveFile($file, $method === 'HEAD');
        return;
    }
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "Not found\n";

function serveApi(string $method, string $path, string $origin): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header_remove('X-Powered-By');
    startArchiveSession($origin);

    $body = null;
    if ($method === 'POST' || $method === 'PATCH') {
        $raw = file_get_contents('php://input');
        if ($raw === false) {
            $raw = '';
        }
        if (strlen($raw) > 20000) {
            http_response_code(413);
            echo json_encode(['error' => 'That request is too large.']);
            return;
        }
        $type = $_SERVER['CONTENT_TYPE'] ?? '';
        if ($raw !== '' && !str_contains((string) $type, 'application/json')) {
            http_response_code(415);
            echo json_encode(['error' => 'Send JSON (Content-Type: application/json).']);
            return;
        }
        if ($raw === '') {
            $body = [];
        } else {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                http_response_code(400);
                echo json_encode(['error' => 'The body was not a JSON object.']);
                return;
            }
            $body = $decoded;
        }
    }

    $query = [];
    $queryString = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
    if (is_string($queryString)) {
        parse_str($queryString, $query);
    }
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrf)) {
        $csrf = '';
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!is_string($ip)) {
        $ip = '';
    }

    if (!isset($_SESSION['archive']) || !is_array($_SESSION['archive'])) {
        $_SESSION['archive'] = [];
    }
    $pdo = connectArchive();
    $result = dispatchArchive($pdo, $_SESSION['archive'], $method, $path, $query, $body, $csrf, $ip);
    if (!empty($result['regenerate'])) {
        session_regenerate_id(true);
    }
    http_response_code((int) $result['status']);
    echo json_encode($result['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function startArchiveSession(string $origin): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $originHost = parse_url($origin, PHP_URL_HOST);
    $sameSite = 'Lax';
    $secure = $https;
    if (is_string($originHost) && $originHost !== '' && is_string($host) && $host !== '') {
        $hostOnly = preg_replace('/:\d+$/', '', $host) ?? $host;
        if (strcasecmp($originHost, $hostOnly) !== 0 && $https && originIsAllowed($origin)) {
            // Cross-site fetch from the Pages origin needs a Secure cookie.
            // https://www.php.net/manual/en/function.session-set-cookie-params.php
            $sameSite = 'None';
            $secure = true;
        }
    }
    session_name('archive_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => $sameSite,
    ]);
    session_start();
}

function resolvePublicFile(string $root, string $path): ?string
{
    if ($path === '/') {
        $path = '/index.html';
    }
    if (!str_starts_with($path, '/') || str_contains($path, "\0")) {
        return null;
    }
    $parts = explode('/', trim($path, '/'));
    foreach ($parts as $part) {
        if ($part === '' || $part === '.' || $part === '..' || str_starts_with($part, '.')) {
            return null;
        }
    }
    $relative = implode('/', $parts);
    $blockedPrefixes = ['archive-api/var', 'archive-api/originals'];
    foreach ($blockedPrefixes as $prefix) {
        if ($relative === $prefix || str_starts_with($relative, $prefix . '/')) {
            return null;
        }
    }
    if (preg_match('/\.(php|env|sqlite)$/i', $relative)) {
        return null;
    }
    if (str_starts_with($relative, 'media/')) {
        $base = basename($relative);
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $base)) {
            return null;
        }
        $candidate = $root . '/archive-api/public/media/' . $base;
    } else {
        $candidate = $root . '/' . $relative;
    }
    $realRoot = realpath($root);
    $real = realpath($candidate);
    if ($realRoot === false || $real === false || !is_file($real)) {
        return null;
    }
    if ($real !== $realRoot && !str_starts_with($real, $realRoot . DIRECTORY_SEPARATOR)) {
        return null;
    }
    return $real;
}

function serveFile(string $file, bool $head): void
{
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = [
        'html' => 'text/html; charset=utf-8',
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8',
        'wasm' => 'application/wasm',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
        'svg' => 'image/svg+xml',
        'txt' => 'text/plain; charset=utf-8',
        'sql' => 'text/plain; charset=utf-8',
        'md' => 'text/plain; charset=utf-8',
    ];
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('Content-Length: ' . (string) filesize($file));
    if (!$head) {
        readfile($file);
    }
}

function sendHeaders(array $headers): void
{
    foreach ($headers as $name => $value) {
        header($name . ': ' . $value);
    }
}
