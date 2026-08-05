<?php

$titulo = 'Cadastro de banco';

require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$id = (int)($_GET['id'] ?? 0);
$banco = new cBanco($id ?: null, (int)$_SESSION['user_id']);
?>
<form method="post" action="<?php echo appUrl('bancos/salvar'); ?>" class="panel form">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo (int)($banco->getId() ?? 0); ?>">

    <label>Nome
        <input name="nome" required maxlength="120" value="<?php echo e($banco->getNome()); ?>">
    </label>
    <label>Codigo
        <input name="codigo" maxlength="20" value="<?php echo e($banco->getCodigo()); ?>">
    </label>
    <label>Cor
        <input type="color" name="cor" value="<?php echo e($banco->getCor()); ?>">
    </label>
    <label>Site
        <input type="url" name="site" value="<?php echo e($banco->getSite()); ?>">
    </label>
    <label class="checkbox full">
        <input type="checkbox" name="ativo" value="1" <?php echo $banco->getAtivo() ? 'checked' : ''; ?>> Ativo
    </label>
    <div class="actions full">
        <button class="primary">Salvar</button>
        <a class="button" href="<?php echo appUrl('bancos'); ?>">Voltar</a>
        <?php if ($banco->getId()): ?>
            <button class="danger" type="submit" formaction="<?php echo appUrl('bancos/delete'); ?>">Excluir</button>
        <?php endif; ?>
    </div>
</form>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
