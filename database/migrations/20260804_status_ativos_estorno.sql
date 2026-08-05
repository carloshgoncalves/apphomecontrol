ALTER TABLE hc_lancamento
  MODIFY status ENUM('compensado','pendente','ativo','estornado') NOT NULL DEFAULT 'ativo';

UPDATE hc_lancamento SET status = 'ativo' WHERE status = 'compensado';

ALTER TABLE hc_lancamento
  MODIFY status ENUM('ativo','pendente','estornado') NOT NULL DEFAULT 'ativo';

ALTER TABLE hc_extrato_importacao
  MODIFY status ENUM('importado','processado','estornado') NOT NULL DEFAULT 'importado';

ALTER TABLE hc_extrato_item
  MODIFY status ENUM('pendente','validado','gerado','ativo','estornado') NOT NULL DEFAULT 'pendente';

UPDATE hc_extrato_item SET status = 'ativo' WHERE status = 'gerado';

ALTER TABLE hc_extrato_item
  MODIFY status ENUM('pendente','validado','ativo','estornado') NOT NULL DEFAULT 'pendente';
