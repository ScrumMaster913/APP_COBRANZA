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
$row = $stmt->fetch();
if (!$row) {
    redirectList('err', 'Registro no encontrado.');
}

$pdo->prepare('DELETE FROM cobranza_registros WHERE id = :id')->execute([':id' => $id]);

$public = (string) ($row['imagen_path'] ?? '');
if ($public !== '') {
    $disk = publicUploadToDiskPath($public, $config);
    if ($disk && is_file($disk)) {
        @unlink($disk);
    }
}

redirectList('ok', 'Registro eliminado.');

