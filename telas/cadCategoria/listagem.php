<?php

$titulo = 'Categorias';

require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$model = new cCategoria();
$filtros = [
    'busca' => $_GET['busca'] ?? '',
    'tipo' => $_GET['tipo'] ?? '',
    'ativo' => $_GET['ativo'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? '',
    'direcao' => $_GET['direcao'] ?? '',
];
$lista = $model->listar((int)$_SESSION['user_id'], $filtros);
?>
<form class="filters panel" method="get" action="<?php echo appUrl('categorias'); ?>">
    <input type="hidden" name="r" value="categorias">
    <input name="busca" placeholder="Buscar categoria ou icone" value="<?php echo e($filtros['busca']); ?>">
    <select name="tipo">
        <option value="">Todos os tipos</option>
        <option value="receita" <?php echo $filtros['tipo'] === 'receita' ? 'selected' : ''; ?>>Receitas</option>
        <option value="despesa" <?php echo $filtros['tipo'] === 'despesa' ? 'selected' : ''; ?>>Despesas</option>
    </select>
    <select name="ativo">
        <option value="">Todos os status</option>
        <option value="1" <?php echo (string)$filtros['ativo'] === '1' ? 'selected' : ''; ?>>Ativas</option>
        <option value="0" <?php echo (string)$filtros['ativo'] === '0' ? 'selected' : ''; ?>>Inativas</option>
    </select>
    <button>Filtrar</button>
    <a class="button primary" href="<?php echo appUrl('categorias/nova'); ?>">Nova categoria</a>
</form>
<section class="panel">
    <table>
        <thead>
            <tr><th><?php echo sortHeader('categorias', 'nome', 'Nome'); ?></th><th><?php echo sortHeader('categorias', 'tipo', 'Tipo'); ?></th><th><?php echo sortHeader('categorias', 'icone', 'Icone'); ?></th><th><?php echo sortHeader('categorias', 'ativo', 'Status'); ?></th><th class="right">Acoes</th></tr>
        </thead>
        <tbody>
            <?php foreach ($lista as $item): ?>
                <tr>
                    <td><span class="swatch" style="background: <?php echo e($item['cor']); ?>"></span><?php echo e($item['nome']); ?></td>
                    <td><?php echo $item['tipo'] === 'receita' ? 'Receita' : 'Despesa'; ?></td>
                    <td><?php echo e($item['icone']); ?></td>
                    <td><?php echo (int)$item['ativo'] === 1 ? 'Ativa' : 'Inativa'; ?></td>
                    <td class="right">
                        <a href="<?php echo appUrl('categorias/editar?id=' . (int)$item['id']); ?>">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
