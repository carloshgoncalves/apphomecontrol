CREATE TABLE IF NOT EXISTS hc_operacao_financeira (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) UNSIGNED NOT NULL,
  natureza ENUM('receita','despesa','transferencia','aplicacao','resgate','emprestimo','pagamento_emprestimo','compra_cartao','pagamento_fatura','ajuste','estorno') NOT NULL,
  descricao VARCHAR(255) NOT NULL,
  data_operacao DATETIME NOT NULL,
  id_operacao_origem INT(11) UNSIGNED NULL DEFAULT NULL,
  status ENUM('pendente','ativo','estornado') NOT NULL DEFAULT 'ativo',
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY hc_operacao_usuario_data_idx (id_usuario, data_operacao),
  KEY hc_operacao_origem_idx (id_operacao_origem),
  CONSTRAINT hc_operacao_usuario_fk FOREIGN KEY (id_usuario) REFERENCES hc_usuario(id) ON DELETE CASCADE,
  CONSTRAINT hc_operacao_origem_fk FOREIGN KEY (id_operacao_origem) REFERENCES hc_operacao_financeira(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE hc_conta
  MODIFY tipo ENUM('corrente','poupanca','carteira','investimento','cartao_credito','emprestimo','outro') NOT NULL DEFAULT 'corrente';

ALTER TABLE hc_lancamento
  ADD id_operacao INT(11) UNSIGNED NULL DEFAULT NULL AFTER id_categoria,
  ADD impacta_resultado TINYINT(1) NOT NULL DEFAULT 1 AFTER tipo,
  ADD papel VARCHAR(30) NULL DEFAULT NULL AFTER impacta_resultado,
  ADD KEY hc_lancamento_operacao_idx (id_operacao),
  ADD CONSTRAINT hc_lancamento_operacao_fk FOREIGN KEY (id_operacao) REFERENCES hc_operacao_financeira(id) ON DELETE RESTRICT;

ALTER TABLE hc_extrato_importacao
  ADD tipo_documento ENUM('extrato','fatura') NOT NULL DEFAULT 'extrato' AFTER layout_codigo;

CREATE TABLE IF NOT EXISTS hc_fatura (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) UNSIGNED NOT NULL,
  id_conta_cartao INT(11) UNSIGNED NOT NULL,
  id_importacao INT(11) UNSIGNED NULL DEFAULT NULL,
  competencia CHAR(7) NOT NULL,
  data_fechamento DATE NOT NULL,
  data_vencimento DATE NOT NULL,
  valor_total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  status ENUM('aberta','fechada','paga','estornada') NOT NULL DEFAULT 'aberta',
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY hc_fatura_importacao_unique (id_importacao),
  KEY hc_fatura_conta_competencia_idx (id_conta_cartao, competencia),
  KEY hc_fatura_usuario_status_idx (id_usuario, status),
  CONSTRAINT hc_fatura_usuario_fk FOREIGN KEY (id_usuario) REFERENCES hc_usuario(id) ON DELETE CASCADE,
  CONSTRAINT hc_fatura_conta_fk FOREIGN KEY (id_conta_cartao) REFERENCES hc_conta(id) ON DELETE RESTRICT,
  CONSTRAINT hc_fatura_importacao_fk FOREIGN KEY (id_importacao) REFERENCES hc_extrato_importacao(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE hc_extrato_item
  ADD id_fatura INT(11) UNSIGNED NULL DEFAULT NULL AFTER id_lancamento,
  ADD estabelecimento VARCHAR(180) NULL DEFAULT NULL AFTER identificador_origem,
  ADD parcela_atual INT(11) UNSIGNED NULL DEFAULT NULL AFTER estabelecimento,
  ADD parcela_total INT(11) UNSIGNED NULL DEFAULT NULL AFTER parcela_atual,
  ADD KEY hc_extrato_item_fatura_idx (id_fatura),
  ADD CONSTRAINT hc_extrato_item_fatura_fk FOREIGN KEY (id_fatura) REFERENCES hc_fatura(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS hc_fatura_pagamento (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_fatura INT(11) UNSIGNED NOT NULL,
  id_operacao INT(11) UNSIGNED NOT NULL,
  valor DECIMAL(15,2) NOT NULL,
  criado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY hc_fatura_pagamento_unique (id_fatura, id_operacao),
  KEY hc_fatura_pagamento_operacao_idx (id_operacao),
  CONSTRAINT hc_fatura_pagamento_fatura_fk FOREIGN KEY (id_fatura) REFERENCES hc_fatura(id) ON DELETE CASCADE,
  CONSTRAINT hc_fatura_pagamento_operacao_fk FOREIGN KEY (id_operacao) REFERENCES hc_operacao_financeira(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
