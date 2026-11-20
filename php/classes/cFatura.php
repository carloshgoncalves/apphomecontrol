<?php

require_once __DIR__ . '/cDataBase.php';

class cFatura
{
    private ?int $id = null;
    private ?int $idUsuario = null;
    private ?int $idContaCartao = null;
    private ?int $idImportacao = null;
    private ?string $competencia = null;
    private ?string $dataFechamento = null;
    private ?string $dataVencimento = null;
    private float $valorTotal = 0.0;
    private string $status = 'aberta';

    public function __construct(?int $id = null, ?int $idUsuario = null)
    {
        if ($id && $idUsuario) $this->initById($id, $idUsuario);
    }

    public function initById(int $id, ?int $idUsuario = null): void
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT * FROM hc_fatura WHERE id = :id AND id_usuario = :id_usuario LIMIT 1');
        $stmt->execute(['id' => $id, 'id_usuario' => $idUsuario]);
        if ($row = $stmt->fetch()) {
            $this->id = (int)$row['id'];
            $this->idUsuario = (int)$row['id_usuario'];
            $this->idContaCartao = (int)$row['id_conta_cartao'];
            $this->idImportacao = $row['id_importacao'] !== null ? (int)$row['id_importacao'] : null;
            $this->competencia = $row['competencia'];
            $this->dataFechamento = $row['data_fechamento'];
            $this->dataVencimento = $row['data_vencimento'];
            $this->valorTotal = (float)$row['valor_total'];
            $this->status = $row['status'];
        }
    }

    public function save(): bool { return $this->id ? $this->update() : $this->insert(); }

    private function insert(): bool
    {
        $this->validateCardAccount();
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('INSERT INTO hc_fatura (id_usuario, id_conta_cartao, id_importacao, competencia, data_fechamento, data_vencimento, valor_total, status, criado_em, atualizado_em) VALUES (:id_usuario, :id_conta_cartao, :id_importacao, :competencia, :data_fechamento, :data_vencimento, :valor_total, :status, NOW(), NOW())');
        $ok = $stmt->execute($this->toArray());
        if ($ok) $this->id = (int)$db->lastInsertId();
        return $ok;
    }

    private function update(): bool
    {
        if (!$this->id) return false;
        $this->validateCardAccount();
        $data = $this->toArray();
        $data['id'] = $this->id;
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('UPDATE hc_fatura SET id_conta_cartao = :id_conta_cartao, id_importacao = :id_importacao, competencia = :competencia, data_fechamento = :data_fechamento, data_vencimento = :data_vencimento, valor_total = :valor_total, status = :status, atualizado_em = NOW() WHERE id = :id AND id_usuario = :id_usuario');
        return $stmt->execute($data);
    }

    public function delete(): bool
    {
        if (!$this->id || !$this->idUsuario || $this->status === 'paga') return false;
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('DELETE FROM hc_fatura WHERE id = :id AND id_usuario = :id_usuario');
        $stmt->execute(['id' => $this->id, 'id_usuario' => $this->idUsuario]);
        return $stmt->rowCount() === 1;
    }

    private function toArray(): array
    {
        return ['id_usuario' => $this->idUsuario, 'id_conta_cartao' => $this->idContaCartao, 'id_importacao' => $this->idImportacao, 'competencia' => $this->competencia, 'data_fechamento' => $this->dataFechamento, 'data_vencimento' => $this->dataVencimento, 'valor_total' => $this->valorTotal, 'status' => $this->status];
    }

    private function validateCardAccount(): void
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM hc_conta WHERE id = :id AND id_usuario = :id_usuario AND tipo = "cartao_credito"');
        $stmt->execute(['id' => $this->idContaCartao, 'id_usuario' => $this->idUsuario]);
        if ((int)$stmt->fetchColumn() !== 1) throw new RuntimeException('A fatura exige uma conta do tipo cartao de credito.');
    }

    public function listar(int $idUsuario, bool $somenteAbertas = false): array
    {
        $db = cDataBase::getConnection();
        $sql = 'SELECT f.*, c.nome AS conta_nome, COALESCE(SUM(fp.valor), 0) AS valor_pago FROM hc_fatura f INNER JOIN hc_conta c ON c.id = f.id_conta_cartao LEFT JOIN hc_fatura_pagamento fp ON fp.id_fatura = f.id WHERE f.id_usuario = :id_usuario';
        if ($somenteAbertas) $sql .= ' AND f.status IN ("aberta", "fechada")';
        $sql .= ' GROUP BY f.id ORDER BY f.competencia DESC, f.data_vencimento DESC';
        $stmt = $db->prepare($sql);
        $stmt->execute(['id_usuario' => $idUsuario]);
        return $stmt->fetchAll() ?: [];
    }

    public function attachImport(int $idImportacao, int $idUsuario): bool
    {
        if (!$this->id || $this->idUsuario !== $idUsuario) return false;
        $db = cDataBase::getConnection();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare('UPDATE hc_fatura SET id_importacao = :id_importacao, atualizado_em = NOW() WHERE id = :id AND id_usuario = :id_usuario');
            $stmt->execute(['id_importacao' => $idImportacao, 'id' => $this->id, 'id_usuario' => $idUsuario]);
            $db->prepare('UPDATE hc_extrato_item SET id_fatura = :id_fatura WHERE id_importacao = :id_importacao')->execute(['id_fatura' => $this->id, 'id_importacao' => $idImportacao]);
            $db->commit();
            return true;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function getId(): ?int { return $this->id; }
    public function getIdContaCartao(): ?int { return $this->idContaCartao; }
    public function getCompetencia(): ?string { return $this->competencia; }
    public function getDataFechamento(): ?string { return $this->dataFechamento; }
    public function getDataVencimento(): ?string { return $this->dataVencimento; }
    public function getValorTotal(): float { return $this->valorTotal; }
    public function getStatus(): string { return $this->status; }
    public function setIdUsuario(int $id): void { $this->idUsuario = $id; }
    public function setIdContaCartao(int $id): void { $this->idContaCartao = $id; }
    public function setIdImportacao(?int $id): void { $this->idImportacao = $id ?: null; }
    public function setCompetencia(string $value): void { if (!preg_match('/^\d{4}-\d{2}$/', $value)) throw new InvalidArgumentException('Competencia invalida.'); $this->competencia = $value; }
    public function setDataFechamento(string $value): void { $this->dataFechamento = $value; }
    public function setDataVencimento(string $value): void { $this->dataVencimento = $value; }
    public function setValorTotal(float|string $value): void { $this->valorTotal = abs((float)str_replace(',', '.', (string)$value)); }
    public function setStatus(string $value): void { $this->status = in_array($value, ['aberta', 'fechada', 'paga', 'estornada'], true) ? $value : 'aberta'; }
}
