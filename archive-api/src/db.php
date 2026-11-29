<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

// Opens SQLite through PDO and turns foreign keys on for this connection.
// SQLite leaves foreign keys off unless the connection asks.
// https://www.php.net/manual/en/pdo.connections.php
// https://www.sqlite.org/foreignkeys.html
// Prepared statements: https://www.php.net/manual/en/pdo.prepared-statements.php

function archiveDbPath(): string
{
    $fromEnv = envValue('ARCHIVE_DB');
    if ($fromEnv !== '') {
        return $fromEnv;
    }
    return dirname(__DIR__) . '/var/archive.db';
}

function connectArchive(?string $path = null): PDO
{
    $path = $path ?? archiveDbPath();
    migrateArchive($path);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 2000');
    ensureAdminHash($pdo);
    return $pdo;
}

function migrateArchive(string $path): void
{
    $dir = dirname($path);
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create the database folder.');
    }
    $fresh = !is_file($path);
    $sqlite = new SQLite3($path);
    $sqlite->enableExceptions(true);
    // sqlite3_exec runs every statement in the file, including the
    // semicolon inside the trigger body.
    $sqlite->exec('PRAGMA foreign_keys = ON');
    if ($fresh) {
        $root = repoRoot();
        $sqlite->exec(file_get_contents($root . '/data/schema.sql') ?: '');
        $sqlite->exec(file_get_contents($root . '/data/seed.sql') ?: '');
    }
    $sqlite->exec(file_get_contents(dirname(__DIR__) . '/sql/app.sql') ?: '');
    $sqlite->close();
}

function ensureAdminHash(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM admin_auth')->fetchColumn();
    if ($count > 0) {
        return;
    }
    $password = envValue('ADMIN_PASSWORD');
    if ($password === '') {
        return;
    }
    // PASSWORD_DEFAULT picks the current algorithm.
    // https://www.php.net/manual/en/function.password-hash.php
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO admin_auth (id, password_hash) VALUES (1, ?)');
    $stmt->execute([$hash]);
}

function adminIsConfigured(PDO $pdo): bool
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM admin_auth')->fetchColumn();
    return $count === 1;
}
