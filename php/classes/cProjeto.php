<?php

require_once __DIR__ . '/cDataBase.php';

class cProjeto
{
    private ?int $id = null;
    private ?int $idUsuario = null;
    private ?int $idResponsavel = null;
    private string $nome = '';
    private string $tempoPrevisto = '';
    private int $ordemPrioridade = 1;
    private float $valorPrevisto = 0.0;
    private string $dataCriacao;
    private string $situacao = 'criada';

    public function __construct(?int $id = null)
    {
        $this->dataCriacao = date('Y-m-d');

        if ($id !== null && $id > 0) {
            $this->initById($id);
        }
    }

    public function initById(int $id): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare('SELECT * FROM hc_projeto WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return false;
        }

        $this->id = (int)$row['id'];
        $this->idUsuario = (int)$row['id_usuario'];
        $this->idResponsavel = $row['id_responsavel'] !== null ? (int)$row['id_responsavel'] : null;
        $this->nome = $row['nome'];
        $this->tempoPrevisto = $row['tempo_previsto'];
        $this->ordemPrioridade = (int)$row['ordem_prioridade'];
        $this->valorPrevisto = (float)$row['valor_previsto'];
        $this->dataCriacao = $row['data_criacao'];
        $this->situacao = $row['situacao'];

        return true;
    }

    public function save(): bool
    {
        return $this->id !== null ? $this->update() : $this->insert();
    }

    private function insert(): bool
    {
        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO hc_projeto
                (id_usuario, id_responsavel, nome, tempo_previsto, ordem_prioridade, valor_previsto, data_criacao, situacao, criado_em, atualizado_em)
             VALUES
                (:id_usuario, :id_responsavel, :nome, :tempo_previsto, :ordem_prioridade, :valor_previsto, :data_criacao, :situacao, NOW(), NOW())'
        );
        $saved = $stmt->execute($this->toArray());

        if ($saved) {
            $this->id = (int)$db->lastInsertId();
        }

        return $saved;
    }

    private function update(): bool
    {
        $db = cDataBase::getConnection();
        $data = $this->toArray();
        unset($data['id_usuario']);
        $data['id'] = $this->id;
        $stmt = $db->prepare(
            'UPDATE hc_projeto
             SET nome = :nome,
                 tempo_previsto = :tempo_previsto,
                 id_responsavel = :id_responsavel,
                 ordem_prioridade = :ordem_prioridade,
                 valor_previsto = :valor_previsto,
                 data_criacao = :data_criacao,
                 situacao = :situacao,
                 atualizado_em = NOW()
             WHERE id = :id'
        );

        return $stmt->execute($data);
    }

    public function delete(): bool
    {
        if ($this->id === null) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare('DELETE FROM hc_projeto WHERE id = :id');
        $stmt->execute(['id' => $this->id]);

        return $stmt->rowCount() === 1;
    }

    public function listAll(array $filters = []): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['busca'])) {
            $where[] = '(p.nome LIKE :busca_nome OR p.tempo_previsto LIKE :busca_tempo)';
            $search = '%' . trim((string)$filters['busca']) . '%';
            $params['busca_nome'] = $search;
            $params['busca_tempo'] = $search;
        }

        if (($filters['situacao'] ?? '') === 'nao_concluidos') {
            $where[] = 'p.situacao <> :situacao_concluida';
            $params['situacao_concluida'] = 'concluida';
        } elseif (in_array($filters['situacao'] ?? '', self::getSituations(), true)) {
            $where[] = 'p.situacao = :situacao';
            $params['situacao'] = $filters['situacao'];
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT p.*, u.nome AS responsavel_nome
             FROM hc_projeto p
             LEFT JOIN hc_usuario u ON u.id = p.id_responsavel
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.situacao = "concluida" ASC, p.ordem_prioridade ASC, p.data_criacao DESC, p.id DESC'
        );
        $stmt->execute($params);

        $projects = $stmt->fetchAll() ?: [];
        $types = $this->calculateHierarchyTypes($db);

        foreach ($projects as &$project) {
            $project['tipo'] = $types[(int)$project['id']] ?? 'projeto';
        }
        unset($project);

        return $projects;
    }

    public static function getTypeLabel(string $type): string
    {
        return [
            'projeto' => 'Projeto',
            'tarefa' => 'Tarefa',
            'subtarefa' => 'Subtarefa',
        ][$type] ?? 'Projeto';
    }

    public function listTasks(): array
    {
        return array_values(array_filter(
            $this->listAll(),
            static fn(array $project): bool => in_array($project['tipo'], ['tarefa', 'subtarefa'], true)
        ));
    }

    private function calculateHierarchyTypes(PDO $db): array
    {
        $projectIds = array_map(
            'intval',
            $db->query('SELECT id FROM hc_projeto')->fetchAll(PDO::FETCH_COLUMN) ?: []
        );
        $relations = $db->query(
            'SELECT id_projeto_pai, id_subprojeto FROM hc_projeto_subprojeto'
        )->fetchAll() ?: [];
        $children = [];
        $incoming = array_fill_keys($projectIds, 0);
        $depths = array_fill_keys($projectIds, 0);

        foreach ($relations as $relation) {
            $parentId = (int)$relation['id_projeto_pai'];
            $childId = (int)$relation['id_subprojeto'];
            $children[$parentId][] = $childId;
            $incoming[$childId] = ($incoming[$childId] ?? 0) + 1;
        }

        $pending = [];
        foreach ($projectIds as $projectId) {
            if (($incoming[$projectId] ?? 0) === 0) {
                $pending[] = $projectId;
            }
        }

        for ($position = 0; isset($pending[$position]); $position++) {
            $parentId = $pending[$position];
            foreach ($children[$parentId] ?? [] as $childId) {
                $depths[$childId] = max($depths[$childId] ?? 0, $depths[$parentId] + 1);
                $incoming[$childId]--;
                if ($incoming[$childId] === 0) {
                    $pending[] = $childId;
                }
            }
        }

        $types = [];
        foreach ($projectIds as $projectId) {
            $depth = $depths[$projectId] ?? 0;
            if (($incoming[$projectId] ?? 0) > 0) {
                $depth = max(2, $depth);
            }
            $types[$projectId] = $depth === 0 ? 'projeto' : ($depth === 1 ? 'tarefa' : 'subtarefa');
        }

        return $types;
    }

    public function listAttachments(): array
    {
        if ($this->id === null) {
            return [];
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT * FROM hc_projeto_anexo WHERE id_projeto = :id_projeto ORDER BY criado_em DESC, id DESC'
        );
        $stmt->execute(['id_projeto' => $this->id]);

        return $stmt->fetchAll() ?: [];
    }

    public function getAttachment(int $attachmentId): ?array
    {
        if ($this->id === null || $attachmentId <= 0) {
            return null;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT * FROM hc_projeto_anexo WHERE id = :id AND id_projeto = :id_projeto LIMIT 1'
        );
        $stmt->execute(['id' => $attachmentId, 'id_projeto' => $this->id]);
        $attachment = $stmt->fetch();

        return $attachment ?: null;
    }

    public function addAttachment(
        string $originalName,
        string $storedName,
        string $mimeType,
        string $extension,
        int $size
    ): bool {
        if ($this->id === null) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'INSERT INTO hc_projeto_anexo
                (id_projeto, nome_original, nome_arquivo, mime_type, extensao, tamanho, criado_em)
             VALUES
                (:id_projeto, :nome_original, :nome_arquivo, :mime_type, :extensao, :tamanho, NOW())'
        );

        return $stmt->execute([
            'id_projeto' => $this->id,
            'nome_original' => $originalName,
            'nome_arquivo' => $storedName,
            'mime_type' => $mimeType,
            'extensao' => $extension,
            'tamanho' => max(0, $size),
        ]);
    }

    public function deleteAttachment(int $attachmentId): bool
    {
        if ($this->id === null || $attachmentId <= 0) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'DELETE FROM hc_projeto_anexo WHERE id = :id AND id_projeto = :id_projeto'
        );
        $stmt->execute(['id' => $attachmentId, 'id_projeto' => $this->id]);

        return $stmt->rowCount() === 1;
    }

    public function listSubprojects(): array
    {
        if ($this->id === null) {
            return [];
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT ps.*,
                    ps.ordem_prioridade AS prioridade_relacao,
                    p.nome,
                    p.situacao,
                    p.ordem_prioridade AS prioridade_projeto
             FROM hc_projeto_subprojeto ps
             INNER JOIN hc_projeto p ON p.id = ps.id_subprojeto
             WHERE ps.id_projeto_pai = :id_projeto
             ORDER BY ps.ordem_prioridade ASC, p.ordem_prioridade ASC, p.nome ASC'
        );
        $stmt->execute(['id_projeto' => $this->id]);

        return $stmt->fetchAll() ?: [];
    }

    public function listAvailableSubprojects(): array
    {
        if ($this->id === null) {
            return [];
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'SELECT p.id, p.nome, p.situacao, p.ordem_prioridade
             FROM hc_projeto p
             WHERE p.id <> :id_projeto
               AND NOT EXISTS (
                   SELECT 1
                   FROM hc_projeto_subprojeto ps
                   WHERE ps.id_projeto_pai = :id_projeto_relacao
                     AND ps.id_subprojeto = p.id
               )
             ORDER BY p.ordem_prioridade ASC, p.nome ASC'
        );
        $stmt->execute([
            'id_projeto' => $this->id,
            'id_projeto_relacao' => $this->id,
        ]);

        $projects = $stmt->fetchAll() ?: [];

        return array_values(array_filter(
            $projects,
            fn(array $project): bool => !$this->wouldCreateDependencyCycle((int)$project['id'])
        ));
    }

    public function addSubproject(int $subprojectId, string $dependencyStatus, int $priority): bool
    {
        if (
            $this->id === null
            || $subprojectId <= 0
            || $subprojectId === $this->id
            || !in_array($dependencyStatus, self::getDependencyStatuses(), true)
            || $this->wouldCreateDependencyCycle($subprojectId)
        ) {
            return false;
        }

        $db = cDataBase::getConnection();
        $exists = $db->prepare('SELECT id FROM hc_projeto WHERE id = :id LIMIT 1');
        $exists->execute(['id' => $subprojectId]);
        if (!$exists->fetchColumn()) {
            return false;
        }

        try {
            $stmt = $db->prepare(
                'INSERT INTO hc_projeto_subprojeto
                    (id_projeto_pai, id_subprojeto, ordem_prioridade, status_dependencia, criado_em, atualizado_em)
                 VALUES
                    (:id_projeto_pai, :id_subprojeto, :ordem_prioridade, :status_dependencia, NOW(), NOW())'
            );

            return $stmt->execute([
                'id_projeto_pai' => $this->id,
                'id_subprojeto' => $subprojectId,
                'ordem_prioridade' => max(1, $priority),
                'status_dependencia' => $dependencyStatus,
            ]);
        } catch (PDOException $exception) {
            if ((string)$exception->getCode() === '23000') {
                return false;
            }
            throw $exception;
        }
    }

    public function updateSubprojectStatus(int $relationId, string $dependencyStatus, int $priority): bool
    {
        if (
            $this->id === null
            || $relationId <= 0
            || !in_array($dependencyStatus, self::getDependencyStatuses(), true)
        ) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'UPDATE hc_projeto_subprojeto
             SET ordem_prioridade = :ordem_prioridade,
                 status_dependencia = :status_dependencia,
                 atualizado_em = NOW()
             WHERE id = :id AND id_projeto_pai = :id_projeto_pai'
        );
        $stmt->execute([
            'ordem_prioridade' => max(1, $priority),
            'status_dependencia' => $dependencyStatus,
            'id' => $relationId,
            'id_projeto_pai' => $this->id,
        ]);

        if ($stmt->rowCount() === 1) {
            return true;
        }

        $exists = $db->prepare(
            'SELECT id FROM hc_projeto_subprojeto WHERE id = :id AND id_projeto_pai = :id_projeto_pai LIMIT 1'
        );
        $exists->execute(['id' => $relationId, 'id_projeto_pai' => $this->id]);

        return (bool)$exists->fetchColumn();
    }

    public function deleteSubproject(int $relationId): bool
    {
        if ($this->id === null || $relationId <= 0) {
            return false;
        }

        $db = cDataBase::getConnection();
        $stmt = $db->prepare(
            'DELETE FROM hc_projeto_subprojeto WHERE id = :id AND id_projeto_pai = :id_projeto_pai'
        );
        $stmt->execute(['id' => $relationId, 'id_projeto_pai' => $this->id]);

        return $stmt->rowCount() === 1;
    }

    public static function getDependencyStatuses(): array
    {
        return ['planejada', 'aguardando', 'liberada', 'bloqueada', 'concluida'];
    }

    public static function getDependencyStatusLabel(string $status): string
    {
        return [
            'planejada' => 'Planejada',
            'aguardando' => 'Aguardando',
            'liberada' => 'Liberada',
            'bloqueada' => 'Bloqueada',
            'concluida' => 'Concluída',
        ][$status] ?? 'Planejada';
    }

    private function wouldCreateDependencyCycle(int $subprojectId): bool
    {
        if ($this->id === null || $subprojectId === $this->id) {
            return true;
        }

        $db = cDataBase::getConnection();
        $rows = $db->query(
            'SELECT id_projeto_pai, id_subprojeto FROM hc_projeto_subprojeto'
        )->fetchAll() ?: [];
        $connections = [];

        foreach ($rows as $row) {
            $connections[(int)$row['id_projeto_pai']][] = (int)$row['id_subprojeto'];
        }

        $pending = [$subprojectId];
        $visited = [];

        while ($pending !== []) {
            $current = array_pop($pending);
            if ($current === $this->id) {
                return true;
            }
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;
            foreach ($connections[$current] ?? [] as $next) {
                $pending[] = $next;
            }
        }

        return false;
    }

    public static function getSituations(): array
    {
        return ['criada', 'em_andamento', 'planejar', 'orcamento', 'concluida'];
    }

    public static function getSituationLabel(string $situation): string
    {
        return [
            'criada' => 'Criada',
            'em_andamento' => 'Em andamento',
            'planejar' => 'Planejar',
            'orcamento' => 'Orçamento',
            'concluida' => 'Concluída',
        ][$situation] ?? 'Criada';
    }

    private function toArray(): array
    {
        return [
            'id_usuario' => $this->idUsuario,
            'id_responsavel' => $this->idResponsavel,
            'nome' => $this->nome,
            'tempo_previsto' => $this->tempoPrevisto,
            'ordem_prioridade' => $this->ordemPrioridade,
            'valor_previsto' => $this->valorPrevisto,
            'data_criacao' => $this->dataCriacao,
            'situacao' => $this->situacao,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function getNome(): string { return $this->nome; }
    public function getIdResponsavel(): ?int { return $this->idResponsavel; }
    public function getTempoPrevisto(): string { return $this->tempoPrevisto; }
    public function getOrdemPrioridade(): int { return $this->ordemPrioridade; }
    public function getValorPrevisto(): float { return $this->valorPrevisto; }
    public function getDataCriacao(): string { return $this->dataCriacao; }
    public function getSituacao(): string { return $this->situacao; }

    public function setIdUsuario(int $idUsuario): void { $this->idUsuario = $idUsuario; }
    public function setIdResponsavel(?int $idResponsavel): void { $this->idResponsavel = $idResponsavel && $idResponsavel > 0 ? $idResponsavel : null; }
    public function setNome(string $nome): void { $this->nome = trim($nome); }
    public function setTempoPrevisto(string $tempoPrevisto): void { $this->tempoPrevisto = trim($tempoPrevisto); }
    public function setOrdemPrioridade(int $ordemPrioridade): void { $this->ordemPrioridade = max(1, $ordemPrioridade); }
    public function setValorPrevisto(float|string $valorPrevisto): void
    {
        $value = trim((string)$valorPrevisto);
        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }
        $this->valorPrevisto = max(0, (float)$value);
    }
    public function setDataCriacao(string $dataCriacao): void
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dataCriacao);
        $this->dataCriacao = $date && $date->format('Y-m-d') === $dataCriacao ? $dataCriacao : date('Y-m-d');
    }
    public function setSituacao(string $situacao): void
    {
        $this->situacao = in_array($situacao, self::getSituations(), true) ? $situacao : 'criada';
    }
}
