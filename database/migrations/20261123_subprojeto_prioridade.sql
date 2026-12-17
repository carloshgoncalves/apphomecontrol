ALTER TABLE hc_projeto_subprojeto
  ADD COLUMN ordem_prioridade INT(11) UNSIGNED NOT NULL DEFAULT 1 AFTER id_subprojeto,
  ADD KEY hc_projeto_subprojeto_prioridade_idx (id_projeto_pai, ordem_prioridade);
