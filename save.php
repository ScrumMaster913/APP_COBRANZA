<?php

declare(strict_types=1);

function redirectWith(string $status, string $message): void
{
    $qs = http_build_query(['status' => $status, 'message' => $message]);
    header('Location: index.php?' . $qs);
    exit;
}

function cleanPhone(string $raw): string
{
    $raw = trim($raw);
    // Mantener dígitos y + (por si el usuario escribe +54...)
    $raw = preg_replace('/[^\d+]/', '', $raw) ?? '';
    // Si empieza con +, lo convertimos a solo números para WhatsApp "wa.me/<number>"
    $raw = ltrim($raw, '+');
    return $raw;
}

function safeText(string $v, int $maxLen): string
{
    $v = trim($v);
    if (mb_strlen($v) > $maxLen) {
        $v = mb_substr($v, 0, $maxLen);
    }
    return $v;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Método no permitido.";
    exit;
}

$celular = cleanPhone((string) ($_POST['celular'] ?? ''));
$nombre = safeText((string) ($_POST['nombre'] ?? ''), 120);
$mensaje = safeText((string) ($_POST['mensaje'] ?? ''), 5000);

if ($celular === '' || $nombre === '' || $mensaje === '') {
    redirectWith('err', 'Completá celular, nombre y mensaje.');
}

// Validación básica de celular (lo afinamos luego según país).
if (!preg_match('/^\d{8,20}$/', $celular)) {
    redirectWith('err', 'El celular debe tener entre 8 y 20 dígitos (sin espacios).');
}

$config = require __DIR__ . '/config/config.php';
$pdo = require __DIR__ . '/config/db.php';

$uploadsDir = $config['uploads_dir'];
$uploadsPublicPath = $config['uploads_public_path'];

if (!is_dir($uploadsDir)) {
    @mkdir($uploadsDir, 0775, true);
}

$imagenPath = null;
if (isset($_FILES['imagen']) && is_array($_FILES['imagen']) && ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $err = (int) ($_FILES['imagen']['error'] ?? UPLOAD_ERR_OK);
    if ($err !== UPLOAD_ERR_OK) {
        redirectWith('err', 'Error al subir la imagen.');
    }

    $tmp = (string) ($_FILES['imagen']['tmp_name'] ?? '');
    $size = (int) ($_FILES['imagen']['size'] ?? 0);
    $origName = (string) ($_FILES['imagen']['name'] ?? 'imagen');

    if ($size <= 0 || $size > 6 * 1024 * 1024) {
        redirectWith('err', 'La imagen debe pesar hasta 6MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
        redirectWith('err', 'Formato de imagen no permitido. Usá JPG/PNG/WebP/GIF.');
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => 'img',
    };

    $dateDir = date('Y-m');
    $targetDir = rtrim($uploadsDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $dateDir;
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0775, true);
    }

    $base = preg_replace('/[^\w\-\.]+/u', '-', pathinfo($origName, PATHINFO_FILENAME)) ?: 'imagen';
    $base = trim($base, '-');
    $filename = sprintf('%s-%s.%s', $base, bin2hex(random_bytes(6)), $ext);
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmp, $targetPath)) {
        redirectWith('err', 'No se pudo guardar la imagen en el servidor.');
    }

    $imagenPath = $uploadsPublicPath . '/' . $dateDir . '/' . $filename;
}

$stmt = $pdo->prepare('
    INSERT INTO cobranza_registros (celular, nombre, mensaje, imagen_path)
    VALUES (:celular, :nombre, :mensaje, :imagen_path)
');
$stmt->execute([
    ':celular' => $celular,
    ':nombre' => $nombre,
    ':mensaje' => $mensaje,
    ':imagen_path' => $imagenPath,
]);

redirectWith('ok', 'Listo. Ya podés verlo en "Ver registros".');

