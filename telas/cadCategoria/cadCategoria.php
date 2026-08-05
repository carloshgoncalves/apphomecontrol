<?php

$titulo = 'Cadastro de categoria';

require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$id = (int)($_GET['id'] ?? 0);
$categoria = new cCategoria($id ?: null, (int)$_SESSION['user_id']);
?>
<form method="post" action="<?php echo appUrl('categorias/salvar'); ?>" class="panel form">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo (int)($categoria->getId() ?? 0); ?>">

    <label>Tipo
        <select name="tipo">
            <option value="despesa" <?php echo $categoria->getTipo() === 'despesa' ? 'selected' : ''; ?>>Despesa</option>
            <option value="receita" <?php echo $categoria->getTipo() === 'receita' ? 'selected' : ''; ?>>Receita</option>
        </select>
    </label>
    <label>Nome
        <input name="nome" required maxlength="100" value="<?php echo e($categoria->getNome()); ?>">
    </label>
    <label>Icone
        <input name="icone" maxlength="50" value="<?php echo e($categoria->getIcone()); ?>">
    </label>
    <label>Cor
        <input type="color" name="cor" value="<?php echo e($categoria->getCor()); ?>">
    </label>
    <label class="checkbox full">
        <input type="checkbox" name="ativo" value="1" <?php echo $categoria->getAtivo() ? 'checked' : ''; ?>> Ativa
    </label>
    <div class="actions full">
        <button class="primary">Salvar</button>
        <a class="button" href="<?php echo appUrl('categorias'); ?>">Voltar</a>
        <?php if ($categoria->getId()): ?>
            <button class="danger" type="submit" formaction="<?php echo appUrl('categorias/delete'); ?>">Excluir</button>
        <?php endif; ?>
    </div>
</form>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
