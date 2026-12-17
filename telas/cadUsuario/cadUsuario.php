<?php

$titulo = 'Cadastro de usuario';

require_once dirname(__DIR__, 2) . '/php/classes/cUsuario.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$id = (int)($_GET['id'] ?? 0);
$usuario = new cUsuario($id ?: null);
?>
<form method="post" action="<?php echo appUrl('usuarios/salvar'); ?>" class="panel form">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo (int)($usuario->getId() ?? 0); ?>">

    <label>Nome
        <input name="nome" required maxlength="150" value="<?php echo e($usuario->getNome()); ?>" autofocus>
    </label>
    <label>Usuário de acesso
        <input name="usuario" required maxlength="80" value="<?php echo e($usuario->getUsuario()); ?>">
    </label>
    <label class="full">Senha
        <input type="password" name="senha" <?php echo $usuario->getId() ? '' : 'required'; ?> minlength="6">
    </label>
    <div class="actions full">
        <button class="primary">Salvar</button>
        <a class="button" href="<?php echo appUrl('usuarios'); ?>">Voltar</a>
    </div>
</form>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
