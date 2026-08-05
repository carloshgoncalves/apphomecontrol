<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cUsuario.php';

validateCsrf();

$id = (int)($_POST['id'] ?? 0);
$nomeUsuario = trim((string)($_POST['usuario'] ?? ''));
$senha = (string)($_POST['senha'] ?? '');
$usuario = new cUsuario($id ?: null);

if ($id > 0 && !$usuario->getId()) {
    flash('error', 'Usuario nao encontrado.');
    redirect(appUrl('usuarios'));
}

if ($nomeUsuario === '') {
    flash('error', 'Informe o usuario.');
    redirect(appUrl('usuarios' . ($id ? '/editar?id=' . $id : '/novo')));
}

if ($id === 0 && trim($senha) === '') {
    flash('error', 'Informe a senha do usuario.');
    redirect(appUrl('usuarios/novo'));
}

if (!$usuario->usuarioDisponivel($nomeUsuario, $id ?: null)) {
    flash('error', 'Este usuario ja existe.');
    redirect(appUrl('usuarios' . ($id ? '/editar?id=' . $id : '/novo')));
}

$usuario->setUsuario($nomeUsuario);
$usuario->setSenha($senha);
$usuario->save();

if ((int)($_SESSION['user_id'] ?? 0) === (int)$usuario->getId()) {
    $_SESSION['user_name'] = $usuario->getUsuario();
}

flash('success', 'Usuario salvo com acesso total.');
redirect(appUrl('usuarios'));
