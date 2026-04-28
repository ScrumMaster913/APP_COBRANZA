<?php

declare(strict_types=1);

$status = $_GET['status'] ?? null;
$message = $_GET['message'] ?? null;

function h(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Registro de cobranza</title>
  <link rel="stylesheet" href="assets/app.css" />
</head>
<body>
  <div class="container">
    <div class="topbar">
      <div>
        <h1>Registro de cobranza</h1>
        <div class="small">Guardá datos para luego enviar WhatsApp desde tu restaurante.</div>
      </div>
      <div class="nav">
        <a href="list.php">Ver registros</a>
      </div>
    </div>

    <div class="panel">
      <div class="content">
        <?php if ($status === 'ok'): ?>
          <div class="alert ok"><b>Guardado.</b> <?= h($message ?: 'Registro creado correctamente.') ?></div>
        <?php elseif ($status === 'err'): ?>
          <div class="alert err"><b>Error.</b> <?= h($message ?: 'No se pudo guardar.') ?></div>
        <?php endif; ?>

        <form action="save.php" method="post" enctype="multipart/form-data" id="cobranzaForm">
          <div class="grid">
            <div>
              <label for="celular">Número de celular (con código país si aplica)</label>
              <input
                type="text"
                name="celular"
                id="celular"
                placeholder="Ej: 5491122334455"
                inputmode="tel"
                autocomplete="tel"
                required
              />
              <div class="hint">Tip: guardalo sin espacios (solo números). Luego lo convertimos a formato WhatsApp.</div>
            </div>

            <div>
              <label for="nombre">Nombre</label>
              <input
                type="text"
                name="nombre"
                id="nombre"
                placeholder="Ej: Juan Pérez"
                autocomplete="name"
                required
              />
            </div>
          </div>

          <div style="margin-top: 14px;">
            <label for="mensaje">Mensaje de cobranza</label>
            <textarea name="mensaje" id="mensaje" placeholder="Escribí el mensaje..." required></textarea>
          </div>

          <div style="margin-top: 14px;">
            <label>Imagen (podés subir o pegar desde el portapapeles)</label>
            <div class="dropzone" id="dropzone">
              <div class="row">
                <input type="file" name="imagen" id="imagen" accept="image/*" />
                <button class="btn" type="button" id="clearImage">Quitar imagen</button>
              </div>
              <div class="hint">
                - Pegá una captura con <span class="mono">Ctrl+V</span> aquí o en cualquier parte de la página.<br />
                - También podés arrastrar y soltar una imagen en este recuadro.
              </div>

              <div class="preview" id="preview" style="display:none;">
                <img id="previewImg" alt="Previsualización" />
                <div class="meta" id="previewMeta"></div>
              </div>
            </div>
          </div>

          <div class="row" style="margin-top: 16px; justify-content: space-between;">
            <div class="small">Al guardar, se crea un registro en tu base de datos.</div>
            <button class="btn primary" type="submit">Guardar</button>
          </div>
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

