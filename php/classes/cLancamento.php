<?php

require_once __DIR__ . '/cDataBase.php';

class cLancamento
{
    private ?int $id = null;
    private ?int $idUsuario = null;
    private ?int $idConta = null;
    private ?int $idCategoria = null;
    private ?int $idOperacao = null;
    private ?string $dataMovimento = null;
    private ?string $descricao = null;
    private string $tipo = 'despesa';
    private int $impactaResultado = 1;
    private ?string $papel = null;
    private float $valor = 0.0;
    private string $status = 'ativo';
    private ?string $observacao = null;

    public function __construct(?int $id = null, ?int $idUsuario = null)
    {
        if ($id && $idUsuario) {
            $this->initById($id, $idUsuario);
        }
    }

    public function initById(int $id, ?int $idUsuario = null): void
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT * FROM hc_lancamento WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        if ($row = $stmt->fetch()) {
            $this->id = (int)$row['id'];
            $this->idUsuario = (int)$row['id_usuario'];
            $this->idConta = (int)$row['id_conta'];
            $this->idCategoria = $row['id_categoria'] !== null ? (int)$row['id_categoria'] : null;
            $this->idOperacao = $row['id_operacao'] !== null ? (int)$row['id_operacao'] : null;
            $this->dataMovimento = $row['data_movimento'];
            $this->descricao = $row['descricao'];
            $this->tipo = $row['tipo'];
            $this->impactaResultado = (int)$row['impacta_resultado'];
            $this->papel = $row['papel'];
            $this->valor = (float)$row['valor'];
            $this->status = $row['status'];
            $this->observacao = $row['observacao'];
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
            'INSERT INTO hc_lancamento (id_usuario, id_conta, id_categoria, id_operacao, data_movimento, descricao, tipo, impacta_resultado, papel, valor, status, observacao, criado_em, atualizado_em)
             VALUES (:id_usuario, :id_conta, :id_categoria, :id_operacao, :data_movimento, :descricao, :tipo, :impacta_resultado, :papel, :valor, :status, :observacao, NOW(), NOW())'
        );

        $ok = $stmt->execute($this->toArray());
        if ($ok) {
            $this->id = (int)$db->lastInsertId();
        }

        return $ok;
    }

    private function update(): bool
    {
        $db = cDataBase::getConnection();
        $data = $this->toArray();
        unset($data['id_usuario']);
        $data['id'] = $this->id;

        $stmt = $db->prepare(
            'UPDATE hc_lancamento SET id_conta = :id_conta, id_categoria = :id_categoria, id_operacao = :id_operacao, data_movimento = :data_movimento,
                descricao = :descricao, tipo = :tipo, impacta_resultado = :impacta_resultado, papel = :papel,
                valor = :valor, status = :status, observacao = :observacao, atualizado_em = NOW()
             WHERE id = :id'
        );

        return $stmt->execute($data);
    }

    public function delete(): bool
    {
        if (!$this->id || !$this->idUsuario || $this->idOperacao !== null) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare('DELETE FROM hc_lancamento WHERE id = :id LIMIT 1');
        return $stmt->execute(['id' => $this->id]);
    }

    private function toArray(): array
    {
        return [
            'id_usuario' => $this->idUsuario,
            'id_conta' => $this->idConta,
            'id_categoria' => $this->idCategoria,
            'id_operacao' => $this->idOperacao,
            'data_movimento' => $this->dataMovimento,
            'descricao' => $this->descricao,
            'tipo' => $this->tipo,
            'impacta_resultado' => $this->impactaResultado,
            'papel' => $this->papel,
            'valor' => $this->valor,
            'status' => $this->status,
            'observacao' => $this->observacao,
        ];
    }

    public function listar(int $idUsuario, array $filtros = []): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filtros['mes'])) {
            $where[] = "DATE_FORMAT(l.data_movimento, '%Y-%m') = :mes";
            $params['mes'] = $filtros['mes'];
        }

        if (!empty($filtros['id_conta'])) {
            $where[] = 'l.id_conta = :id_conta';
            $params['id_conta'] = (int)$filtros['id_conta'];
        }

        if (in_array($filtros['tipo'] ?? '', ['receita', 'despesa'], true)) {
            $where[] = 'l.tipo = :tipo';
            $params['tipo'] = $filtros['tipo'];
        }

        if (!empty($filtros['busca'])) {
            $where[] = 'l.descricao LIKE :busca';
            $params['busca'] = '%' . $filtros['busca'] . '%';
        }

        $orderBy = [
            'data' => 'l.data_movimento', 'descricao' => 'l.descricao', 'conta' => 'c.nome', 'categoria' => 'cat.nome', 'status' => 'l.status', 'valor' => 'l.valor',
        ][$filtros['ordenar'] ?? ''] ?? 'l.data_movimento';
        $direction = ($filtros['direcao'] ?? '') === 'asc' ? 'ASC' : 'DESC';

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT l.*, c.nome AS conta_nome, b.nome AS banco_nome, cat.nome AS categoria_nome, cat.cor AS categoria_cor
             FROM hc_lancamento l
             INNER JOIN hc_conta c ON c.id = l.id_conta
             INNER JOIN hc_banco b ON b.id = c.id_banco
             LEFT JOIN hc_categoria cat ON cat.id = l.id_categoria
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ' . $orderBy . ' ' . $direction . ', l.id DESC
             LIMIT 300'
        );
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    }

    public function ultimos(int $idUsuario, int $limite = 8): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT l.*, c.nome AS conta_nome
             FROM hc_lancamento l
             INNER JOIN hc_conta c ON c.id = l.id_conta
             WHERE l.status = "ativo"
             ORDER BY l.data_movimento DESC, l.id DESC
             LIMIT ' . (int)$limite
        );
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function resumoMes(int $idUsuario, ?string $mes = null): array
    {
        $mes = $mes ?: date('Y-m');
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END), 0) AS receitas,
                COALESCE(SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END), 0) AS despesas
             FROM hc_lancamento
             WHERE status = 'ativo'
               AND DATE_FORMAT(data_movimento, '%Y-%m') = :mes"
        );
        $stmt->execute(['mes' => $mes]);

        return $stmt->fetch() ?: ['receitas' => 0, 'despesas' => 0];
    }

    public function getSyntheticBalance(int $idUsuario, string $dataInicial, string $dataFinal, ?int $idConta = null): array
    {
        $where = [
            'l.status = "ativo"',
            'l.data_movimento >= :data_inicial',
            'l.data_movimento < :data_final_exclusiva',
            'NOT EXISTS (
                SELECT 1
                FROM hc_categoria saldo_categoria
                WHERE saldo_categoria.id = l.id_categoria
                  AND saldo_categoria.nome = "Saldo Anterior"
            )',
        ];
        $params = [
            'data_inicial' => $dataInicial . ' 00:00:00',
            'data_final_exclusiva' => (new DateTimeImmutable($dataFinal))->modify('+1 day')->format('Y-m-d 00:00:00'),
        ];

        if ($idConta !== null) {
            $where[] = 'l.id_conta = :id_conta';
            $params['id_conta'] = $idConta;
        }

        $db = cDataBase::getConnection();
        $saldoAnteriorWhere = [];
        $saldoAnteriorParams = ['data_inicial' => $dataInicial . ' 00:00:00'];
        if ($idConta !== null) {
            $saldoAnteriorWhere[] = 'c.id = :id_conta';
            $saldoAnteriorParams['id_conta'] = $idConta;
        }
        $saldoAnteriorStmt = $db->prepare(
            'SELECT COALESCE(SUM(
                c.saldo_inicial + COALESCE((
                    SELECT SUM(CASE
                        WHEN anterior.tipo = "receita" THEN anterior.valor
                        WHEN anterior.tipo = "despesa" THEN -anterior.valor
                        ELSE 0
                    END)
                    FROM hc_lancamento anterior
                    WHERE anterior.id_conta = c.id
                      AND anterior.status = "ativo"
                      AND anterior.data_movimento < :data_inicial
                      AND NOT EXISTS (
                          SELECT 1
                          FROM hc_categoria saldo_categoria
                          WHERE saldo_categoria.id = anterior.id_categoria
                            AND saldo_categoria.nome = "Saldo Anterior"
                      )
                ), 0)
            ), 0) AS saldo_anterior
             FROM hc_conta c'
             . ($saldoAnteriorWhere !== [] ? ' WHERE ' . implode(' AND ', $saldoAnteriorWhere) : '')
        );
        $saldoAnteriorStmt->execute($saldoAnteriorParams);
        $saldoAnterior = round((float)$saldoAnteriorStmt->fetchColumn(), 2);

        $contasStmt = $db->prepare(
            'SELECT c.id, c.nome AS conta_nome, b.nome AS banco_nome,
                COUNT(l.id) AS quantidade,
                COALESCE(SUM(CASE WHEN l.tipo = "receita" THEN l.valor ELSE 0 END), 0) AS receitas,
                COALESCE(SUM(CASE WHEN l.tipo = "despesa" THEN l.valor ELSE 0 END), 0) AS despesas
             FROM hc_lancamento l
             INNER JOIN hc_conta c ON c.id = l.id_conta
             INNER JOIN hc_banco b ON b.id = c.id_banco
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY c.id, c.nome, b.nome
             ORDER BY b.nome, c.nome'
        );
        $contasStmt->execute($params);
        $contas = $contasStmt->fetchAll() ?: [];

        $categoriasStmt = $db->prepare(
            'SELECT l.tipo, l.id_categoria,
                COALESCE(cat.nome, "Sem categoria") AS categoria_nome,
                cat.cor AS categoria_cor,
                COUNT(l.id) AS quantidade,
                COALESCE(SUM(l.valor), 0) AS total
             FROM hc_lancamento l
             LEFT JOIN hc_categoria cat ON cat.id = l.id_categoria
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY l.tipo, l.id_categoria, cat.nome, cat.cor
             ORDER BY FIELD(l.tipo, "receita", "despesa"), categoria_nome'
        );
        $categoriasStmt->execute($params);
        $categorias = $categoriasStmt->fetchAll() ?: [];

        $receitas = round(array_sum(array_map(static fn(array $conta): float => (float)$conta['receitas'], $contas)), 2);
        $despesas = round(array_sum(array_map(static fn(array $conta): float => (float)$conta['despesas'], $contas)), 2);

        return [
            'contas' => $contas,
            'categorias' => $categorias,
            'totais' => [
                'quantidade' => array_sum(array_map(static fn(array $conta): int => (int)$conta['quantidade'], $contas)),
                'saldo_anterior' => $saldoAnterior,
                'receitas' => $receitas,
                'despesas' => $despesas,
                'resultado' => round($saldoAnterior + $receitas - $despesas, 2),
            ],
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getIdConta(): ?int { return $this->idConta; }
    public function getIdCategoria(): ?int { return $this->idCategoria; }
    public function getIdOperacao(): ?int { return $this->idOperacao; }
    public function getDataMovimento(): ?string { return $this->dataMovimento; }
    public function getDescricao(): ?string { return $this->descricao; }
    public function getTipo(): string { return $this->tipo; }
    public function getImpactaResultado(): int { return $this->impactaResultado; }
    public function getPapel(): ?string { return $this->papel; }
    public function getValor(): float { return $this->valor; }
    public function getStatus(): string { return $this->status; }
    public function getObservacao(): ?string { return $this->observacao; }

    public function setIdUsuario(int $idUsuario): void { $this->idUsuario = $idUsuario; }
    public function setIdConta(int $idConta): void { $this->idConta = $idConta; }
    public function setIdCategoria(?int $idCategoria): void { $this->idCategoria = $idCategoria ?: null; }
    public function setIdOperacao(?int $idOperacao): void { $this->idOperacao = $idOperacao ?: null; }
    public function setDataMovimento(string $dataMovimento): void
    {
        $valor = str_replace('T', ' ', trim($dataMovimento));
        foreach (['!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d'] as $formato) {
            $date = DateTimeImmutable::createFromFormat($formato, $valor);
            $erros = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($erros === false || ($erros['warning_count'] === 0 && $erros['error_count'] === 0))) {
                $this->dataMovimento = $date->format('Y-m-d H:i:s');
                return;
            }
        }

        throw new InvalidArgumentException('Data e hora do movimento invalidas.');
    }
    public function setDescricao(string $descricao): void { $this->descricao = trim($descricao); }
    public function setTipo(string $tipo): void { $this->tipo = in_array($tipo, ['receita', 'despesa'], true) ? $tipo : 'despesa'; }
    public function setImpactaResultado(int|bool $impactaResultado): void { $this->impactaResultado = $impactaResultado ? 1 : 0; }
    public function setPapel(?string $papel): void { $this->papel = mb_substr(trim((string)$papel), 0, 30) ?: null; }
    public function setValor(float|string $valor): void { $this->valor = abs((float)str_replace(',', '.', (string)$valor)); }
    public function setStatus(string $status): void { $this->status = in_array($status, ['ativo', 'pendente', 'estornado'], true) ? $status : 'ativo'; }
    public function setObservacao(?string $observacao): void { $this->observacao = trim((string)$observacao) ?: null; }
}
