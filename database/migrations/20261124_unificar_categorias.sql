CREATE TEMPORARY TABLE hc_categoria_fusao (
  id_duplicado INT(11) UNSIGNED NOT NULL,
  id_original INT(11) UNSIGNED NOT NULL,
  id_atual INT(11) UNSIGNED NOT NULL,
  PRIMARY KEY (id_duplicado),
  KEY hc_categoria_fusao_original_idx (id_original)
) ENGINE=InnoDB;

INSERT INTO hc_categoria_fusao (id_duplicado, id_original, id_atual)
SELECT categoria.id, grupo.id_original, grupo.id_atual
FROM hc_categoria categoria
INNER JOIN (
  SELECT tipo, nome, MIN(id) AS id_original, MAX(id) AS id_atual
  FROM hc_categoria
  GROUP BY tipo, nome
  HAVING COUNT(*) > 1
) grupo
  ON grupo.tipo = categoria.tipo
 AND grupo.nome = categoria.nome;

UPDATE hc_categoria original
INNER JOIN hc_categoria_fusao fusao
  ON fusao.id_original = original.id
 AND fusao.id_duplicado = fusao.id_atual
INNER JOIN hc_categoria atual ON atual.id = fusao.id_atual
SET original.nome = atual.nome,
    original.cor = atual.cor,
    original.icone = atual.icone,
    original.ativo = atual.ativo,
    original.atualizado_em = NOW()
WHERE original.id <> atual.id;

UPDATE hc_lancamento lancamento
INNER JOIN hc_categoria_fusao fusao ON fusao.id_duplicado = lancamento.id_categoria
SET lancamento.id_categoria = fusao.id_original
WHERE fusao.id_duplicado <> fusao.id_original;

UPDATE hc_extrato_item item
INNER JOIN hc_categoria_fusao fusao ON fusao.id_duplicado = item.id_categoria
SET item.id_categoria = fusao.id_original
WHERE fusao.id_duplicado <> fusao.id_original;

DELETE categoria
FROM hc_categoria categoria
INNER JOIN hc_categoria_fusao fusao ON fusao.id_duplicado = categoria.id
WHERE fusao.id_duplicado <> fusao.id_original;

ALTER TABLE hc_categoria
  DROP KEY hc_categoria_usuario_tipo_nome_unique,
  ADD UNIQUE KEY hc_categoria_tipo_nome_unique (tipo, nome);

DROP TEMPORARY TABLE hc_categoria_fusao;
