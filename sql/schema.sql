-- EBD Dinâmica · Portal de estudos · estrutura do banco (MySQL 5.7+ / MariaDB 10.3+)
-- Importar pelo phpMyAdmin: selecione o banco > Importar > este arquivo.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  papel ENUM('membro','admin') NOT NULL DEFAULT 'membro',
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ultimo_login DATETIME NULL,
  UNIQUE KEY uk_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assinaturas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  mp_preapproval_id VARCHAR(80) NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pendente',
  valor DECIMAL(10,2) NOT NULL DEFAULT 0,
  proximo_pagamento DATETIME NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_preapproval (mp_preapproval_id),
  KEY idx_usuario (usuario_id),
  CONSTRAINT fk_ass_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS licoes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  faixa ENUM('adultos','jovens','adolescentes') NOT NULL,
  trimestre VARCHAR(20) NOT NULL,
  numero SMALLINT UNSIGNED NOT NULL,
  titulo VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL,
  data_aula DATE NULL,
  texto_biblico VARCHAR(200) NOT NULL DEFAULT '',
  resumo TEXT NOT NULL,
  previa_md MEDIUMTEXT NOT NULL,
  conteudo_md MEDIUMTEXT NOT NULL,
  status ENUM('rascunho','publicado') NOT NULL DEFAULT 'rascunho',
  publicar_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uk_slug (slug),
  KEY idx_publicacao (status, publicar_em),
  KEY idx_faixa (faixa, data_aula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS arquivos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  licao_id INT UNSIGNED NOT NULL,
  tipo ENUM('pptx','pdf') NOT NULL,
  nome_original VARCHAR(255) NOT NULL,
  nome_armazenado VARCHAR(80) NOT NULL,
  tamanho INT UNSIGNED NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_licao (licao_id),
  CONSTRAINT fk_arq_licao FOREIGN KEY (licao_id) REFERENCES licoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS downloads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  arquivo_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_arquivo (arquivo_id),
  KEY idx_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS redefinicoes_senha (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_token (token_hash),
  CONSTRAINT fk_red_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_tentativas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  chave CHAR(64) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_chave (chave, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS webhook_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  recebido_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tipo VARCHAR(60) NOT NULL DEFAULT '',
  dados_id VARCHAR(80) NOT NULL DEFAULT '',
  ok TINYINT(1) NOT NULL DEFAULT 0,
  detalhe VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
