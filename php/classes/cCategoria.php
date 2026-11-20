<?php

require_once __DIR__ . '/cDataBase.php';

class cCategoria
{
    private ?int $id = null;
    private ?int $idUsuario = null;
    private string $tipo = 'despesa';
    private ?string $nome = null;
    private string $cor = '#6b7280';
    private string $icone = 'tag';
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
        $stmt = $db->prepare('SELECT * FROM hc_categoria WHERE id = :id AND id_usuario = :id_usuario LIMIT 1');
        $stmt->execute(['id' => $id, 'id_usuario' => $idUsuario]);

        if ($row = $stmt->fetch()) {
            $this->id = (int)$row['id'];
            $this->idUsuario = (int)$row['id_usuario'];
            $this->tipo = $row['tipo'];
            $this->nome = $row['nome'];
            $this->cor = $row['cor'];
            $this->icone = $row['icone'];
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
            'INSERT INTO hc_categoria (id_usuario, tipo, nome, cor, icone, ativo, criado_em, atualizado_em)
             VALUES (:id_usuario, :tipo, :nome, :cor, :icone, :ativo, NOW(), NOW())'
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
            'UPDATE hc_categoria SET tipo = :tipo, nome = :nome, cor = :cor, icone = :icone, ativo = :ativo, atualizado_em = NOW()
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
        $stmt = $db->prepare('DELETE FROM hc_categoria WHERE id = :id AND id_usuario = :id_usuario LIMIT 1');
        return $stmt->execute(['id' => $this->id, 'id_usuario' => $this->idUsuario]);
    }

    private function toArray(): array
    {
        return [
            'id_usuario' => $this->idUsuario,
            'tipo' => $this->tipo,
            'nome' => $this->nome,
            'cor' => $this->cor,
            'icone' => $this->icone,
            'ativo' => $this->ativo,
        ];
    }

    public function listar(int $idUsuario, array $filtros = []): array
    {
        $where = ['id_usuario = :id_usuario'];
        $params = ['id_usuario' => $idUsuario];

        if (!empty($filtros['busca'])) {
            $where[] = '(nome LIKE :busca_nome OR icone LIKE :busca_icone)';
            $busca = '%' . trim((string)$filtros['busca']) . '%';
            $params['busca_nome'] = $busca;
            $params['busca_icone'] = $busca;
        }

        if (in_array($filtros['tipo'] ?? '', ['receita', 'despesa'], true)) {
            $where[] = 'tipo = :tipo';
            $params['tipo'] = $filtros['tipo'];
        }

        if (in_array((string)($filtros['ativo'] ?? ''), ['0', '1'], true)) {
            $where[] = 'ativo = :ativo';
            $params['ativo'] = (int)$filtros['ativo'];
        }

        $orderBy = [
            'nome' => 'nome', 'tipo' => 'tipo', 'icone' => 'icone', 'ativo' => 'ativo',
        ][$filtros['ordenar'] ?? ''] ?? 'tipo, nome';
        $direction = ($filtros['direcao'] ?? '') === 'desc' ? 'DESC' : 'ASC';

        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT * FROM hc_categoria WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy . ' ' . $direction);
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    }

    public function listarAtivas(int $idUsuario): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT id, tipo, nome FROM hc_categoria WHERE id_usuario = :id_usuario AND ativo = 1 ORDER BY tipo, nome');
        $stmt->execute(['id_usuario' => $idUsuario]);

        return $stmt->fetchAll() ?: [];
    }

    public function existsForUser(int $id, int $idUsuario): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM hc_categoria WHERE id = :id AND id_usuario = :id_usuario');
        $stmt->execute(['id' => $id, 'id_usuario' => $idUsuario]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function getId(): ?int { return $this->id; }
    public function getTipo(): string { return $this->tipo; }
    public function getNome(): ?string { return $this->nome; }
    public function getCor(): string { return $this->cor; }
    public function getIcone(): string { return $this->icone; }
    public function getAtivo(): int { return $this->ativo; }

    public function setIdUsuario(int $idUsuario): void { $this->idUsuario = $idUsuario; }
    public function setTipo(string $tipo): void { $this->tipo = in_array($tipo, ['receita', 'despesa'], true) ? $tipo : 'despesa'; }
    public function setNome(string $nome): void { $this->nome = trim($nome); }
    public function setCor(string $cor): void { $this->cor = preg_match('/^#[0-9a-fA-F]{6}$/', $cor) ? $cor : '#6b7280'; }
    public function setIcone(string $icone): void { $this->icone = trim($icone) ?: 'tag'; }
    public function setAtivo(int $ativo): void { $this->ativo = $ativo ? 1 : 0; }
}
