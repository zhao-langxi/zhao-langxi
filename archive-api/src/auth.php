<?php
declare(strict_types=1);

// Sign-in token, password check, and a small rate limit.
// Token bytes: https://www.php.net/manual/en/function.random-bytes.php
// Compare tokens in constant time: https://www.php.net/manual/en/function.hash-equals.php
// Password check: https://www.php.net/manual/en/function.password-verify.php
// Session notes: https://www.php.net/manual/en/session.security.php
// The 15 minute window uses SQLite's datetime modifier:
// https://www.sqlite.org/lang_datefunc.html

const LOGIN_LIMIT = 5;

function csrfToken(array &$session): string
{
    if (!isset($session['csrf']) || !is_string($session['csrf']) || strlen($session['csrf']) < 32) {
        $session['csrf'] = bin2hex(random_bytes(32));
    }
    return $session['csrf'];
}

function csrfOk(array $session, string $header): bool
{
    $token = $session['csrf'] ?? '';
    if (!is_string($token) || $token === '' || $header === '') {
        return false;
    }
    return hash_equals($token, $header);
}

function isSignedIn(array $session): bool
{
    return ($session['auth'] ?? false) === true;
}

function failureCount(PDO $pdo, string $ip): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE ip = ? AND attempted_at >= datetime('now', '-15 minutes')"
    );
    $stmt->execute([$ip]);
    return (int) $stmt->fetchColumn();
}

function recordFailure(PDO $pdo, string $ip): void
{
    $stmt = $pdo->prepare('INSERT INTO login_attempts (ip) VALUES (?)');
    $stmt->execute([$ip]);
}

function clearFailures(PDO $pdo, string $ip): void
{
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?');
    $stmt->execute([$ip]);
}

function passwordMatches(PDO $pdo, string $password): bool
{
    $stmt = $pdo->query('SELECT password_hash FROM admin_auth WHERE id = 1');
    $row = $stmt->fetch();
    if ($row === false) {
        return false;
    }
    return password_verify($password, (string) $row['password_hash']);
}
