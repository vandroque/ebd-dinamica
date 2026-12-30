-- Atualização do portal v1 para v1.1 (importação automática). Importe no phpMyAdmin.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS importacoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pacote_id VARCHAR(80) NOT NULL,
  licao_id INT UNSIGNED NULL,
  hash CHAR(64) NOT NULL DEFAULT '',
  importado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_pacote (pacote_id),
  CONSTRAINT fk_imp_licao FOREIGN KEY (licao_id) REFERENCES licoes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
