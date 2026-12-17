ALTER TABLE hc_usuario
  ADD nome VARCHAR(150) NULL AFTER id;

UPDATE hc_usuario
SET nome = CASE
  WHEN usuario = 'administrador' THEN 'Administrador'
  ELSE usuario
END
WHERE nome IS NULL OR TRIM(nome) = '';

ALTER TABLE hc_usuario
  MODIFY nome VARCHAR(150) NOT NULL;

ALTER TABLE hc_projeto
  ADD id_responsavel INT(11) UNSIGNED NULL DEFAULT NULL AFTER id_usuario;

UPDATE hc_projeto
SET id_responsavel = id_usuario
WHERE id_responsavel IS NULL;

ALTER TABLE hc_projeto
  ADD KEY hc_projeto_responsavel_idx (id_responsavel),
  ADD CONSTRAINT hc_projeto_responsavel_fk
    FOREIGN KEY (id_responsavel) REFERENCES hc_usuario(id) ON DELETE SET NULL;
