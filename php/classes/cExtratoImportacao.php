<?php

require_once __DIR__ . '/cDataBase.php';
require_once __DIR__ . '/cLancamento.php';

class cExtratoImportacao
{
    public function criar(int $idUsuario, int $idBanco, int $idConta, string $layoutCodigo, string $dataExtrato, string $periodo, string $arquivoNome, string $arquivoHash, array $items): int
    {
        $db = cDataBase::getConnection();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                'INSERT INTO hc_extrato_importacao (id_usuario, id_banco, id_conta, layout_codigo, data_extrato, periodo, arquivo_nome, arquivo_hash, total_itens, status, criado_em, atualizado_em)
                 VALUES (:id_usuario, :id_banco, :id_conta, :layout_codigo, :data_extrato, :periodo, :arquivo_nome, :arquivo_hash, :total_itens, "importado", NOW(), NOW())'
            );
            $stmt->execute([
                'id_usuario' => $idUsuario, 'id_banco' => $idBanco, 'id_conta' => $idConta, 'layout_codigo' => $layoutCodigo,
                'data_extrato' => $dataExtrato, 'periodo' => $periodo, 'arquivo_nome' => $arquivoNome, 'arquivo_hash' => $arquivoHash, 'total_itens' => count($items),
            ]);
            $id = (int)$db->lastInsertId();
            $itemStmt = $db->prepare(
                'INSERT INTO hc_extrato_item (id_importacao, linha_origem, data_movimento, descricao, detalhes, documento, valor, tipo, status, criado_em, atualizado_em)
                 VALUES (:id_importacao, :linha_origem, :data_movimento, :descricao, :detalhes, :documento, :valor, :tipo, "pendente", NOW(), NOW())'
            );
            foreach ($items as $item) {
                $itemStmt->execute(['id_importacao' => $id] + $item);
            }
            $db->commit();
            return $id;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function listar(int $idUsuario, array $filtros = []): array
    {
        $orderBy = [
            'lote' => 'i.id', 'periodo' => 'i.periodo', 'banco' => 'b.nome', 'layout' => 'i.layout_codigo', 'itens' => 'i.total_itens', 'status' => 'i.status',
        ][$filtros['ordenar'] ?? ''] ?? 'i.id';
        $direction = ($filtros['direcao'] ?? '') === 'asc' ? 'ASC' : 'DESC';
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT i.*, b.nome AS banco_nome, c.nome AS conta_nome, c.agencia AS conta_agencia, SUM(x.status = "pendente") AS pendentes, SUM(x.status = "validado") AS validados, SUM(x.status = "ativo") AS ativos FROM hc_extrato_importacao i INNER JOIN hc_banco b ON b.id = i.id_banco INNER JOIN hc_conta c ON c.id = i.id_conta LEFT JOIN hc_extrato_item x ON x.id_importacao = i.id GROUP BY i.id ORDER BY ' . $orderBy . ' ' . $direction);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public function initById(int $id, int $idUsuario): ?array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT i.*, b.nome AS banco_nome, c.nome AS conta_nome FROM hc_extrato_importacao i INNER JOIN hc_banco b ON b.id = i.id_banco INNER JOIN hc_conta c ON c.id = i.id_conta WHERE i.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function atualizarLote(int $idImportacao, int $idUsuario, int $idBanco, int $idConta, string $dataExtrato, string $periodo): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'UPDATE hc_extrato_importacao
             SET id_banco = :id_banco, id_conta = :id_conta, data_extrato = :data_extrato, periodo = :periodo, atualizado_em = NOW()
             WHERE id = :id AND status = "importado"'
        );

        return $stmt->execute([
            'id_banco' => $idBanco,
            'id_conta' => $idConta,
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
        $items = array_filter($this->listarItens($idImportacao, $idUsuario), fn(array $item): bool => $item['status'] === 'validado');
        if ($items === []) return 0;

        $db = cDataBase::getConnection();
        $db->beginTransaction();
        try {
            $update = $db->prepare('UPDATE hc_extrato_item SET id_lancamento = :id_lancamento, status = "ativo", atualizado_em = NOW() WHERE id = :id AND status = "validado"');
            foreach ($items as $item) {
                $lancamento = new cLancamento();
                $lancamento->setIdUsuario($idUsuario);
                $lancamento->setIdConta((int)$importacao['id_conta']);
                $lancamento->setIdCategoria($item['id_categoria'] !== null ? (int)$item['id_categoria'] : null);
                $lancamento->setDataMovimento($item['data_movimento']);
                $lancamento->setDescricao($item['descricao']);
                $lancamento->setTipo($item['tipo']);
                $lancamento->setValor($item['valor']);
                $lancamento->setStatus('ativo');
                $lancamento->setObservacao('Importado do lote #' . $idImportacao . ($item['documento'] ? ' | Documento: ' . $item['documento'] : ''));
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
