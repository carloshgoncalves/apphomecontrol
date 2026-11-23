<?php

require_once __DIR__ . '/cDataBase.php';
require_once __DIR__ . '/cLancamento.php';

class cOperacaoFinanceira
{
    private ?int $id = null;
    private ?int $idUsuario = null;
    private string $natureza = 'despesa';
    private string $descricao = '';
    private ?string $dataOperacao = null;
    private ?int $idOperacaoOrigem = null;
    private string $status = 'ativo';

    public function __construct(?int $id = null, ?int $idUsuario = null)
    {
        if ($id && $idUsuario) {
            $this->initById($id, $idUsuario);
        }
    }

    public function initById(int $id, ?int $idUsuario = null): void
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT * FROM hc_operacao_financeira WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        if ($row = $stmt->fetch()) {
            $this->id = (int)$row['id'];
            $this->idUsuario = (int)$row['id_usuario'];
            $this->natureza = $row['natureza'];
            $this->descricao = $row['descricao'];
            $this->dataOperacao = $row['data_operacao'];
            $this->idOperacaoOrigem = $row['id_operacao_origem'] !== null ? (int)$row['id_operacao_origem'] : null;
            $this->status = $row['status'];
        }
    }

    public function save(): bool
    {
        return $this->id ? $this->update() : $this->insert();
    }

    private function insert(): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO hc_operacao_financeira (id_usuario, natureza, descricao, data_operacao, id_operacao_origem, status, criado_em, atualizado_em)
             VALUES (:id_usuario, :natureza, :descricao, :data_operacao, :id_operacao_origem, :status, NOW(), NOW())'
        );
        $ok = $stmt->execute($this->toArray());
        if ($ok) {
            $this->id = (int)$db->lastInsertId();
        }
        return $ok;
    }

    private function update(): bool
    {
        if (!$this->id || !$this->idUsuario) return false;
        $data = $this->toArray();
        unset($data['id_usuario']);
        $data['id'] = $this->id;
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'UPDATE hc_operacao_financeira
             SET natureza = :natureza, descricao = :descricao, data_operacao = :data_operacao,
                 id_operacao_origem = :id_operacao_origem, status = :status, atualizado_em = NOW()
             WHERE id = :id'
        );
        return $stmt->execute($data);
    }

    public function delete(): bool
    {
        if (!$this->id || !$this->idUsuario) return false;
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'DELETE o FROM hc_operacao_financeira o
             WHERE o.id = :id
               AND NOT EXISTS (SELECT 1 FROM hc_lancamento l WHERE l.id_operacao = o.id)'
        );
        $stmt->execute(['id' => $this->id]);
        return $stmt->rowCount() === 1;
    }

    private function toArray(): array
    {
        return [
            'id_usuario' => $this->idUsuario,
            'natureza' => $this->natureza,
            'descricao' => $this->descricao,
            'data_operacao' => $this->dataOperacao,
            'id_operacao_origem' => $this->idOperacaoOrigem,
            'status' => $this->status,
        ];
    }

    public function listar(int $idUsuario): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT o.*,
                COUNT(l.id) AS total_lancamentos,
                GROUP_CONCAT(CONCAT(c.nome, ": ", IF(l.tipo = "receita", "+", "-"), FORMAT(l.valor, 2, "pt_BR")) ORDER BY l.id SEPARATOR " | ") AS movimentos
             FROM hc_operacao_financeira o
             LEFT JOIN hc_lancamento l ON l.id_operacao = o.id
             LEFT JOIN hc_conta c ON c.id = l.id_conta
             GROUP BY o.id
             ORDER BY o.data_operacao DESC, o.id DESC
             LIMIT 300'
        );
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function listarSugestoes(int $idUsuario): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT d.id AS id_debito, d.data_movimento AS data_debito, d.descricao AS descricao_debito,
                    cd.nome AS conta_debito, r.id AS id_credito, r.data_movimento AS data_credito,
                    r.descricao AS descricao_credito, cr.nome AS conta_credito, d.valor
             FROM hc_lancamento d
             INNER JOIN hc_lancamento r ON r.tipo = "receita" AND r.status = "ativo" AND r.id_operacao IS NULL
                AND r.valor = d.valor AND r.id_conta <> d.id_conta
                AND ABS(TIMESTAMPDIFF(HOUR, d.data_movimento, r.data_movimento)) <= 72
             INNER JOIN hc_conta cd ON cd.id = d.id_conta
             INNER JOIN hc_conta cr ON cr.id = r.id_conta
             WHERE d.tipo = "despesa" AND d.status = "ativo" AND d.id_operacao IS NULL
             ORDER BY GREATEST(d.data_movimento, r.data_movimento) DESC
             LIMIT 50'
        );
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function listarLancamentosSemOperacao(int $idUsuario): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT l.id, l.data_movimento, l.descricao, l.tipo, l.valor, c.nome AS conta_nome
             FROM hc_lancamento l
             INNER JOIN hc_conta c ON c.id = l.id_conta
             WHERE l.status = "ativo" AND l.id_operacao IS NULL
             ORDER BY l.data_movimento DESC, l.id DESC LIMIT 300'
        );
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function createIncomeExpense(int $idUsuario, string $natureza, int $idConta, ?int $idCategoria, string $data, string $descricao, float $valor, string $status = 'ativo'): int
    {
        if (!in_array($natureza, ['receita', 'despesa', 'ajuste'], true)) throw new InvalidArgumentException('Natureza invalida.');
        $tipo = $natureza === 'receita' ? 'receita' : 'despesa';
        $this->validateCategory($idUsuario, $idCategoria, $tipo);
        return $this->createWithMovements($idUsuario, $natureza, $data, $descricao, [[
            'id_conta' => $idConta, 'id_categoria' => $idCategoria, 'tipo' => $tipo,
            'valor' => $valor, 'impacta_resultado' => 1, 'papel' => 'principal', 'status' => $status,
        ]]);
    }

    public function createAdjustment(int $idUsuario, int $idConta, string $tipo, string $data, string $descricao, float $valor): int
    {
        if (!in_array($tipo, ['receita', 'despesa'], true)) throw new InvalidArgumentException('Direcao do ajuste invalida.');
        return $this->createWithMovements($idUsuario, 'ajuste', $data, $descricao, [[
            'id_conta' => $idConta, 'tipo' => $tipo, 'valor' => $valor,
            'impacta_resultado' => 1, 'papel' => 'ajuste',
        ]]);
    }

    public function createTransfer(int $idUsuario, int $idContaOrigem, int $idContaDestino, string $data, string $descricao, float $valor): int
    {
        return $this->createPair($idUsuario, 'transferencia', $idContaOrigem, $idContaDestino, $data, $descricao, $valor);
    }

    public function createInvestment(int $idUsuario, int $idContaOrigem, int $idContaInvestimento, string $data, string $descricao, float $valor): int
    {
        $contas = $this->getAccounts($idUsuario, [$idContaOrigem, $idContaInvestimento]);
        if (($contas[$idContaInvestimento]['tipo'] ?? '') !== 'investimento') throw new RuntimeException('A conta de destino deve ser de investimento.');
        return $this->createPair($idUsuario, 'aplicacao', $idContaOrigem, $idContaInvestimento, $data, $descricao, $valor);
    }

    public function createRedemption(int $idUsuario, int $idContaInvestimento, int $idContaDestino, string $data, string $descricao, float $valor): int
    {
        $contas = $this->getAccounts($idUsuario, [$idContaInvestimento, $idContaDestino]);
        if (($contas[$idContaInvestimento]['tipo'] ?? '') !== 'investimento') throw new RuntimeException('A conta de origem deve ser de investimento.');
        return $this->createPair($idUsuario, 'resgate', $idContaInvestimento, $idContaDestino, $data, $descricao, $valor);
    }

    public function createLoan(int $idUsuario, int $idContaEmprestimo, int $idContaDestino, string $data, string $descricao, float $valor): int
    {
        $contas = $this->getAccounts($idUsuario, [$idContaEmprestimo, $idContaDestino]);
        if (($contas[$idContaEmprestimo]['tipo'] ?? '') !== 'emprestimo') throw new RuntimeException('Selecione uma conta do tipo emprestimo.');
        return $this->createWithMovements($idUsuario, 'emprestimo', $data, $descricao, [
            ['id_conta' => $idContaEmprestimo, 'tipo' => 'despesa', 'valor' => $valor, 'impacta_resultado' => 0, 'papel' => 'divida'],
            ['id_conta' => $idContaDestino, 'tipo' => 'receita', 'valor' => $valor, 'impacta_resultado' => 0, 'papel' => 'destino'],
        ]);
    }

    public function createLoanPayment(int $idUsuario, int $idContaOrigem, int $idContaEmprestimo, string $data, string $descricao, float $principal, float $juros, ?int $idCategoriaJuros): int
    {
        $contas = $this->getAccounts($idUsuario, [$idContaOrigem, $idContaEmprestimo]);
        if (($contas[$idContaEmprestimo]['tipo'] ?? '') !== 'emprestimo') throw new RuntimeException('Selecione uma conta do tipo emprestimo.');
        $movimentos = [
            ['id_conta' => $idContaOrigem, 'tipo' => 'despesa', 'valor' => $principal, 'impacta_resultado' => 0, 'papel' => 'principal'],
            ['id_conta' => $idContaEmprestimo, 'tipo' => 'receita', 'valor' => $principal, 'impacta_resultado' => 0, 'papel' => 'amortizacao'],
        ];
        if ($juros > 0) {
            $this->validateCategory($idUsuario, $idCategoriaJuros, 'despesa');
            $movimentos[] = ['id_conta' => $idContaOrigem, 'id_categoria' => $idCategoriaJuros, 'tipo' => 'despesa', 'valor' => $juros, 'impacta_resultado' => 1, 'papel' => 'juros'];
        }
        return $this->createWithMovements($idUsuario, 'pagamento_emprestimo', $data, $descricao, $movimentos);
    }

    public function createCardPurchase(int $idUsuario, int $idContaCartao, ?int $idCategoria, string $data, string $descricao, float $valor): int
    {
        return $this->createCardInvoiceItem($idUsuario, $idContaCartao, $idCategoria, 'despesa', $data, $descricao, $valor);
    }

    public function createCardInvoiceItem(int $idUsuario, int $idContaCartao, ?int $idCategoria, string $tipo, string $data, string $descricao, float $valor): int
    {
        $contas = $this->getAccounts($idUsuario, [$idContaCartao]);
        if (($contas[$idContaCartao]['tipo'] ?? '') !== 'cartao_credito') throw new RuntimeException('Selecione uma conta do tipo cartao de credito.');
        if (!in_array($tipo, ['receita', 'despesa'], true)) throw new RuntimeException('Direcao invalida para item de fatura.');
        $this->validateCategory($idUsuario, $idCategoria, $tipo);
        return $this->createWithMovements($idUsuario, 'compra_cartao', $data, $descricao, [[
            'id_conta' => $idContaCartao, 'id_categoria' => $idCategoria, 'tipo' => $tipo,
            'valor' => $valor, 'impacta_resultado' => 1, 'papel' => $tipo === 'despesa' ? 'compra' : 'estorno_compra',
        ]]);
    }

    public function getMovementIds(int $idOperacao, int $idUsuario): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT id FROM hc_lancamento WHERE id_operacao = :id_operacao ORDER BY id');
        $stmt->execute(['id_operacao' => $idOperacao]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function createCardPayment(int $idUsuario, int $idContaOrigem, int $idContaCartao, string $data, string $descricao, float $valor, ?int $idFatura = null): int
    {
        $contas = $this->getAccounts($idUsuario, [$idContaOrigem, $idContaCartao]);
        if (($contas[$idContaCartao]['tipo'] ?? '') !== 'cartao_credito') throw new RuntimeException('Selecione uma conta do tipo cartao de credito.');
        if ($idFatura) {
            $db = cDataBase::getConnection();
            $stmt = $db->prepare('SELECT COUNT(*) FROM hc_fatura WHERE id = :id AND id_conta_cartao = :id_conta AND status IN ("aberta", "fechada")');
            $stmt->execute(['id' => $idFatura, 'id_conta' => $idContaCartao]);
            if ((int)$stmt->fetchColumn() !== 1) throw new RuntimeException('A fatura selecionada nao pertence ao cartao ou nao aceita pagamentos.');
        }
        $afterInsert = $idFatura ? function (int $idOperacao) use ($idFatura, $valor): void {
            $db = cDataBase::getConnection();
            $db->prepare('INSERT INTO hc_fatura_pagamento (id_fatura, id_operacao, valor, criado_em) VALUES (:id_fatura, :id_operacao, :valor, NOW())')->execute(['id_fatura' => $idFatura, 'id_operacao' => $idOperacao, 'valor' => $valor]);
            $db->prepare('UPDATE hc_fatura f SET f.status = IF((SELECT COALESCE(SUM(p.valor), 0) FROM hc_fatura_pagamento p WHERE p.id_fatura = f.id) >= f.valor_total, "paga", f.status), f.atualizado_em = NOW() WHERE f.id = :id')->execute(['id' => $idFatura]);
        } : null;
        return $this->createWithMovements($idUsuario, 'pagamento_fatura', $data, $descricao, [
            ['id_conta' => $idContaOrigem, 'tipo' => 'despesa', 'valor' => $valor, 'impacta_resultado' => 0, 'papel' => 'origem'],
            ['id_conta' => $idContaCartao, 'tipo' => 'receita', 'valor' => $valor, 'impacta_resultado' => 0, 'papel' => 'destino'],
        ], $afterInsert);
    }

    public function reconcileExistingCardPayment(int $idUsuario, int $idLancamentoDebito, int $idContaCartao, ?int $idFatura = null): int
    {
        $contas = $this->getAccounts($idUsuario, [$idContaCartao]);
        if (($contas[$idContaCartao]['tipo'] ?? '') !== 'cartao_credito') {
            throw new RuntimeException('Selecione uma conta do tipo cartao de credito.');
        }

        $db = cDataBase::getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'SELECT *
                 FROM hc_lancamento
                 WHERE id = :id
                   AND tipo = "despesa"
                   AND status = "ativo"
                   AND id_operacao IS NULL
                   AND id_conta <> :id_conta_cartao
                 FOR UPDATE'
            );
            $stmt->execute([
                'id' => $idLancamentoDebito,
                'id_conta_cartao' => $idContaCartao,
            ]);
            $debito = $stmt->fetch();
            if (!$debito) {
                throw new RuntimeException('O debito informado nao esta disponivel para conciliacao.');
            }

            if ($idFatura !== null) {
                $invoiceStmt = $db->prepare(
                    'SELECT COUNT(*)
                     FROM hc_fatura
                     WHERE id = :id
                       AND id_conta_cartao = :id_conta_cartao
                       AND status IN ("aberta", "fechada")'
                );
                $invoiceStmt->execute([
                    'id' => $idFatura,
                    'id_conta_cartao' => $idContaCartao,
                ]);
                if ((int)$invoiceStmt->fetchColumn() !== 1) {
                    throw new RuntimeException('A fatura informada nao aceita este pagamento.');
                }
            }

            $idProprietario = (int)$debito['id_usuario'];
            $descricao = 'Conciliacao de fatura: ' . $debito['descricao'];
            $idOperacao = $this->insertHeader(
                $idProprietario,
                'pagamento_fatura',
                $debito['data_movimento'],
                $descricao
            );

            $update = $db->prepare(
                'UPDATE hc_lancamento
                 SET id_operacao = :id_operacao, impacta_resultado = 0,
                     papel = "origem", atualizado_em = NOW()
                 WHERE id = :id AND id_operacao IS NULL'
            );
            $update->execute([
                'id_operacao' => $idOperacao,
                'id' => $idLancamentoDebito,
            ]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('O debito da fatura foi alterado durante a conciliacao.');
            }

            $this->insertMovement($idProprietario, $idOperacao, [
                'id_conta' => $idContaCartao,
                'tipo' => 'receita',
                'valor' => (float)$debito['valor'],
                'impacta_resultado' => 0,
                'papel' => 'destino',
            ], $debito['data_movimento'], $descricao);

            if ($idFatura !== null) {
                $db->prepare(
                    'INSERT INTO hc_fatura_pagamento (id_fatura, id_operacao, valor, criado_em)
                     VALUES (:id_fatura, :id_operacao, :valor, NOW())'
                )->execute([
                    'id_fatura' => $idFatura,
                    'id_operacao' => $idOperacao,
                    'valor' => (float)$debito['valor'],
                ]);
                $db->prepare(
                    'UPDATE hc_fatura f
                     SET f.status = IF(
                         (SELECT COALESCE(SUM(p.valor), 0) FROM hc_fatura_pagamento p WHERE p.id_fatura = f.id) >= f.valor_total,
                         "paga",
                         "fechada"
                     ), f.atualizado_em = NOW()
                     WHERE f.id = :id'
                )->execute(['id' => $idFatura]);
            }

            $db->commit();
            return $idOperacao;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public function linkExistingMovements(int $idUsuario, int $idDebito, int $idCredito, string $natureza): int
    {
        if (!in_array($natureza, ['transferencia', 'aplicacao', 'resgate', 'pagamento_fatura', 'emprestimo'], true)) throw new InvalidArgumentException('Natureza invalida para conciliacao.');
        $db = cDataBase::getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT l.*, c.tipo AS conta_tipo FROM hc_lancamento l INNER JOIN hc_conta c ON c.id = l.id_conta WHERE l.id IN (:id_debito, :id_credito) AND l.status = "ativo" AND l.id_operacao IS NULL FOR UPDATE');
            $stmt->execute(['id_debito' => $idDebito, 'id_credito' => $idCredito]);
            $rows = $stmt->fetchAll();
            if (count($rows) !== 2) throw new RuntimeException('Os dois lancamentos devem estar ativos e sem operacao vinculada.');
            $porTipo = [];
            foreach ($rows as $row) $porTipo[$row['tipo']] = $row;
            if (!isset($porTipo['despesa'], $porTipo['receita']) || (float)$porTipo['despesa']['valor'] !== (float)$porTipo['receita']['valor'] || $porTipo['despesa']['id_conta'] === $porTipo['receita']['id_conta']) {
                throw new RuntimeException('A conciliacao exige contas diferentes, valores iguais e direcoes opostas.');
            }
            if ($natureza === 'aplicacao' && $porTipo['receita']['conta_tipo'] !== 'investimento') throw new RuntimeException('A aplicacao deve creditar uma conta de investimento.');
            if ($natureza === 'resgate' && $porTipo['despesa']['conta_tipo'] !== 'investimento') throw new RuntimeException('O resgate deve debitar uma conta de investimento.');
            if ($natureza === 'pagamento_fatura' && $porTipo['receita']['conta_tipo'] !== 'cartao_credito') throw new RuntimeException('O pagamento deve creditar uma conta de cartao.');
            if ($natureza === 'emprestimo' && $porTipo['despesa']['conta_tipo'] !== 'emprestimo') throw new RuntimeException('O emprestimo deve debitar uma conta de emprestimo.');
            $idOperacao = $this->insertHeader($idUsuario, $natureza, $porTipo['despesa']['data_movimento'], 'Conciliacao: ' . $porTipo['despesa']['descricao']);
            $update = $db->prepare('UPDATE hc_lancamento SET id_operacao = :id_operacao, impacta_resultado = 0, papel = :papel, atualizado_em = NOW() WHERE id = :id');
            $update->execute(['id_operacao' => $idOperacao, 'papel' => 'origem', 'id' => $porTipo['despesa']['id']]);
            $update->execute(['id_operacao' => $idOperacao, 'papel' => 'destino', 'id' => $porTipo['receita']['id']]);
            $db->commit();
            return $idOperacao;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function reverse(int $idOperacao, int $idUsuario): int
    {
        $db = cDataBase::getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('SELECT * FROM hc_operacao_financeira WHERE id = :id AND status = "ativo" FOR UPDATE');
            $stmt->execute(['id' => $idOperacao]);
            $origem = $stmt->fetch();
            if (!$origem) throw new RuntimeException('Operacao ativa nao encontrada.');
            $idProprietario = (int)$origem['id_usuario'];
            $importadoStmt = $db->prepare(
                'SELECT COUNT(*)
                 FROM hc_lancamento l
                 INNER JOIN hc_extrato_item x ON x.id_lancamento = l.id
                 INNER JOIN hc_extrato_importacao i ON i.id = x.id_importacao
                 WHERE l.id_operacao = :id_operacao AND i.status <> "estornado"'
            );
            $importadoStmt->execute(['id_operacao' => $idOperacao]);
            if ((int)$importadoStmt->fetchColumn() > 0) {
                throw new RuntimeException('Esta operacao pertence a uma importacao. Estorne o lote de origem.');
            }
            $movStmt = $db->prepare('SELECT * FROM hc_lancamento WHERE id_operacao = :id AND status = "ativo"');
            $movStmt->execute(['id' => $idOperacao]);
            $movimentos = $movStmt->fetchAll();
            if ($movimentos === []) throw new RuntimeException('A operacao nao possui lancamentos ativos.');
            $idEstorno = $this->insertHeader($idProprietario, 'estorno', date('Y-m-d H:i:s'), 'Estorno: ' . $origem['descricao'], $idOperacao);
            foreach ($movimentos as $item) {
                $this->insertMovement($idProprietario, $idEstorno, [
                    'id_conta' => (int)$item['id_conta'], 'id_categoria' => $item['id_categoria'] !== null ? (int)$item['id_categoria'] : null,
                    'tipo' => $item['tipo'] === 'receita' ? 'despesa' : 'receita', 'valor' => (float)$item['valor'],
                    'impacta_resultado' => (int)$item['impacta_resultado'], 'papel' => 'estorno', 'status' => 'ativo',
                ], date('Y-m-d H:i:s'), 'Estorno: ' . $item['descricao']);
            }
            if ($origem['natureza'] === 'pagamento_fatura') {
                $faturasStmt = $db->prepare('SELECT id_fatura FROM hc_fatura_pagamento WHERE id_operacao = :id_operacao');
                $faturasStmt->execute(['id_operacao' => $idOperacao]);
                $faturas = array_map('intval', $faturasStmt->fetchAll(PDO::FETCH_COLUMN));
                $db->prepare('DELETE FROM hc_fatura_pagamento WHERE id_operacao = :id_operacao')->execute(['id_operacao' => $idOperacao]);
                $recalcular = $db->prepare('UPDATE hc_fatura f SET f.status = IF((SELECT COALESCE(SUM(p.valor), 0) FROM hc_fatura_pagamento p WHERE p.id_fatura = f.id) >= f.valor_total, "paga", "fechada"), f.atualizado_em = NOW() WHERE f.id = :id');
                foreach ($faturas as $idFatura) $recalcular->execute(['id' => $idFatura]);
            }
            $db->prepare('UPDATE hc_operacao_financeira SET status = "estornado", atualizado_em = NOW() WHERE id = :id')->execute(['id' => $idOperacao]);
            $db->commit();
            return $idEstorno;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    private function createPair(int $idUsuario, string $natureza, int $idContaOrigem, int $idContaDestino, string $data, string $descricao, float $valor): int
    {
        if ($idContaOrigem === $idContaDestino) throw new RuntimeException('As contas de origem e destino devem ser diferentes.');
        $this->getAccounts($idUsuario, [$idContaOrigem, $idContaDestino]);
        return $this->createWithMovements($idUsuario, $natureza, $data, $descricao, [
            ['id_conta' => $idContaOrigem, 'tipo' => 'despesa', 'valor' => $valor, 'impacta_resultado' => 0, 'papel' => 'origem'],
            ['id_conta' => $idContaDestino, 'tipo' => 'receita', 'valor' => $valor, 'impacta_resultado' => 0, 'papel' => 'destino'],
        ]);
    }

    private function createWithMovements(int $idUsuario, string $natureza, string $data, string $descricao, array $movimentos, ?callable $afterInsert = null): int
    {
        if (array_filter($movimentos, static fn(array $item): bool => (float)($item['valor'] ?? 0) <= 0)) throw new InvalidArgumentException('Os valores da operacao devem ser maiores que zero.');
        $this->getAccounts($idUsuario, array_map(static fn(array $item): int => (int)$item['id_conta'], $movimentos));
        $db = cDataBase::getConnection();
        $ownsTransaction = !$db->inTransaction();
        if ($ownsTransaction) $db->beginTransaction();
        try {
            $idOperacao = $this->insertHeader($idUsuario, $natureza, $data, $descricao);
            foreach ($movimentos as $movimento) {
                $this->insertMovement($idUsuario, $idOperacao, $movimento, $data, $descricao);
            }
            if ($afterInsert !== null) $afterInsert($idOperacao);
            if ($ownsTransaction) $db->commit();
            return $idOperacao;
        } catch (Throwable $e) {
            if ($ownsTransaction && $db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    private function insertHeader(int $idUsuario, string $natureza, string $data, string $descricao, ?int $idOrigem = null): int
    {
        $date = new DateTimeImmutable(str_replace('T', ' ', $data));
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('INSERT INTO hc_operacao_financeira (id_usuario, natureza, descricao, data_operacao, id_operacao_origem, status, criado_em, atualizado_em) VALUES (:id_usuario, :natureza, :descricao, :data, :id_origem, "ativo", NOW(), NOW())');
        $stmt->execute(['id_usuario' => $idUsuario, 'natureza' => $natureza, 'descricao' => trim($descricao), 'data' => $date->format('Y-m-d H:i:s'), 'id_origem' => $idOrigem]);
        return (int)$db->lastInsertId();
    }

    private function insertMovement(int $idUsuario, int $idOperacao, array $data, string $date, string $descricao): void
    {
        $lancamento = new cLancamento();
        $lancamento->setIdUsuario($idUsuario);
        $lancamento->setIdConta((int)$data['id_conta']);
        $lancamento->setIdCategoria(isset($data['id_categoria']) ? (int)$data['id_categoria'] : null);
        $lancamento->setIdOperacao($idOperacao);
        $lancamento->setDataMovimento($date);
        $lancamento->setDescricao($descricao);
        $lancamento->setTipo($data['tipo']);
        $lancamento->setImpactaResultado((int)($data['impacta_resultado'] ?? 0));
        $lancamento->setPapel($data['papel'] ?? null);
        $lancamento->setValor((float)$data['valor']);
        $lancamento->setStatus($data['status'] ?? 'ativo');
        $lancamento->save();
    }

    private function getAccounts(int $idUsuario, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) throw new RuntimeException('Informe ao menos uma conta.');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT id, tipo FROM hc_conta WHERE ativo = 1 AND id IN (' . $placeholders . ')');
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
        if (count($rows) !== count($ids)) throw new RuntimeException('Uma das contas e invalida ou esta inativa.');
        $result = [];
        foreach ($rows as $row) $result[(int)$row['id']] = $row;
        return $result;
    }

    private function validateCategory(int $idUsuario, ?int $idCategoria, string $tipo): void
    {
        if ($idCategoria === null) return;
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM hc_categoria WHERE id = :id AND tipo = :tipo AND ativo = 1');
        $stmt->execute(['id' => $idCategoria, 'tipo' => $tipo]);
        if ((int)$stmt->fetchColumn() !== 1) throw new RuntimeException('A categoria possui tipo incompativel ou esta inativa.');
    }

    public function getId(): ?int { return $this->id; }
    public function setIdUsuario(int $idUsuario): void { $this->idUsuario = $idUsuario; }
    public function setNatureza(string $natureza): void { $this->natureza = $natureza; }
    public function setDescricao(string $descricao): void { $this->descricao = trim($descricao); }
    public function setDataOperacao(string $data): void { $this->dataOperacao = (new DateTimeImmutable(str_replace('T', ' ', $data)))->format('Y-m-d H:i:s'); }
    public function setIdOperacaoOrigem(?int $id): void { $this->idOperacaoOrigem = $id ?: null; }
    public function setStatus(string $status): void { $this->status = in_array($status, ['pendente', 'ativo', 'estornado'], true) ? $status : 'ativo'; }
}
