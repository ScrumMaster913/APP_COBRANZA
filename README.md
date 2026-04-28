## APP_ENVIO_DEUDA

Proyecto PHP (XAMPP) para **guardar** datos de cobranza (celular, nombre, mensaje e imagen) en **MySQL** y archivos en `uploads/`.

### Requisitos
- XAMPP con Apache + MySQL
- PHP 8+ recomendado

### Instalación
1) Crea la base de datos (por ejemplo): `app_envio_deuda`
2) Importa `db/schema.sql` en phpMyAdmin.
3) Edita credenciales en `config/config.php`.
4) Abre:
- Formulario: `http://localhost/APP_ENVIO_DEUDA/`
- Lista: `http://localhost/APP_ENVIO_DEUDA/list.php`

### Notas
- La imagen se guarda en `uploads/` y la ruta queda registrada en la BD.
- Más adelante podés usar estos registros para enviar por WhatsApp (API o WhatsApp Web automation).
