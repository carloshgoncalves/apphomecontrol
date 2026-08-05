<?php

$titulo = 'Bancos';

require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$model = new cBanco();
$filtros = [
    'busca' => $_GET['busca'] ?? '',
    'ativo' => $_GET['ativo'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? '',
    'direcao' => $_GET['direcao'] ?? '',
];
$lista = $model->listar((int)$_SESSION['user_id'], $filtros);
?>
<form class="filters panel" method="get" action="<?php echo appUrl('bancos'); ?>">
    <input type="hidden" name="r" value="bancos">
    <input name="busca" placeholder="Buscar banco ou codigo" value="<?php echo e($filtros['busca']); ?>">
    <select name="ativo">
        <option value="">Todos os status</option>
        <option value="1" <?php echo (string)$filtros['ativo'] === '1' ? 'selected' : ''; ?>>Ativos</option>
        <option value="0" <?php echo (string)$filtros['ativo'] === '0' ? 'selected' : ''; ?>>Inativos</option>
    </select>
    <button>Filtrar</button>
    <a class="button primary" href="<?php echo appUrl('bancos/novo'); ?>">Novo banco</a>
</form>
<section class="panel">
    <table>
        <thead>
            <tr><th><?php echo sortHeader('bancos', 'nome', 'Nome'); ?></th><th><?php echo sortHeader('bancos', 'codigo', 'Codigo'); ?></th><th><?php echo sortHeader('bancos', 'contas', 'Contas'); ?></th><th><?php echo sortHeader('bancos', 'ativo', 'Status'); ?></th><th class="right">Acoes</th></tr>
        </thead>
        <tbody>
            <?php foreach ($lista as $item): ?>
                <tr>
                    <td><span class="swatch" style="background: <?php echo e($item['cor']); ?>"></span><?php echo e($item['nome']); ?></td>
                    <td><?php echo e($item['codigo']); ?></td>
                    <td><?php echo (int)$item['total_contas']; ?></td>
                    <td><?php echo (int)$item['ativo'] === 1 ? 'Ativo' : 'Inativo'; ?></td>
                    <td class="right">
                        <a href="<?php echo appUrl('bancos/editar?id=' . (int)$item['id']); ?>">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
