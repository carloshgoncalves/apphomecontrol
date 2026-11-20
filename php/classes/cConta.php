<?php

require_once __DIR__ . '/cDataBase.php';

class cConta
{
    private ?int $id = null;
    private ?int $idUsuario = null;
    private ?int $idBanco = null;
    private ?string $nome = null;
    private string $tipo = 'corrente';
    private ?string $agencia = null;
    private ?string $numero = null;
    private float $saldoInicial = 0.0;
    private string $cor = '#28786b';
    private int $ativo = 1;

    public function __construct(?int $id = null, ?int $idUsuario = null)
    {
        if ($id && $idUsuario) {
            $this->initById($id, $idUsuario);
        }
    }

    public function initById(int $id, ?int $idUsuario = null): void
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT * FROM hc_conta WHERE id = :id AND id_usuario = :id_usuario LIMIT 1');
        $stmt->execute(['id' => $id, 'id_usuario' => $idUsuario]);

        if ($row = $stmt->fetch()) {
            $this->id = (int)$row['id'];
            $this->idUsuario = (int)$row['id_usuario'];
            $this->idBanco = (int)$row['id_banco'];
            $this->nome = $row['nome'];
            $this->tipo = $row['tipo'];
            $this->agencia = $row['agencia'];
            $this->numero = $row['numero'];
            $this->saldoInicial = (float)$row['saldo_inicial'];
            $this->cor = $row['cor'];
            $this->ativo = (int)$row['ativo'];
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
            'INSERT INTO hc_conta (id_usuario, id_banco, nome, tipo, agencia, numero, saldo_inicial, cor, ativo, criado_em, atualizado_em)
             VALUES (:id_usuario, :id_banco, :nome, :tipo, :agencia, :numero, :saldo_inicial, :cor, :ativo, NOW(), NOW())'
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
        $data['id'] = $this->id;

        $stmt = $db->prepare(
            'UPDATE hc_conta SET id_banco = :id_banco, nome = :nome, tipo = :tipo, agencia = :agencia, numero = :numero,
                saldo_inicial = :saldo_inicial, cor = :cor, ativo = :ativo, atualizado_em = NOW()
             WHERE id = :id AND id_usuario = :id_usuario'
        );

        return $stmt->execute($data);
    }

    public function delete(): bool
    {
        if (!$this->id || !$this->idUsuario) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare('DELETE FROM hc_conta WHERE id = :id AND id_usuario = :id_usuario LIMIT 1');
        return $stmt->execute(['id' => $this->id, 'id_usuario' => $this->idUsuario]);
    }

    private function toArray(): array
    {
        return [
            'id_usuario' => $this->idUsuario,
            'id_banco' => $this->idBanco,
            'nome' => $this->nome,
            'tipo' => $this->tipo,
            'agencia' => $this->agencia,
            'numero' => $this->numero,
            'saldo_inicial' => $this->saldoInicial,
            'cor' => $this->cor,
            'ativo' => $this->ativo,
        ];
    }

    public function listar(int $idUsuario, array $filtros = []): array
    {
        $where = ['c.id_usuario = :id_usuario'];
        $params = ['id_usuario' => $idUsuario];

        if (!empty($filtros['busca'])) {
            $where[] = '(c.nome LIKE :busca_conta OR b.nome LIKE :busca_banco OR c.agencia LIKE :busca_agencia OR c.numero LIKE :busca_numero)';
            $busca = '%' . trim((string)$filtros['busca']) . '%';
            $params['busca_conta'] = $busca;
            $params['busca_banco'] = $busca;
            $params['busca_agencia'] = $busca;
            $params['busca_numero'] = $busca;
        }

        if (!empty($filtros['id_banco'])) {
            $where[] = 'c.id_banco = :id_banco';
            $params['id_banco'] = (int)$filtros['id_banco'];
        }

        if (in_array($filtros['tipo'] ?? '', ['corrente', 'poupanca', 'carteira', 'investimento', 'cartao_credito', 'emprestimo', 'outro'], true)) {
            $where[] = 'c.tipo = :tipo';
            $params['tipo'] = $filtros['tipo'];
        }

        if (in_array((string)($filtros['ativo'] ?? ''), ['0', '1'], true)) {
            $where[] = 'c.ativo = :ativo';
            $params['ativo'] = (int)$filtros['ativo'];
        }

        $orderBy = [
            'nome' => 'c.nome', 'banco' => 'b.nome', 'tipo' => 'c.tipo', 'ativo' => 'c.ativo', 'saldo' => 'saldo_atual',
        ][$filtros['ordenar'] ?? ''] ?? 'c.nome';
        $direction = ($filtros['direcao'] ?? '') === 'desc' ? 'DESC' : 'ASC';

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            "SELECT c.*, b.nome AS banco_nome,
                c.saldo_inicial + COALESCE((
                    SELECT SUM(CASE
                        WHEN l.tipo = 'receita' THEN l.valor
                        WHEN l.tipo = 'despesa' THEN -l.valor
                        ELSE 0
                    END)
                    FROM hc_lancamento l
                    WHERE l.id_conta = c.id AND l.status = 'ativo'
                ), 0) AS saldo_atual
             FROM hc_conta c
             INNER JOIN hc_banco b ON b.id = c.id_banco
             WHERE " . implode(' AND ', $where) . "
             ORDER BY " . $orderBy . " " . $direction
        );
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    }

    public function listarAtivas(int $idUsuario): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT id, id_banco, nome, tipo, agencia FROM hc_conta WHERE id_usuario = :id_usuario AND ativo = 1 ORDER BY nome');
        $stmt->execute(['id_usuario' => $idUsuario]);

        return $stmt->fetchAll() ?: [];
    }

    public function listarAgenciasPorBanco(int $idUsuario): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            "SELECT DISTINCT id_banco, agencia
             FROM hc_conta
             WHERE id_usuario = :id_usuario AND agencia IS NOT NULL AND TRIM(agencia) <> ''
             ORDER BY id_banco, agencia"
        );
        $stmt->execute(['id_usuario' => $idUsuario]);

        return $stmt->fetchAll() ?: [];
    }

    public function existsForUser(int $id, int $idUsuario): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM hc_conta WHERE id = :id AND id_usuario = :id_usuario');
        $stmt->execute(['id' => $id, 'id_usuario' => $idUsuario]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function ativaParaUsuario(int $id, int $idUsuario): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM hc_conta WHERE id = :id AND id_usuario = :id_usuario AND ativo = 1');
        $stmt->execute(['id' => $id, 'id_usuario' => $idUsuario]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function getId(): ?int { return $this->id; }
    public function getIdBanco(): ?int { return $this->idBanco; }
    public function getNome(): ?string { return $this->nome; }
    public function getTipo(): string { return $this->tipo; }
    public function getAgencia(): ?string { return $this->agencia; }
    public function getNumero(): ?string { return $this->numero; }
    public function getSaldoInicial(): float { return $this->saldoInicial; }
    public function getCor(): string { return $this->cor; }
    public function getAtivo(): int { return $this->ativo; }

    public function setIdUsuario(int $idUsuario): void { $this->idUsuario = $idUsuario; }
    public function setIdBanco(int $idBanco): void { $this->idBanco = $idBanco; }
    public function setNome(string $nome): void { $this->nome = trim($nome); }
    public function setTipo(string $tipo): void { $this->tipo = in_array($tipo, ['corrente', 'poupanca', 'carteira', 'investimento', 'cartao_credito', 'emprestimo', 'outro'], true) ? $tipo : 'corrente'; }
    public function setAgencia(?string $agencia): void { $this->agencia = trim((string)$agencia); }
    public function setNumero(?string $numero): void { $this->numero = trim((string)$numero) ?: null; }
    public function setSaldoInicial(float|string $saldoInicial): void { $this->saldoInicial = (float)str_replace(',', '.', (string)$saldoInicial); }
    public function setCor(string $cor): void { $this->cor = preg_match('/^#[0-9a-fA-F]{6}$/', $cor) ? $cor : '#28786b'; }
    public function setAtivo(int $ativo): void { $this->ativo = $ativo ? 1 : 0; }
}
