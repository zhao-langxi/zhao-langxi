<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/photos.php';

// Turns one request into a status code and a JSON body.
// Write requests need the signed-in session and a matching CSRF token.

function dispatchArchive(
    PDO $pdo,
    array &$session,
    string $method,
    string $path,
    array $query,
    ?array $body,
    string $csrfHeader,
    string $ip
): array {
    $method = strtoupper($method);
    $path = rtrim($path, '/') ?: '/';
    csrfToken($session);

    try {
        if ($method === 'GET' && $path === '/api/health') {
            return jsonResult(200, ['ok' => true, 'database' => 'sqlite']);
        }
        if ($method === 'GET' && $path === '/api/meta') {
            return jsonResult(200, listMeta($pdo));
        }
        if ($method === 'GET' && $path === '/api/session') {
            return jsonResult(200, sessionView($pdo, $session));
        }
        if ($method === 'POST' && $path === '/api/login') {
            return login($pdo, $session, $body ?? [], $csrfHeader, $ip);
        }
        if ($method === 'POST' && $path === '/api/logout') {
            return logout($session, $csrfHeader);
        }
        if ($method === 'GET' && $path === '/api/photos') {
            $filters = readFilters($query);
            if (isset($filters['error'])) {
                return jsonResult(400, ['error' => $filters['error']]);
            }
            return jsonResult(200, [
                'photos' => listPhotos($pdo, $filters['q'], $filters['place'], $filters['tag']),
                'source' => 'sqlite',
            ]);
        }
        if ($method === 'GET' && preg_match('#^/api/photos/(\d+)$#', $path, $match)) {
            $photo = getPhoto($pdo, (int) $match[1]);
            if ($photo === null) {
                return jsonResult(404, ['error' => 'No photo with that id.']);
            }
            return jsonResult(200, ['photo' => $photo]);
        }
        if ($method === 'PATCH' && preg_match('#^/api/photos/(\d+)$#', $path, $match)) {
            $gate = requireWriter($pdo, $session, $csrfHeader);
            if ($gate !== null) {
                return $gate;
            }
            return patchPhoto($pdo, (int) $match[1], $body ?? []);
        }
        if ($method === 'GET' && $path === '/api/admin/missing-alt') {
            if (!adminIsConfigured($pdo)) {
                return jsonResult(503, ['error' => 'Set ADMIN_PASSWORD in archive-api/.env and restart.']);
            }
            if (!isSignedIn($session)) {
                return jsonResult(401, ['error' => 'Sign in required.']);
            }
            return jsonResult(200, ['photos' => missingAltRows($pdo)]);
        }
        if (knownPath($path)) {
            return jsonResult(405, ['error' => 'That method is not allowed.']);
        }
        return jsonResult(404, ['error' => 'That address is not in the archive API.']);
    } catch (Throwable $error) {
        error_log('archive: ' . $error->getMessage());
        return jsonResult(500, ['error' => 'The archive could not complete that request.']);
    }
}

function knownPath(string $path): bool
{
    if (in_array($path, ['/api/health', '/api/meta', '/api/session', '/api/login', '/api/logout', '/api/photos', '/api/admin/missing-alt'], true)) {
        return true;
    }
    return preg_match('#^/api/photos/\d+$#', $path) === 1;
}

function sessionView(PDO $pdo, array &$session): array
{
    return [
        'authenticated' => isSignedIn($session),
        'adminConfigured' => adminIsConfigured($pdo),
        'csrfToken' => csrfToken($session),
    ];
}

function login(PDO $pdo, array &$session, array $body, string $csrfHeader, string $ip): array
{
    if (!csrfOk($session, $csrfHeader)) {
        return jsonResult(403, ['error' => 'The form token did not match. Reload the page and try again.']);
    }
    if (!adminIsConfigured($pdo)) {
        return jsonResult(503, ['error' => 'Set ADMIN_PASSWORD in archive-api/.env and restart.']);
    }
    $ip = substr($ip, 0, 64);
    if ($ip === '') {
        $ip = 'unknown';
    }
    if (failureCount($pdo, $ip) >= LOGIN_LIMIT) {
        return jsonResult(429, ['error' => 'Too many sign-in attempts. Wait 15 minutes and try again.']);
    }
    $password = (string) ($body['password'] ?? '');
    if ($password === '' || !passwordMatches($pdo, $password)) {
        recordFailure($pdo, $ip);
        return jsonResult(401, ['error' => 'That password did not match.']);
    }
    clearFailures($pdo, $ip);
    $session['auth'] = true;
    $session['csrf'] = bin2hex(random_bytes(32));
    return jsonResult(200, sessionView($pdo, $session), true);
}

function logout(array &$session, string $csrfHeader): array
{
    if (!csrfOk($session, $csrfHeader)) {
        return jsonResult(403, ['error' => 'The form token did not match. Reload the page and try again.']);
    }
    $session['auth'] = false;
    $session['csrf'] = bin2hex(random_bytes(32));
    return jsonResult(200, [
        'authenticated' => false,
        'csrfToken' => $session['csrf'],
    ], true);
}

function requireWriter(PDO $pdo, array $session, string $csrfHeader): ?array
{
    if (!adminIsConfigured($pdo)) {
        return jsonResult(503, ['error' => 'Set ADMIN_PASSWORD in archive-api/.env and restart.']);
    }
    if (!isSignedIn($session)) {
        return jsonResult(401, ['error' => 'Sign in required.']);
    }
    if (!csrfOk($session, $csrfHeader)) {
        return jsonResult(403, ['error' => 'The form token did not match. Reload the page and try again.']);
    }
    return null;
}

function readFilters(array $query): array
{
    $q = plainText((string) ($query['q'] ?? ''));
    if (textLength($q) > 80) {
        return ['error' => 'Search text can be at most 80 characters.'];
    }
    $place = (string) ($query['place'] ?? '');
    $tag = (string) ($query['tag'] ?? '');
    if ($place !== '' && !ctype_digit($place)) {
        return ['error' => 'Place must be a number.'];
    }
    if ($tag !== '' && !ctype_digit($tag)) {
        return ['error' => 'Tag must be a number.'];
    }
    return ['q' => $q, 'place' => $place, 'tag' => $tag];
}

function patchPhoto(PDO $pdo, int $id, array $body): array
{
    $parsed = validatePhotoUpdate($pdo, $body);
    if (!$parsed['ok']) {
        return jsonResult(400, [
            'error' => 'Check the highlighted fields.',
            'fields' => $parsed['errors'],
        ]);
    }
    $saved = updatePhoto($pdo, $id, $parsed['title'], $parsed['alt'], $parsed['caption'], $parsed['tagIds']);
    if (!$saved) {
        return jsonResult(404, ['error' => 'No photo with that id.']);
    }
    $photo = getPhoto($pdo, $id);
    return jsonResult(200, ['photo' => $photo]);
}
