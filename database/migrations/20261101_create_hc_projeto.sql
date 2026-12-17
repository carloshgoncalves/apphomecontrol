CREATE TABLE IF NOT EXISTS hc_projeto (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT(11) UNSIGNED NOT NULL,
  id_responsavel INT(11) UNSIGNED NULL DEFAULT NULL,
  nome VARCHAR(150) NOT NULL,
  tempo_previsto VARCHAR(100) NOT NULL,
  ordem_prioridade INT(11) UNSIGNED NOT NULL DEFAULT 1,
  valor_previsto DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  data_criacao DATE NOT NULL,
  situacao ENUM('criada','em_andamento','planejar','orcamento','concluida') NOT NULL DEFAULT 'criada',
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY hc_projeto_prioridade_idx (ordem_prioridade, situacao),
  KEY hc_projeto_usuario_data_idx (id_usuario, data_criacao),
  KEY hc_projeto_responsavel_idx (id_responsavel),
  CONSTRAINT hc_projeto_usuario_fk FOREIGN KEY (id_usuario) REFERENCES hc_usuario(id) ON DELETE CASCADE,
  CONSTRAINT hc_projeto_responsavel_fk FOREIGN KEY (id_responsavel) REFERENCES hc_usuario(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
