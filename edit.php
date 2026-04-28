<?php

declare(strict_types=1);

require __DIR__ . '/lib/common.php';

$pdo = require __DIR__ . '/config/db.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo "ID inválido.";
    exit;
}

$stmt = $pdo->prepare('SELECT id, celular, nombre, mensaje, imagen_path, created_at FROM cobranza_registros WHERE id = :id');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo "Registro no encontrado.";
    exit;
}

$csrf = csrfToken();

?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Editar registro #<?= h((string) $row['id']) ?></title>
  <link rel="stylesheet" href="assets/app.css" />
</head>
<body>
  <div class="container">
    <div class="topbar">
      <div>
        <h1>Editar registro #<?= h((string) $row['id']) ?></h1>
        <div class="small">Creado: <?= h((string) $row['created_at']) ?></div>
      </div>
      <div class="nav">
        <a href="list.php">Volver</a>
      </div>
    </div>

    <div class="panel">
      <div class="content">
        <form action="update.php" method="post" enctype="multipart/form-data" id="editForm">
          <input type="hidden" name="_csrf" value="<?= h($csrf) ?>" />
          <input type="hidden" name="id" value="<?= h((string) $row['id']) ?>" />

          <div class="grid">
            <div>
              <label for="celular">Número de celular</label>
              <input type="text" name="celular" id="celular" required value="<?= h((string) $row['celular']) ?>" />
            </div>

            <div>
              <label for="nombre">Nombre</label>
              <input type="text" name="nombre" id="nombre" required value="<?= h((string) $row['nombre']) ?>" />
            </div>
          </div>

          <div style="margin-top: 14px;">
            <label for="mensaje">Mensaje</label>
            <textarea name="mensaje" id="mensaje" required><?= h((string) $row['mensaje']) ?></textarea>
          </div>

          <div style="margin-top: 14px;">
            <label>Imagen</label>
            <div class="dropzone" id="dropzone">
              <?php if (!empty($row['imagen_path'])): ?>
                <div class="row" style="justify-content: space-between;">
                  <div class="row">
                    <a href="<?= h((string) $row['imagen_path']) ?>" target="_blank" rel="noreferrer">
                      <img class="imgthumb" src="<?= h((string) $row['imagen_path']) ?>" alt="Imagen" />
                    </a>
                    <div class="small">Imagen actual</div>
                  </div>
                  <label class="row" style="gap:8px;">
                    <input type="checkbox" name="remove_image" value="1" />
                    <span class="small">Quitar imagen</span>
                  </label>
                </div>
              <?php else: ?>
                <div class="small">Sin imagen actualmente.</div>
              <?php endif; ?>

              <div class="row" style="margin-top: 10px;">
                <input type="file" name="imagen" id="imagen" accept="image/*" />
                <button class="btn" type="button" id="clearImage">Quitar nueva imagen</button>
              </div>
              <div class="hint">
                Pegá con <span class="mono">Ctrl+V</span> o arrastrá una imagen para reemplazarla.
              </div>

              <div class="preview" id="preview" style="display:none;">
                <img id="previewImg" alt="Previsualización" />
                <div class="meta" id="previewMeta"></div>
              </div>
            </div>
          </div>

          <div class="row" style="margin-top: 16px; justify-content: space-between;">
            <a class="btn" href="list.php">Cancelar</a>
            <button class="btn primary" type="submit">Guardar cambios</button>
          </div>
        </form>

        <form action="delete.php" method="post" onsubmit="return confirm('¿Eliminar este registro definitivamente?');" style="margin-top:12px;">
          <input type="hidden" name="_csrf" value="<?= h($csrf) ?>" />
          <input type="hidden" name="id" value="<?= h((string) $row['id']) ?>" />
          <button class="btn danger" type="submit">Eliminar registro</button>
        </form>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const input = document.getElementById('imagen');
      const dropzone = document.getElementById('dropzone');
      const preview = document.getElementById('preview');
      const previewImg = document.getElementById('previewImg');
      const previewMeta = document.getElementById('previewMeta');
      const clearBtn = document.getElementById('clearImage');

      function showPreview(file) {
        if (!file) return;
        preview.style.display = 'grid';
        previewMeta.textContent = `${file.name || 'imagen-pegada'} — ${Math.round(file.size / 1024)} KB`;
        const url = URL.createObjectURL(file);
        previewImg.src = url;
      }

      function clearImage() {
        input.value = '';
        preview.style.display = 'none';
        previewImg.src = '';
        previewMeta.textContent = '';
      }

      function setFileToInput(file) {
        const dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
        showPreview(file);
      }

      input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return clearImage();
        showPreview(file);
      });

      clearBtn.addEventListener('click', clearImage);

      dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
      });
      dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
      dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (!file) return;
        if (!file.type || !file.type.startsWith('image/')) return;
        setFileToInput(file);
      });

      function handlePaste(e) {
        const items = (e.clipboardData && e.clipboardData.items) ? e.clipboardData.items : [];
        for (const it of items) {
          if (it.kind === 'file') {
            const file = it.getAsFile();
            if (file && file.type && file.type.startsWith('image/')) {
              const pasted = new File([file], `pegada-${Date.now()}.png`, { type: file.type || 'image/png' });
              setFileToInput(pasted);
              return;
            }
          }
        }
      }

      window.addEventListener('paste', handlePaste);
      dropzone.addEventListener('paste', handlePaste);
    })();
  </script>
</body>
</html>

