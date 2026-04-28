<?php

declare(strict_types=1);

function h(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cleanPhone(string $raw): string
{
    $raw = trim($raw);
    $raw = preg_replace('/[^\d+]/', '', $raw) ?? '';
    return ltrim($raw, '+');
}

function safeText(string $v, int $maxLen): string
{
    $v = trim($v);
    if (mb_strlen($v) > $maxLen) {
        $v = mb_substr($v, 0, $maxLen);
    }
    return $v;
}

function digitsOnly(string $v): string
{
    return preg_replace('/\D+/', '', $v) ?? '';
}

function ensureSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function csrfToken(): string
{
    ensureSession();
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return (string) $_SESSION['_csrf'];
}

function csrfVerifyOrDie(): void
{
    ensureSession();
    $sent = (string) ($_POST['_csrf'] ?? '');
    $real = (string) ($_SESSION['_csrf'] ?? '');
    if ($sent === '' || $real === '' || !hash_equals($real, $sent)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "CSRF inválido. Recargá la página e intentá de nuevo.";
        exit;
    }
}

function publicUploadToDiskPath(?string $publicPath, array $config): ?string
{
    if (!$publicPath) return null;
    $publicBase = rtrim((string) ($config['uploads_public_path'] ?? 'uploads'), '/');
    $diskBase = (string) ($config['uploads_dir'] ?? (__DIR__ . '/../uploads'));

    // Solo permitir rutas dentro de uploads_public_path
    $p = ltrim($publicPath, '/');
    if (!str_starts_with($p, $publicBase . '/')) {
        return null;
    }

    $rel = substr($p, strlen($publicBase) + 1);
    $candidate = rtrim($diskBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel);
    $realBase = realpath($diskBase);
    $realFile = realpath($candidate);
    if ($realBase === false || $realFile === false) return null;
    if (!str_starts_with($realFile, $realBase)) return null;
    return $realFile;
}

