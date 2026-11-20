<?php

$usuarioNome = $_SESSION['user_name'] ?? 'Usuario';
?>
<aside class="sidebar">
    <a class="brand" href="<?php echo appUrl('dashboard'); ?>">
        <span>HC</span>
        <strong>Home Control</strong>
    </a>
    <nav>
        <a href="<?php echo appUrl('dashboard'); ?>">Dashboard</a>
        <a href="<?php echo appUrl('projetos'); ?>">Projetos da família</a>
        <a href="<?php echo appUrl('lancamentos'); ?>">Lancamentos</a>
        <a href="<?php echo appUrl('operacoes'); ?>">Operacoes financeiras</a>
        <a href="<?php echo appUrl('faturas'); ?>">Faturas</a>
        <a href="<?php echo appUrl('balancete-sintetico'); ?>">Balancete sintetico</a>
        <a href="<?php echo appUrl('extratos'); ?>">Importar extrato</a>
        <a href="<?php echo appUrl('contas'); ?>">Contas</a>
        <a href="<?php echo appUrl('bancos'); ?>">Bancos</a>
        <a href="<?php echo appUrl('categorias'); ?>">Categorias</a>
        <a href="<?php echo appUrl('usuarios'); ?>">Usuarios</a>
    </nav>
    <div class="sidebar-footer">
        <span><?php echo e($usuarioNome); ?></span>
        <a href="<?php echo appUrl('logout'); ?>">Sair</a>
    </div>
</aside>
<main class="main">
    <header class="topbar">
        <button class="menu-button" type="button" data-menu-toggle>Menu</button>
        <h1><?php echo e($titulo ?? 'Home Control'); ?></h1>
    </header>
    <?php if ($msg = flashMessage('success')): ?>
        <div class="alert success"><?php echo e($msg); ?></div>
    <?php endif; ?>
    <?php if ($msg = flashMessage('error')): ?>
        <div class="alert error"><?php echo e($msg); ?></div>
    <?php endif; ?>
