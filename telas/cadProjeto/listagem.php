<?php

$titulo = 'Projetos da família';

require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$requestedSituation = is_string($_GET['situacao'] ?? null) ? $_GET['situacao'] : '';
$allowedSituationFilters = array_merge(['nao_concluidos', 'todas'], cProjeto::getSituations());
$filters = [
    'busca' => is_string($_GET['busca'] ?? null) ? $_GET['busca'] : '',
    'situacao' => in_array($requestedSituation, $allowedSituationFilters, true) && $requestedSituation !== ''
        ? $requestedSituation
        : 'nao_concluidos',
];
$projects = (new cProjeto())->listAll($filters);
?>
<form class="filters panel projeto-filtros" method="get" action="<?php echo appUrl('projetos'); ?>">
    <input type="hidden" name="r" value="projetos">
    <input name="busca" placeholder="Buscar projeto ou tempo previsto" value="<?php echo e($filters['busca']); ?>">
    <select name="situacao">
        <option value="nao_concluidos" <?php echo $filters['situacao'] === 'nao_concluidos' ? 'selected' : ''; ?>>Não concluídos</option>
        <?php foreach (cProjeto::getSituations() as $situation): ?>
            <option value="<?php echo e($situation); ?>" <?php echo $filters['situacao'] === $situation ? 'selected' : ''; ?>>
                <?php echo e(cProjeto::getSituationLabel($situation)); ?>
            </option>
        <?php endforeach; ?>
        <option value="todas" <?php echo $filters['situacao'] === 'todas' ? 'selected' : ''; ?>>Todas as situações</option>
    </select>
    <button>Filtrar</button>
    <a class="button primary" href="<?php echo appUrl('projetos/novo'); ?>">Novo projeto</a>
</form>

<?php if ($projects === []): ?>
    <section class="panel empty-state">
        <strong>Nenhum projeto encontrado.</strong>
        <p>Altere os filtros ou cadastre um novo projeto.</p>
    </section>
<?php else: ?>
    <section class="projeto-grid">
        <?php foreach ($projects as $project): ?>
            <article class="panel projeto-card projeto-tipo-<?php echo e($project['tipo']); ?> <?php echo $project['situacao'] === 'concluida' ? 'projeto-concluido' : ''; ?>">
                <header class="projeto-card-header">
                    <span class="projeto-prioridade" title="Prioridade numérica; 1 é a mais alta">Prioridade <?php echo (int)$project['ordem_prioridade']; ?></span>
                    <div class="projeto-card-badges">
                        <span class="projeto-tipo tipo-<?php echo e($project['tipo']); ?>"><?php echo e(cProjeto::getTypeLabel($project['tipo'])); ?></span>
                        <span class="projeto-situacao situacao-<?php echo e($project['situacao']); ?>">
                            <?php echo e(cProjeto::getSituationLabel($project['situacao'])); ?>
                        </span>
                    </div>
                </header>
                <h2><?php echo e($project['nome']); ?></h2>
                <dl class="projeto-detalhes">
                    <div><dt>Responsável</dt><dd><?php echo e($project['responsavel_nome'] ?: 'Não definido'); ?></dd></div>
                    <div><dt>Tempo previsto</dt><dd><?php echo e($project['tempo_previsto']); ?></dd></div>
                    <div><dt>Valor previsto</dt><dd><?php echo money_br($project['valor_previsto']); ?></dd></div>
                    <div><dt>Data de criação</dt><dd><?php echo date_br($project['data_criacao']); ?></dd></div>
                </dl>
                <footer>
                    <a class="button" href="<?php echo appUrl('projetos/editar?id=' . (int)$project['id']); ?>">Editar projeto</a>
                </footer>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
