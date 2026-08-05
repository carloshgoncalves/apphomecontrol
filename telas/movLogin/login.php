<?php

require_once dirname(__DIR__, 2) . '/php/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/php/classes/cUsuario.php';

validateCsrf();

$usuario = new cUsuario();

if ($usuario->authenticate($_POST['usuario'] ?? '', $_POST['senha'] ?? '')) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $usuario->getId();
    $_SESSION['user_name'] = $usuario->getUsuario();

    redirect(appUrl('dashboard'));
}

flash('error', 'Usuario ou senha invalido.');
redirect(appUrl('login'));
