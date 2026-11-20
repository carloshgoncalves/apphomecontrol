CREATE TABLE IF NOT EXISTS hc_projeto_anexo (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_projeto INT(11) UNSIGNED NOT NULL,
  nome_original VARCHAR(255) NOT NULL,
  nome_arquivo VARCHAR(255) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  extensao VARCHAR(20) NOT NULL,
  tamanho INT(11) UNSIGNED NOT NULL,
  criado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY hc_projeto_anexo_projeto_idx (id_projeto),
  CONSTRAINT hc_projeto_anexo_projeto_fk FOREIGN KEY (id_projeto) REFERENCES hc_projeto(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hc_projeto_subprojeto (
  id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  id_projeto_pai INT(11) UNSIGNED NOT NULL,
  id_subprojeto INT(11) UNSIGNED NOT NULL,
  status_dependencia ENUM('planejada','aguardando','liberada','bloqueada','concluida') NOT NULL DEFAULT 'planejada',
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY hc_projeto_subprojeto_unq (id_projeto_pai, id_subprojeto),
  KEY hc_projeto_subprojeto_filho_idx (id_subprojeto),
  KEY hc_projeto_subprojeto_status_idx (status_dependencia),
  CONSTRAINT hc_projeto_subprojeto_pai_fk FOREIGN KEY (id_projeto_pai) REFERENCES hc_projeto(id) ON DELETE CASCADE,
  CONSTRAINT hc_projeto_subprojeto_filho_fk FOREIGN KEY (id_subprojeto) REFERENCES hc_projeto(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
