CREATE TABLE IF NOT EXISTS cobranza_registros (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  celular VARCHAR(25) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  mensaje TEXT NOT NULL,
  imagen_path VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_celular (celular),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

