ALTER TABLE hc_extrato_item
  ADD identificador_origem VARCHAR(255)
    CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL
    AFTER linha_origem,
  ADD UNIQUE KEY hc_extrato_item_importacao_identificador_unique
    (id_importacao, identificador_origem);
