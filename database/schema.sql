CREATE TABLE IF NOT EXISTS hc_usuario (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario VARCHAR(80) NOT NULL,
  senha VARCHAR(255) NOT NULL,
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY hc_usuario_usuario_unique (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hc_banco (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) UNSIGNED NOT NULL,
  nome VARCHAR(120) NOT NULL,
  codigo VARCHAR(20) NULL DEFAULT NULL,
  cor VARCHAR(7) NOT NULL DEFAULT '#28786b',
  site VARCHAR(255) NULL DEFAULT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY hc_banco_usuario_ativo_idx (id_usuario, ativo),
  CONSTRAINT hc_banco_usuario_fk FOREIGN KEY (id_usuario) REFERENCES hc_usuario(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hc_conta (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) UNSIGNED NOT NULL,
  id_banco INT(11) UNSIGNED NOT NULL,
  nome VARCHAR(120) NOT NULL,
  tipo ENUM('corrente','poupanca','carteira','investimento','outro') NOT NULL DEFAULT 'corrente',
  agencia VARCHAR(30) NOT NULL,
  numero VARCHAR(80) NULL DEFAULT NULL,
  saldo_inicial DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  cor VARCHAR(7) NOT NULL DEFAULT '#28786b',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY hc_conta_usuario_ativo_idx (id_usuario, ativo),
  KEY hc_conta_banco_idx (id_banco),
  CONSTRAINT hc_conta_usuario_fk FOREIGN KEY (id_usuario) REFERENCES hc_usuario(id) ON DELETE CASCADE,
  CONSTRAINT hc_conta_banco_fk FOREIGN KEY (id_banco) REFERENCES hc_banco(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hc_categoria (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) UNSIGNED NOT NULL,
  tipo ENUM('receita','despesa') NOT NULL,
  nome VARCHAR(100) NOT NULL,
  cor VARCHAR(7) NOT NULL DEFAULT '#6b7280',
  icone VARCHAR(50) NOT NULL DEFAULT 'tag',
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY hc_categoria_usuario_tipo_nome_unique (id_usuario, tipo, nome),
  KEY hc_categoria_usuario_ativo_idx (id_usuario, ativo),
  CONSTRAINT hc_categoria_usuario_fk FOREIGN KEY (id_usuario) REFERENCES hc_usuario(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hc_lancamento (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) UNSIGNED NOT NULL,
  id_conta INT(11) UNSIGNED NOT NULL,
  id_categoria INT(11) UNSIGNED NULL DEFAULT NULL,
  data_movimento DATE NOT NULL,
  descricao VARCHAR(255) NOT NULL,
  tipo ENUM('receita','despesa') NOT NULL,
  valor DECIMAL(15,2) NOT NULL,
  status ENUM('ativo','pendente','estornado') NOT NULL DEFAULT 'ativo',
  observacao TEXT NULL,
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY hc_lancamento_usuario_data_idx (id_usuario, data_movimento),
  KEY hc_lancamento_conta_data_idx (id_conta, data_movimento),
  KEY hc_lancamento_categoria_idx (id_categoria),
  CONSTRAINT hc_lancamento_usuario_fk FOREIGN KEY (id_usuario) REFERENCES hc_usuario(id) ON DELETE CASCADE,
  CONSTRAINT hc_lancamento_conta_fk FOREIGN KEY (id_conta) REFERENCES hc_conta(id) ON DELETE CASCADE,
  CONSTRAINT hc_lancamento_categoria_fk FOREIGN KEY (id_categoria) REFERENCES hc_categoria(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hc_extrato_importacao (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) UNSIGNED NOT NULL,
  id_banco INT(11) UNSIGNED NOT NULL,
  id_conta INT(11) UNSIGNED NOT NULL,
  layout_codigo VARCHAR(80) NOT NULL,
  data_extrato DATE NOT NULL,
  periodo CHAR(7) NOT NULL,
  arquivo_nome VARCHAR(255) NOT NULL,
  arquivo_hash CHAR(64) NOT NULL,
  total_itens INT(11) UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('importado','processado','estornado') NOT NULL DEFAULT 'importado',
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY hc_extrato_importacao_usuario_periodo_idx (id_usuario, periodo),
  KEY hc_extrato_importacao_conta_idx (id_conta),
  CONSTRAINT hc_extrato_importacao_usuario_fk FOREIGN KEY (id_usuario) REFERENCES hc_usuario(id) ON DELETE CASCADE,
  CONSTRAINT hc_extrato_importacao_banco_fk FOREIGN KEY (id_banco) REFERENCES hc_banco(id) ON DELETE RESTRICT,
  CONSTRAINT hc_extrato_importacao_conta_fk FOREIGN KEY (id_conta) REFERENCES hc_conta(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hc_extrato_item (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_importacao INT(11) UNSIGNED NOT NULL,
  id_categoria INT(11) UNSIGNED NULL DEFAULT NULL,
  id_lancamento INT(11) UNSIGNED NULL DEFAULT NULL,
  linha_origem INT(11) UNSIGNED NOT NULL,
  data_movimento DATE NOT NULL,
  descricao VARCHAR(255) NOT NULL,
  detalhes TEXT NULL,
  documento VARCHAR(120) NULL DEFAULT NULL,
  valor DECIMAL(15,2) NOT NULL,
  tipo ENUM('receita','despesa') NOT NULL,
  status ENUM('pendente','validado','ativo','estornado') NOT NULL DEFAULT 'pendente',
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY hc_extrato_item_importacao_linha_unique (id_importacao, linha_origem),
  UNIQUE KEY hc_extrato_item_lancamento_unique (id_lancamento),
  KEY hc_extrato_item_importacao_status_idx (id_importacao, status),
  CONSTRAINT hc_extrato_item_importacao_fk FOREIGN KEY (id_importacao) REFERENCES hc_extrato_importacao(id) ON DELETE CASCADE,
  CONSTRAINT hc_extrato_item_categoria_fk FOREIGN KEY (id_categoria) REFERENCES hc_categoria(id) ON DELETE SET NULL,
  CONSTRAINT hc_extrato_item_lancamento_fk FOREIGN KEY (id_lancamento) REFERENCES hc_lancamento(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
