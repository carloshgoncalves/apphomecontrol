ALTER TABLE hc_lancamento
  MODIFY data_movimento DATETIME NOT NULL;

ALTER TABLE hc_extrato_item
  MODIFY data_movimento DATETIME NOT NULL;

UPDATE hc_extrato_item
SET data_movimento = STR_TO_DATE(
  CONCAT(
    YEAR(data_movimento), '-',
    SUBSTRING(detalhes, 4, 2), '-',
    SUBSTRING(detalhes, 1, 2), ' ',
    SUBSTRING(detalhes, 7, 5), ':00'
  ),
  '%Y-%m-%d %H:%i:%s'
)
WHERE TIME(data_movimento) = '00:00:00'
  AND detalhes REGEXP '^[0-3][0-9]/[0-1][0-9] [0-2][0-9]:[0-5][0-9]';

UPDATE hc_lancamento l
INNER JOIN hc_extrato_item i ON i.id_lancamento = l.id
SET l.data_movimento = i.data_movimento
WHERE TIME(l.data_movimento) = '00:00:00'
  AND TIME(i.data_movimento) <> '00:00:00';
