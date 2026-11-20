ALTER TABLE hc_extrato_importacao
  ADD arquivo_hash_ativo CHAR(64)
    GENERATED ALWAYS AS (
      CASE
        WHEN status IN ('importado','processado') THEN arquivo_hash
        ELSE NULL
      END
    ) STORED AFTER arquivo_hash,
  ADD UNIQUE KEY hc_extrato_importacao_usuario_hash_ativo_unq (id_usuario, arquivo_hash_ativo);
