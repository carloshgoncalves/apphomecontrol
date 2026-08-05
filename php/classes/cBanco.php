<?php

require_once __DIR__ . '/cDataBase.php';

class cBanco
{
    private ?int $id = null;
    private ?int $idUsuario = null;
    private ?string $nome = null;
    private ?string $codigo = null;
    private string $cor = '#28786b';
    private ?string $site = null;
    private int $ativo = 0;

    public function __construct(?int $id = null, ?int $idUsuario = null)
    {
        if ($id && $idUsuario) {
            $this->initById($id, $idUsuario);
        }
    }

    public function initById(int $id, ?int $idUsuario = null): void
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT * FROM hc_banco WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        if ($row = $stmt->fetch()) {
            $this->fill($row);
        }
    }

    private function fill(array $row): void
    {
        $this->id = (int)$row['id'];
        $this->idUsuario = (int)$row['id_usuario'];
        $this->nome = $row['nome'];
        $this->codigo = $row['codigo'];
        $this->cor = $row['cor'];
        $this->site = $row['site'];
        $this->ativo = (int)$row['ativo'];
    }

    public function save(): bool
    {
        return $this->id ? $this->update() : $this->insert();
    }

    private function insert(): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO hc_banco (id_usuario, nome, codigo, cor, site, ativo, criado_em, atualizado_em)
             VALUES (:id_usuario, :nome, :codigo, :cor, :site, :ativo, NOW(), NOW())'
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
            'UPDATE hc_banco SET nome = :nome, codigo = :codigo, cor = :cor, site = :site, ativo = :ativo, atualizado_em = NOW()
             WHERE id = :id'
        );

        return $stmt->execute($data);
    }

    public function delete(): bool
    {
        if (!$this->id || !$this->idUsuario) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare('DELETE FROM hc_banco WHERE id = :id LIMIT 1');
        return $stmt->execute(['id' => $this->id]);
    }

    private function toArray(): array
    {
        return [
            'id_usuario' => $this->idUsuario,
            'nome' => $this->nome,
            'codigo' => $this->codigo,
            'cor' => $this->cor,
            'site' => $this->site,
            'ativo' => $this->ativo,
        ];
    }

    public function listar(int $idUsuario, array $filtros = []): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filtros['busca'])) {
            $where[] = '(b.nome LIKE :busca_nome OR b.codigo LIKE :busca_codigo)';
            $busca = '%' . trim((string)$filtros['busca']) . '%';
            $params['busca_nome'] = $busca;
            $params['busca_codigo'] = $busca;
        }

        if (in_array((string)($filtros['ativo'] ?? ''), ['0', '1'], true)) {
            $where[] = 'b.ativo = :ativo';
            $params['ativo'] = (int)$filtros['ativo'];
        }

        $orderBy = [
            'nome' => 'b.nome', 'codigo' => 'b.codigo', 'contas' => 'total_contas', 'ativo' => 'b.ativo',
        ][$filtros['ordenar'] ?? ''] ?? 'b.nome';
        $direction = ($filtros['direcao'] ?? '') === 'desc' ? 'DESC' : 'ASC';

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT b.*,
                (SELECT COUNT(*) FROM hc_conta c WHERE c.id_banco = b.id) AS total_contas
             FROM hc_banco b
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY ' . $orderBy . ' ' . $direction
        );
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    }

    public function existsForUser(int $id, int $idUsuario): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM hc_banco WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function ativoParaUsuario(int $id, int $idUsuario): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM hc_banco WHERE id = :id AND ativo = 1');
        $stmt->execute(['id' => $id]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function listarAtivos(int $idUsuario): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT id, nome, codigo FROM hc_banco WHERE ativo = 1 ORDER BY nome');
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function getId(): ?int { return $this->id; }
    public function getNome(): ?string { return $this->nome; }
    public function getCodigo(): ?string { return $this->codigo; }
    public function getCor(): string { return $this->cor; }
    public function getSite(): ?string { return $this->site; }
    public function getAtivo(): int { return $this->ativo; }

    public function setIdUsuario(int $idUsuario): void { $this->idUsuario = $idUsuario; }
    public function setNome(string $nome): void { $this->nome = trim($nome); }
    public function setCodigo(?string $codigo): void { $this->codigo = trim((string)$codigo) ?: null; }
    public function setCor(string $cor): void { $this->cor = preg_match('/^#[0-9a-fA-F]{6}$/', $cor) ? $cor : '#28786b'; }
    public function setSite(?string $site): void { $this->site = trim((string)$site) ?: null; }
    public function setAtivo(int $ativo): void { $this->ativo = $ativo ? 1 : 0; }
}
