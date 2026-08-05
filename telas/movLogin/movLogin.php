<?php

require_once dirname(__DIR__, 2) . '/php/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect(appUrl('dashboard'));
}

$erro = flashMessage('error');
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Home Control</title>
    <link rel="stylesheet" href="<?php echo appUrl('assets/css/base.css'); ?>">
</head>
<body class="guest-body">
    <section class="login-panel">
        <div class="brand"><span>HC</span><strong>Home Control</strong></div>
        <h1>Acesse sua casa</h1>
        <?php if ($erro): ?>
            <div class="alert error"><?php echo e($erro); ?></div>
        <?php endif; ?>
        <form method="post" action="<?php echo appUrl('login'); ?>" class="form">
            <?php echo csrfField(); ?>
            <label class="full">Usuario
                <input type="text" name="usuario" required autofocus>
            </label>
            <label class="full">Senha
                <input type="password" name="senha" required>
            </label>
            <button class="primary full">Entrar</button>
        </form>
    </section>
</body>
</html>
