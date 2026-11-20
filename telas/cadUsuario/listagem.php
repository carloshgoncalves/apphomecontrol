<?php

$titulo = 'Usuarios';

require_once dirname(__DIR__, 2) . '/php/classes/cUsuario.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$model = new cUsuario();
$lista = $model->listar(['ordenar' => $_GET['ordenar'] ?? '', 'direcao' => $_GET['direcao'] ?? '']);
?>
<div class="actions">
    <a class="button primary" href="<?php echo appUrl('usuarios/novo'); ?>">Novo usuario</a>
</div>
<section class="panel">
    <table>
        <thead>
            <tr><th><?php echo sortHeader('usuarios', 'nome', 'Nome'); ?></th><th><?php echo sortHeader('usuarios', 'usuario', 'Usuário de acesso'); ?></th><th><?php echo sortHeader('usuarios', 'criado_em', 'Criado em'); ?></th><th class="right">Ações</th></tr>
        </thead>
        <tbody>
            <?php foreach ($lista as $item): ?>
                <tr>
                    <td><?php echo e($item['nome']); ?></td>
                    <td><?php echo e($item['usuario']); ?></td>
                    <td><?php echo date_br($item['criado_em']); ?></td>
                    <td class="right">
                        <a href="<?php echo appUrl('usuarios/editar?id=' . (int)$item['id']); ?>">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
