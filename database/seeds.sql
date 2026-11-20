INSERT INTO hc_usuario (nome, usuario, senha, criado_em, atualizado_em)
VALUES (
  'Administrador',
  'administrador',
  '$2y$10$S4pkR.zZO8B.fd3VCbr5ku99qzZi8fiMe51TrZrnYpDGtLYlBaZjG',
  NOW(),
  NOW()
)
ON DUPLICATE KEY UPDATE nome = VALUES(nome), senha = VALUES(senha), atualizado_em = NOW();

SET @id_usuario := (SELECT id FROM hc_usuario WHERE usuario = 'administrador' LIMIT 1);

INSERT INTO hc_categoria (id_usuario, tipo, nome, cor, icone, ativo, criado_em, atualizado_em) VALUES
(@id_usuario, 'receita', 'Salario', '#28786b', 'briefcase', 1, NOW(), NOW()),
(@id_usuario, 'receita', 'Renda extra', '#2f855a', 'plus', 1, NOW(), NOW()),
(@id_usuario, 'receita', 'Reembolso', '#3b82a0', 'rotate', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Moradia', '#8b5e3c', 'home', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Alimentacao', '#d97745', 'food', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Transporte', '#3b82a0', 'car', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Saude', '#b4535a', 'heart', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Educacao', '#6d5cae', 'book', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Lazer', '#b7791f', 'party', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Assinaturas', '#64748b', 'repeat', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Impostos', '#9a5d51', 'bank', 1, NOW(), NOW()),
(@id_usuario, 'despesa', 'Outros', '#6b7280', 'tag', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE cor = VALUES(cor), icone = VALUES(icone), ativo = VALUES(ativo), atualizado_em = NOW();
