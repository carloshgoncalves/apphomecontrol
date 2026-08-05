<?php

require_once __DIR__ . '/cDataBase.php';

class cDashboard
{
    public function saldoTotal(int $idUsuario): float
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            "SELECT COALESCE(SUM(saldo), 0) AS saldo_total
             FROM (
                SELECT c.id,
                    c.saldo_inicial + COALESCE(SUM(CASE
                        WHEN l.tipo = 'receita' THEN l.valor
                        WHEN l.tipo = 'despesa' THEN -l.valor
                        ELSE 0
                    END), 0) AS saldo
                FROM hc_conta c
                LEFT JOIN hc_lancamento l ON l.id_conta = c.id AND l.status = 'ativo'
                GROUP BY c.id
             ) saldos"
        );
        $stmt->execute();
        $row = $stmt->fetch();

        return (float)($row['saldo_total'] ?? 0);
    }
}
