<?php

declare(strict_types=1);

require __DIR__ . '/lib/common.php';

function redirectList(string $status, string $message): void
{
    $qs = http_build_query(['status' => $status, 'message' => $message]);
    header('Location: list.php?' . $qs);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Método no permitido.";
    exit;
}

csrfVerifyOrDie();

$pdo = require __DIR__ . '/config/db.php';
$config = require __DIR__ . '/config/config.php';

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    redirectList('err', 'ID inválido.');
}

$stmt = $pdo->prepare('SELECT id, imagen_path FROM cobranza_registros WHERE id = :id');
$stmt->execute([':id' => $id]);
$current = $stmt->fetch();
if (!$current) {
    redirectList('err', 'Registro no encontrado.');
}

$celular = cleanPhone((string) ($_POST['celular'] ?? ''));
$nombre = safeText((string) ($_POST['nombre'] ?? ''), 120);
$mensaje = safeText((string) ($_POST['mensaje'] ?? ''), 5000);
$removeImage = ((string) ($_POST['remove_image'] ?? '')) === '1';

if ($celular === '' || $nombre === '' || $mensaje === '') {
    redirectList('err', 'Completá celular, nombre y mensaje.');
}
if (!preg_match('/^\d{8,20}$/', $celular)) {
    redirectList('err', 'El celular debe tener entre 8 y 20 dígitos (sin espacios).');
}

$uploadsDir = (string) ($config['uploads_dir'] ?? (__DIR__ . '/uploads'));
$uploadsPublicPath = (string) ($config['uploads_public_path'] ?? 'uploads');
if (!is_dir($uploadsDir)) {
    @mkdir($uploadsDir, 0775, true);
}

$newImagenPath = null;
$hasNewImage = isset($_FILES['imagen']) && is_array($_FILES['imagen']) && ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
if ($hasNewImage) {
    $err = (int) ($_FILES['imagen']['error'] ?? UPLOAD_ERR_OK);
    if ($err !== UPLOAD_ERR_OK) {
        redirectList('err', 'Error al subir la imagen.');
    }

    $tmp = (string) ($_FILES['imagen']['tmp_name'] ?? '');
    $size = (int) ($_FILES['imagen']['size'] ?? 0);
    $origName = (string) ($_FILES['imagen']['name'] ?? 'imagen');

    if ($size <= 0 || $size > 6 * 1024 * 1024) {
        redirectList('err', 'La imagen debe pesar hasta 6MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
        redirectList('err', 'Formato de imagen no permitido. Usá JPG/PNG/WebP/GIF.');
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
        redirectList('err', 'No se pudo guardar la imagen en el servidor.');
    }

    $newImagenPath = $uploadsPublicPath . '/' . $dateDir . '/' . $filename;
}

$finalImagenPath = (string) ($current['imagen_path'] ?? '');
if ($removeImage) {
    $finalImagenPath = '';
}
if ($newImagenPath !== null) {
    $finalImagenPath = $newImagenPath;
}
$finalImagenPath = $finalImagenPath === '' ? null : $finalImagenPath;

$stmt = $pdo->prepare('
    UPDATE cobranza_registros
    SET celular = :celular, nombre = :nombre, mensaje = :mensaje, imagen_path = :imagen_path
    WHERE id = :id
');
$stmt->execute([
    ':id' => $id,
    ':celular' => $celular,
    ':nombre' => $nombre,
    ':mensaje' => $mensaje,
    ':imagen_path' => $finalImagenPath,
]);

// Si se quitó o reemplazó imagen, borrar archivo anterior del disco (si existe y está dentro de uploads/).
$oldPublic = (string) ($current['imagen_path'] ?? '');
$replacedOrRemoved = $removeImage || ($newImagenPath !== null);
if ($replacedOrRemoved && $oldPublic !== '') {
    $disk = publicUploadToDiskPath($oldPublic, $config);
    if ($disk && is_file($disk)) {
        @unlink($disk);
    }
}

redirectList('ok', 'Registro actualizado.');

