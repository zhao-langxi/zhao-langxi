<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

// Security headers and the explicit CORS allow-list.
// https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/X-Content-Type-Options
// https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
// wasm-unsafe-eval lets the self-hosted sql.js build compile WebAssembly
// when a Content-Security-Policy is set:
// https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Content-Security-Policy/script-src

function securityHeaders(): array
{
    return [
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'no-referrer',
        'X-Frame-Options' => 'DENY',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'Content-Security-Policy' => "default-src 'self'; img-src 'self'; style-src 'self'; script-src 'self' 'wasm-unsafe-eval'; connect-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
    ];
}

function allowedOrigins(): array
{
    $raw = envValue(
        'CORS_ORIGINS',
        'https://zhao-langxi.github.io,http://localhost:8000,http://127.0.0.1:8000'
    );
    $origins = [];
    foreach (explode(',', $raw) as $origin) {
        $origin = trim($origin);
        if ($origin !== '' && $origin !== '*') {
            $origins[] = $origin;
        }
    }
    return $origins;
}

function originIsAllowed(string $origin): bool
{
    return $origin !== '' && in_array($origin, allowedOrigins(), true);
}

function jsonResult(int $status, array $body, bool $regenerate = false): array
{
    return [
        'status' => $status,
        'body' => $body,
        'regenerate' => $regenerate,
    ];
}

function textLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    return strlen($value);
}

function plainText(string $value): string
{
    return trim(strip_tags($value));
}

// User input is bound with LIKE ? ESCAPE, never pasted into the SQL text.
// https://www.sqlite.org/lang_expr.html#the_like_glob_regexp_match_and_extract_operators
function likePattern(string $value): string
{
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    return '%' . $escaped . '%';
}

function altTextMissing(string $alt): bool
{
    $alt = trim($alt);
    if ($alt === '') {
        return true;
    }
    return stripos($alt, 'TODO') === 0;
}
