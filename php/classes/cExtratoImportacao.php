<?php

require_once __DIR__ . '/cDataBase.php';
require_once __DIR__ . '/cLancamento.php';
require_once __DIR__ . '/cOperacaoFinanceira.php';

class cExtratoImportacao
{
    public function criar(int $idUsuario, int $idBanco, int $idConta, string $layoutCodigo, string $dataExtrato, string $periodo, string $arquivoNome, string $arquivoHash, array $items, string $tipoDocumento = 'extrato', ?int $idFatura = null): int
    {
        $items = $this->withSemanticFingerprints($idConta, $items);
        $db = cDataBase::getConnection();
        $db->beginTransaction();

        try {
            if ($this->hasActiveHash($idUsuario, $arquivoHash, $db)) {
                throw new RuntimeException('Este arquivo ja possui um lote ativo e nao pode ser importado novamente.');
            }

            $stmt = $db->prepare(
                'INSERT INTO hc_extrato_importacao (id_usuario, id_banco, id_conta, layout_codigo, tipo_documento, data_extrato, periodo, arquivo_nome, arquivo_hash, total_itens, status, criado_em, atualizado_em)
                 VALUES (:id_usuario, :id_banco, :id_conta, :layout_codigo, :tipo_documento, :data_extrato, :periodo, :arquivo_nome, :arquivo_hash, :total_itens, "importado", NOW(), NOW())'
            );
            $stmt->execute([
                'id_usuario' => $idUsuario, 'id_banco' => $idBanco, 'id_conta' => $idConta, 'layout_codigo' => $layoutCodigo,
                'tipo_documento' => $tipoDocumento === 'fatura' ? 'fatura' : 'extrato', 'data_extrato' => $dataExtrato, 'periodo' => $periodo, 'arquivo_nome' => $arquivoNome, 'arquivo_hash' => $arquivoHash, 'total_itens' => count($items),
            ]);
            $id = (int)$db->lastInsertId();
            $itemStmt = $db->prepare(
                'INSERT INTO hc_extrato_item (id_importacao, id_fatura, linha_origem, identificador_origem, impressao_semantica, estabelecimento, parcela_atual, parcela_total, data_movimento, descricao, detalhes, documento, valor, tipo, status, criado_em, atualizado_em)
                 VALUES (:id_importacao, :id_fatura, :linha_origem, :identificador_origem, :impressao_semantica, :estabelecimento, :parcela_atual, :parcela_total, :data_movimento, :descricao, :detalhes, :documento, :valor, :tipo, "pendente", NOW(), NOW())'
            );
            foreach ($items as $item) {
                $itemStmt->execute([
                    'id_importacao' => $id,
                    'id_fatura' => $idFatura,
                    'linha_origem' => $item['linha_origem'],
                    'identificador_origem' => $item['identificador_origem'] ?? null,
                    'impressao_semantica' => $item['impressao_semantica'],
                    'estabelecimento' => $item['estabelecimento'] ?? null,
                    'parcela_atual' => $item['parcela_atual'] ?? null,
                    'parcela_total' => $item['parcela_total'] ?? null,
                    'data_movimento' => $item['data_movimento'],
                    'descricao' => $item['descricao'],
                    'detalhes' => $item['detalhes'] ?? null,
                    'documento' => $item['documento'] ?? null,
                    'valor' => $item['valor'],
                    'tipo' => $item['tipo'],
                ]);
            }
            $db->commit();
            return $id;
        } catch (Throwable $e) {
            $db->rollBack();

            if ($e instanceof PDOException
                && (int)($e->errorInfo[1] ?? 0) === 1062
                && str_contains($e->getMessage(), 'hc_extrato_importacao_usuario_hash_ativo_unq')) {
                throw new RuntimeException('Este arquivo ja possui um lote ativo e nao pode ser importado novamente.', 0, $e);
            }

            if ($e instanceof PDOException
                && (int)($e->errorInfo[1] ?? 0) === 1062
                && str_contains($e->getMessage(), 'hc_extrato_item_impressao_semantica_ativa_unq')) {
                throw new RuntimeException('Um ou mais movimentos ja existem em outro lote ativo e nao podem ser importados novamente.', 0, $e);
            }

            throw $e;
        }
    }

    public function backfillSemanticFingerprints(): int
    {
        $db = cDataBase::getConnection();
        $stmt = $db->query(
            'SELECT x.id, x.id_importacao, x.linha_origem, x.identificador_origem,
                    x.estabelecimento, x.parcela_atual, x.parcela_total,
                    x.data_movimento, x.descricao, x.detalhes, x.documento,
                    x.valor, x.tipo, i.id_conta
             FROM hc_extrato_item x
             INNER JOIN hc_extrato_importacao i ON i.id = x.id_importacao
             WHERE x.impressao_semantica IS NULL
             ORDER BY x.id_importacao, x.linha_origem, x.id'
        );
        $rows = $stmt->fetchAll() ?: [];
        if ($rows === []) {
            return 0;
        }

        $groups = [];
        foreach ($rows as $row) {
            $groups[(int)$row['id_importacao']][] = $row;
        }

        $db->beginTransaction();
        try {
            $update = $db->prepare(
                'UPDATE hc_extrato_item
                 SET impressao_semantica = :impressao_semantica, atualizado_em = NOW()
                 WHERE id = :id AND impressao_semantica IS NULL'
            );
            $total = 0;
            foreach ($groups as $items) {
                $items = $this->withSemanticFingerprints((int)$items[0]['id_conta'], $items);
                foreach ($items as $item) {
                    $update->execute([
                        'impressao_semantica' => $item['impressao_semantica'],
                        'id' => (int)$item['id'],
                    ]);
                    $total += $update->rowCount();
                }
            }
            $db->commit();
            return $total;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    private function withSemanticFingerprints(int $idConta, array $items): array
    {
        $occurrences = [];
        foreach ($items as &$item) {
            $base = implode('|', [
                'v1',
                (string)$idConta,
                substr((string)($item['data_movimento'] ?? ''), 0, 10),
                $this->normalizeSemanticValue((string)($item['documento'] ?? '')),
                (string)($item['tipo'] ?? ''),
                number_format(abs((float)($item['valor'] ?? 0)), 2, '.', ''),
                $this->normalizeSemanticValue((string)($item['descricao'] ?? '')),
                (string)($item['parcela_atual'] ?? ''),
                (string)($item['parcela_total'] ?? ''),
            ]);
            $occurrences[$base] = ($occurrences[$base] ?? 0) + 1;
            $item['impressao_semantica'] = hash('sha256', $base . '|' . $occurrences[$base]);
        }
        unset($item);
        return $items;
    }

    private function normalizeSemanticValue(string $value): string
    {
        $value = mb_strtoupper(trim($value), 'UTF-8');
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $value = $ascii !== false ? $ascii : $value;
        return trim(preg_replace('/[^A-Z0-9]+/', ' ', $value) ?: '');
    }

    private function hasActiveHash(int $idUsuario, string $arquivoHash, PDO $db): bool
    {
        $stmt = $db->prepare(
            'SELECT 1
             FROM hc_extrato_importacao
             WHERE id_usuario = :id_usuario
               AND arquivo_hash = :arquivo_hash
               AND status IN ("importado", "processado")
             LIMIT 1'
        );
        $stmt->execute([
            'id_usuario' => $idUsuario,
            'arquivo_hash' => $arquivoHash,
        ]);

        return (bool)$stmt->fetchColumn();
    }

    public function listar(int $idUsuario, array $filtros = []): array
    {
        $orderBy = [
            'lote' => 'i.id', 'periodo' => 'i.periodo', 'banco' => 'b.nome', 'layout' => 'i.layout_codigo', 'itens' => 'i.total_itens', 'status' => 'i.status',
        ][$filtros['ordenar'] ?? ''] ?? 'i.id';
        $direction = ($filtros['direcao'] ?? '') === 'asc' ? 'ASC' : 'DESC';
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT i.*, u.nome AS usuario_nome, b.nome AS banco_nome, c.nome AS conta_nome, c.agencia AS conta_agencia, SUM(x.status = "pendente") AS pendentes, SUM(x.status = "validado") AS validados, SUM(x.status = "ativo") AS ativos FROM hc_extrato_importacao i INNER JOIN hc_usuario u ON u.id = i.id_usuario INNER JOIN hc_banco b ON b.id = i.id_banco INNER JOIN hc_conta c ON c.id = i.id_conta LEFT JOIN hc_extrato_item x ON x.id_importacao = i.id GROUP BY i.id ORDER BY ' . $orderBy . ' ' . $direction);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function initById(int $id, int $idUsuario): ?array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT i.*, u.nome AS usuario_nome, b.nome AS banco_nome, c.nome AS conta_nome FROM hc_extrato_importacao i INNER JOIN hc_usuario u ON u.id = i.id_usuario INNER JOIN hc_banco b ON b.id = i.id_banco INNER JOIN hc_conta c ON c.id = i.id_conta WHERE i.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function atualizarLote(int $idImportacao, int $idUsuario, int $idBanco, int $idConta, string $dataExtrato, string $periodo): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'UPDATE hc_extrato_importacao
             SET id_banco = :id_banco, id_conta = :id_conta, data_extrato = :data_extrato, periodo = :periodo, atualizado_em = NOW()
             WHERE id = :id AND status = "importado"
               AND (tipo_documento <> "fatura" OR id_conta = :id_conta_original)'
        );

        return $stmt->execute([
            'id_banco' => $idBanco,
            'id_conta' => $idConta,
            'id_conta_original' => $idConta,
            'data_extrato' => $dataExtrato,
            'periodo' => $periodo,
            'id' => $idImportacao,
        ]) && $stmt->rowCount() === 1;
    }

    public function excluirLote(int $idImportacao, int $idUsuario): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('DELETE FROM hc_extrato_importacao WHERE id = :id AND status = "importado"');
        return $stmt->execute(['id' => $idImportacao]) && $stmt->rowCount() === 1;
    }

    public function estornarLote(int $idImportacao, int $idUsuario): bool
    {
        $lote = $this->initById($idImportacao, $idUsuario);
        if (!$lote || $lote['status'] !== 'processado') {
            return false;
        }

        $db = cDataBase::getConnection();
        $db->beginTransaction();

        try {
            $operationStmt = $db->prepare(
                'SELECT DISTINCT l.id_operacao
                 FROM hc_lancamento l
                 INNER JOIN hc_extrato_item x ON x.id_lancamento = l.id
                 WHERE x.id_importacao = :id_importacao
                   AND l.id_operacao IS NOT NULL'
            );
            $operationStmt->execute(['id_importacao' => $idImportacao]);
            $operationIds = array_map('intval', $operationStmt->fetchAll(PDO::FETCH_COLUMN));

            $invoiceIds = [];
            if ($operationIds !== []) {
                $placeholders = implode(',', array_fill(0, count($operationIds), '?'));
                $invoiceStmt = $db->prepare(
                    'SELECT DISTINCT id_fatura
                     FROM hc_fatura_pagamento
                     WHERE id_operacao IN (' . $placeholders . ')'
                );
                $invoiceStmt->execute($operationIds);
                $invoiceIds = array_map('intval', $invoiceStmt->fetchAll(PDO::FETCH_COLUMN));

                $deletePayments = $db->prepare(
                    'DELETE FROM hc_fatura_pagamento
                     WHERE id_operacao IN (' . $placeholders . ')'
                );
                $deletePayments->execute($operationIds);

                $operations = $db->prepare(
                    'UPDATE hc_operacao_financeira
                     SET status = "estornado", atualizado_em = NOW()
                     WHERE id IN (' . $placeholders . ') AND status = "ativo"'
                );
                $operations->execute($operationIds);

                $operationMovements = $db->prepare(
                    'UPDATE hc_lancamento
                     SET status = "estornado", atualizado_em = NOW()
                     WHERE id_operacao IN (' . $placeholders . ') AND status = "ativo"'
                );
                $operationMovements->execute($operationIds);
            }

            $lancamentos = $db->prepare(
                'UPDATE hc_lancamento l
                 INNER JOIN hc_extrato_item x ON x.id_lancamento = l.id
                 SET l.status = "estornado", l.atualizado_em = NOW()
                 WHERE x.id_importacao = :id_importacao AND l.status = "ativo"'
            );
            $lancamentos->execute(['id_importacao' => $idImportacao]);

            $itens = $db->prepare('UPDATE hc_extrato_item SET status = "estornado", atualizado_em = NOW() WHERE id_importacao = :id_importacao');
            $itens->execute(['id_importacao' => $idImportacao]);

            $loteStmt = $db->prepare('UPDATE hc_extrato_importacao SET status = "estornado", atualizado_em = NOW() WHERE id = :id AND status = "processado"');
            $loteStmt->execute(['id' => $idImportacao]);
            if ($loteStmt->rowCount() !== 1) {
                throw new RuntimeException('O lote nao pode ser estornado.');
            }

            if ($invoiceIds !== []) {
                $recalculate = $db->prepare(
                    'UPDATE hc_fatura f
                     SET f.status = IF(
                         (SELECT COALESCE(SUM(p.valor), 0) FROM hc_fatura_pagamento p WHERE p.id_fatura = f.id) >= f.valor_total,
                         "paga",
                         "fechada"
                     ), f.atualizado_em = NOW()
                     WHERE f.id = :id'
                );
                foreach ($invoiceIds as $invoiceId) {
                    $recalculate->execute(['id' => $invoiceId]);
                }
            }

            $db->commit();
            return true;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function listarItens(int $idImportacao, int $idUsuario, array $filtros = []): array
    {
        if (!$this->initById($idImportacao, $idUsuario)) return [];
        $db = cDataBase::getConnection();
        $where = ['i.id_importacao = :id_importacao'];
        $params = ['id_importacao' => $idImportacao];

        if (in_array($filtros['status'] ?? '', ['pendente', 'validado'], true)) {
            $where[] = 'i.status = :status';
            $params['status'] = $filtros['status'];
        }

        if (in_array($filtros['tipo'] ?? '', ['receita', 'despesa'], true)) {
            $where[] = 'i.tipo = :tipo';
            $params['tipo'] = $filtros['tipo'];
        }

        $orderBy = [
            'data' => 'i.data_movimento',
            'descricao' => 'i.descricao',
            'identificador' => 'i.identificador_origem',
            'documento' => 'i.documento',
            'tipo' => 'i.tipo',
            'valor' => 'i.valor',
            'categoria' => 'c.nome',
            'status' => 'i.status',
        ][$filtros['ordenar'] ?? ''] ?? 'i.data_movimento';
        $direction = ($filtros['direcao'] ?? '') === 'desc' ? 'DESC' : 'ASC';

        $stmt = $db->prepare(
            'SELECT i.*
             FROM hc_extrato_item i
             LEFT JOIN hc_categoria c ON c.id = i.id_categoria
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ' . $orderBy . ' ' . $direction . ', i.linha_origem ASC'
        );
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function getTotalizadores(int $idImportacao, int $idUsuario): array
    {
        $totais = [
            'importado_qtde' => 0,
            'importado_creditos' => 0.0,
            'importado_debitos' => 0.0,
            'importado_saldo' => 0.0,
            'validado_qtde' => 0,
            'validado_saldo' => 0.0,
        ];

        if (!$this->initById($idImportacao, $idUsuario)) {
            return $totais;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT
                COUNT(*) AS importado_qtde,
                COALESCE(SUM(CASE WHEN tipo = "receita" THEN valor ELSE 0 END), 0) AS importado_creditos,
                COALESCE(SUM(CASE WHEN tipo = "despesa" THEN valor ELSE 0 END), 0) AS importado_debitos,
                COALESCE(SUM(CASE WHEN tipo = "receita" THEN valor ELSE -valor END), 0) AS importado_saldo,
                COALESCE(SUM(status = "validado"), 0) AS validado_qtde,
                COALESCE(SUM(CASE WHEN status = "validado" THEN CASE WHEN tipo = "receita" THEN valor ELSE -valor END ELSE 0 END), 0) AS validado_saldo
             FROM hc_extrato_item
             WHERE id_importacao = :id_importacao'
        );
        $stmt->execute(['id_importacao' => $idImportacao]);
        $row = $stmt->fetch();

        return $row ?: $totais;
    }

    public function validarItem(int $idItem, int $idImportacao, int $idUsuario, ?int $idCategoria): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'UPDATE hc_extrato_item
             SET id_categoria = :id_categoria, status = "validado", atualizado_em = NOW()
             WHERE id = :id
               AND id_importacao = :id_importacao
               AND status = "pendente"'
        );
        $stmt->execute([
            'id_categoria' => $idCategoria,
            'id' => $idItem,
            'id_importacao' => $idImportacao,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function validarTodos(int $idImportacao, int $idUsuario): int
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('UPDATE hc_extrato_item SET status = "validado", atualizado_em = NOW() WHERE id_importacao = :id_importacao AND status = "pendente"');
        $stmt->execute(['id_importacao' => $idImportacao]);
        return $stmt->rowCount();
    }

    public function gerarLancamentos(int $idImportacao, int $idUsuario): int
    {
        $importacao = $this->initById($idImportacao, $idUsuario);
        if (!$importacao) throw new RuntimeException('Lote de importacao nao encontrado.');
        $idProprietario = (int)$importacao['id_usuario'];
        $items = array_filter($this->listarItens($idImportacao, $idUsuario), fn(array $item): bool => $item['status'] === 'validado');
        if ($items === []) return 0;

        $db = cDataBase::getConnection();
        $db->beginTransaction();
        try {
            $update = $db->prepare('UPDATE hc_extrato_item SET id_lancamento = :id_lancamento, status = "ativo", atualizado_em = NOW() WHERE id = :id AND status = "validado"');
            foreach ($items as $item) {
                if (($importacao['tipo_documento'] ?? 'extrato') === 'fatura') {
                    $operacao = new cOperacaoFinanceira();
                    $idOperacao = $operacao->createCardInvoiceItem(
                        $idProprietario,
                        (int)$importacao['id_conta'],
                        $item['id_categoria'] !== null ? (int)$item['id_categoria'] : null,
                        $item['tipo'],
                        $item['data_movimento'],
                        $item['descricao'],
                        (float)$item['valor']
                    );
                    $idsLancamentos = $operacao->getMovementIds($idOperacao, $idProprietario);
                    $update->execute(['id_lancamento' => $idsLancamentos[0], 'id' => $item['id']]);
                    continue;
                }
                $lancamento = new cLancamento();
                $lancamento->setIdUsuario($idProprietario);
                $lancamento->setIdConta((int)$importacao['id_conta']);
                $lancamento->setIdCategoria($item['id_categoria'] !== null ? (int)$item['id_categoria'] : null);
                $lancamento->setDataMovimento($item['data_movimento']);
                $lancamento->setDescricao($item['descricao']);
                $lancamento->setTipo($item['tipo']);
                $lancamento->setValor($item['valor']);
                $lancamento->setStatus('ativo');
                $lancamento->setObservacao(
                    'Importado do lote #' . $idImportacao
                    . ($item['documento'] ? ' | Documento: ' . $item['documento'] : '')
                    . ($item['identificador_origem'] ? ' | Identificador: ' . $item['identificador_origem'] : '')
                );
                $lancamento->save();
                $update->execute(['id_lancamento' => $lancamento->getId(), 'id' => $item['id']]);
            }
            $db->prepare('UPDATE hc_extrato_importacao SET status = "processado", atualizado_em = NOW() WHERE id = :id')->execute(['id' => $idImportacao]);
            $db->commit();
            return count($items);
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
