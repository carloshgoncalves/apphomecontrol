ALTER TABLE hc_extrato_item
  ADD impressao_semantica CHAR(64)
    CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL
    AFTER identificador_origem,
  ADD impressao_semantica_ativa CHAR(64)
    CHARACTER SET ascii COLLATE ascii_bin
    GENERATED ALWAYS AS (
      CASE
        WHEN status IN ('pendente','validado','ativo') THEN impressao_semantica
        ELSE NULL
      END
    ) STORED AFTER impressao_semantica,
  ADD UNIQUE KEY hc_extrato_item_impressao_semantica_ativa_unq
    (impressao_semantica_ativa);
