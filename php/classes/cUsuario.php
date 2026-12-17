<?php

require_once __DIR__ . '/cDataBase.php';

class cUsuario
{
    private ?int $id = null;
    private string $nome = '';
    private ?string $usuario = null;
    private ?string $senha = null;

    public function __construct(?int $id = null)
    {
        if ($id) {
            $this->initById($id);
        }
    }

    public function initById(int $id): void
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT id, nome, usuario, senha FROM hc_usuario WHERE id = :id');
        $stmt->execute(['id' => $id]);

        if ($row = $stmt->fetch()) {
            $this->id = (int)$row['id'];
            $this->nome = $row['nome'];
            $this->usuario = $row['usuario'];
            $this->senha = $row['senha'];
        }
    }

    public function initByUsuario(string $usuario): void
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT id, nome, usuario, senha FROM hc_usuario WHERE usuario = :usuario LIMIT 1');
        $stmt->execute(['usuario' => trim($usuario)]);

        if ($row = $stmt->fetch()) {
            $this->id = (int)$row['id'];
            $this->nome = $row['nome'];
            $this->usuario = $row['usuario'];
            $this->senha = $row['senha'];
        }
    }

    public function authenticate(string $usuario, string $senha): bool
    {
        $this->initByUsuario($usuario);

        return $this->id !== null && $this->senha !== null && password_verify($senha, $this->senha);
    }

    public function save(): bool
    {
        return $this->id ? $this->update() : $this->insert();
    }

    private function insert(): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO hc_usuario (nome, usuario, senha, criado_em, atualizado_em)
             VALUES (:nome, :usuario, :senha, NOW(), NOW())'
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
        $data = [
            'nome' => $this->nome,
            'usuario' => $this->usuario,
            'id' => $this->id,
        ];
        $data['id'] = $this->id;

        if ($this->senha !== null) {
            $data['senha'] = $this->senha;
            $stmt = $db->prepare(
                'UPDATE hc_usuario SET nome = :nome, usuario = :usuario, senha = :senha, atualizado_em = NOW() WHERE id = :id'
            );
        } else {
            $stmt = $db->prepare(
                'UPDATE hc_usuario SET nome = :nome, usuario = :usuario, atualizado_em = NOW() WHERE id = :id'
            );
        }

        return $stmt->execute($data);
    }

    public function delete(): bool
    {
        if (!$this->id) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare('DELETE FROM hc_usuario WHERE id = :id LIMIT 1');
        return $stmt->execute(['id' => $this->id]);
    }

    private function toArray(): array
    {
        return [
            'nome' => $this->nome,
            'usuario' => $this->usuario,
            'senha' => $this->senha,
        ];
    }

    public function listar(array $filtros = []): array
    {
        $orderBy = ['nome' => 'nome', 'usuario' => 'usuario', 'criado_em' => 'criado_em'][$filtros['ordenar'] ?? ''] ?? 'nome';
        $direction = ($filtros['direcao'] ?? '') === 'desc' ? 'DESC' : 'ASC';
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT id, nome, usuario, criado_em, atualizado_em FROM hc_usuario ORDER BY ' . $orderBy . ' ' . $direction);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    public function usuarioDisponivel(string $usuario, ?int $ignorarId = null): bool
    {
        $db = cDataBase::getConnection();
        $sql = 'SELECT COUNT(*) FROM hc_usuario WHERE usuario = :usuario';
        $params = ['usuario' => trim($usuario)];

        if ($ignorarId) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignorarId;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn() === 0;
    }

    public function listForSelection(): array
    {
        $db = cDataBase::getConnection();
        $stmt = $db->query('SELECT id, nome FROM hc_usuario ORDER BY nome, id');

        return $stmt->fetchAll() ?: [];
    }

    public function exists(int $id): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM hc_usuario WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return (int)$stmt->fetchColumn() === 1;
    }

    public function setNome(string $nome): void
    {
        $this->nome = trim($nome);
    }

    public function setUsuario(string $usuario): void
    {
        $this->usuario = trim($usuario);
    }

    public function setSenha(string $senha): void
    {
        $senha = trim($senha);
        if ($senha !== '') {
            $this->senha = password_hash($senha, PASSWORD_DEFAULT);
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function getUsuario(): ?string
    {
        return $this->usuario;
    }
}
