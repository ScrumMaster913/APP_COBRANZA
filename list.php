<?php

declare(strict_types=1);

require __DIR__ . '/lib/common.php';

$pdo = require __DIR__ . '/config/db.php';

$rows = [];
try {
    $stmt = $pdo->query('
        SELECT id, celular, nombre, mensaje, imagen_path, created_at
        FROM cobranza_registros
        ORDER BY id DESC
        LIMIT 200
    ');
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Error consultando la BD. Asegurate de importar `db/schema.sql`.\n\n";
    echo $e->getMessage();
    exit;
}

?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Registros guardados</title>
  <link rel="stylesheet" href="assets/app.css" />
</head>
<body>
  <div class="container">
    <div class="topbar">
      <div>
        <h1>Registros guardados</h1>
        <div class="small">Últimos 200 registros.</div>
      </div>
      <div class="nav">
        <a href="index.php">Nuevo registro</a>
      </div>
    </div>

    <div class="panel">
      <div class="content" style="overflow:auto;">
        <?php if (($_GET['status'] ?? null) === 'ok'): ?>
          <div class="alert ok"><b>OK.</b> <?= h((string) ($_GET['message'] ?? '')) ?></div>
        <?php elseif (($_GET['status'] ?? null) === 'err'): ?>
          <div class="alert err"><b>Error.</b> <?= h((string) ($_GET['message'] ?? '')) ?></div>
        <?php endif; ?>
        <?php if (count($rows) === 0): ?>
          <div class="alert">Todavía no hay registros. Volvé a <a class="btn" href="index.php">cargar uno</a>.</div>
        <?php else: ?>
          <?php $csrf = csrfToken(); ?>
          <table>
            <thead>
              <tr>
                <th class="nowrap">Fecha</th>
                <th>Cliente</th>
                <th>Mensaje</th>
                <th class="nowrap">Imagen</th>
                <th class="nowrap">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td class="nowrap">
                    <div class="small"><?= h((string) $r['created_at']) ?></div>
                    <div class="small mono">#<?= h((string) $r['id']) ?></div>
                  </td>
                  <td>
                    <div><b><?= h((string) $r['nombre']) ?></b></div>
                    <div class="small mono"><?= h((string) $r['celular']) ?></div>
                    <?php
                      $phone = digitsOnly((string) $r['celular']);
                      $text = (string) $r['mensaje'];
                      $waUrl = 'https://wa.me/' . $phone . '?text=' . rawurlencode($text);
                    ?>
                    <div class="row" style="margin-top:8px;">
                      <a class="btn primary" href="<?= h($waUrl) ?>" target="_blank" rel="noreferrer">Abrir WhatsApp con mensaje</a>
                      <button class="btn" type="button" data-copy="<?= h($text) ?>">Copiar mensaje</button>
                    </div>
                    <div class="hint">
                      WhatsApp Web/WhatsApp Desktop permiten abrir el chat con el texto precargado, pero por seguridad no se puede adjuntar la imagen automáticamente.
                    </div>
                  </td>
                  <td style="max-width: 520px;">
                    <div style="white-space: pre-wrap;"><?= h((string) $r['mensaje']) ?></div>
                  </td>
                  <td class="nowrap">
                    <?php if (!empty($r['imagen_path'])): ?>
                      <div class="row" style="gap:8px;">
                        <a href="<?= h((string) $r['imagen_path']) ?>" target="_blank" rel="noreferrer">
                          <img class="imgthumb" src="<?= h((string) $r['imagen_path']) ?>" alt="Imagen" />
                        </a>
                        <button class="btn" type="button" data-copy-image="<?= h((string) $r['imagen_path']) ?>">Copiar imagen</button>
                      </div>
                    <?php else: ?>
                      <span class="small">—</span>
                    <?php endif; ?>
                  </td>
                  <td class="nowrap">
                    <div class="row" style="gap:8px;">
                      <a class="btn" href="edit.php?id=<?= h((string) $r['id']) ?>">Editar</a>
                      <form action="delete.php" method="post" onsubmit="return confirm('¿Eliminar este registro?');">
                        <input type="hidden" name="_csrf" value="<?= h($csrf) ?>" />
                        <input type="hidden" name="id" value="<?= h((string) $r['id']) ?>" />
                        <button class="btn danger" type="submit">Eliminar</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script>
    (function () {
      async function copyText(text) {
        if (!text) return;
        try {
          await navigator.clipboard.writeText(text);
          return true;
        } catch (e) {
          const ta = document.createElement('textarea');
          ta.value = text;
          ta.setAttribute('readonly', '');
          ta.style.position = 'absolute';
          ta.style.left = '-9999px';
          document.body.appendChild(ta);
          ta.select();
          const ok = document.execCommand('copy');
          document.body.removeChild(ta);
          return ok;
        }
      }

      document.addEventListener('click', async (e) => {
        const btn = e.target && e.target.closest && e.target.closest('button[data-copy]');
        if (!btn) return;
        const text = btn.getAttribute('data-copy') || '';
        const ok = await copyText(text);
        const old = btn.textContent;
        btn.textContent = ok ? 'Copiado' : 'No se pudo copiar';
        setTimeout(() => btn.textContent = old, 1200);
      });

      async function copyImageFromUrl(url) {
        if (!url) return false;
        if (!navigator.clipboard || !window.ClipboardItem) return false;
        const res = await fetch(url, { cache: 'no-store' });
        if (!res.ok) return false;
        const blob = await res.blob();
        if (!blob.type || !blob.type.startsWith('image/')) return false;
        const item = new ClipboardItem({ [blob.type]: blob });
        await navigator.clipboard.write([item]);
        return true;
      }

      document.addEventListener('click', async (e) => {
        const btn = e.target && e.target.closest && e.target.closest('button[data-copy-image]');
        if (!btn) return;
        const url = btn.getAttribute('data-copy-image') || '';
        const old = btn.textContent;
        btn.textContent = 'Copiando...';
        try {
          const ok = await copyImageFromUrl(url);
          btn.textContent = ok ? 'Imagen copiada' : 'No se pudo copiar';
        } catch (err) {
          btn.textContent = 'No se pudo copiar';
        } finally {
          setTimeout(() => btn.textContent = old, 1400);
        }
      });
    })();
  </script>
</body>
</html>

