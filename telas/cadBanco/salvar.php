<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';

validateCsrf();

$idUsuario = (int)$_SESSION['user_id'];
$id = (int)($_POST['id'] ?? 0);
$banco = new cBanco($id ?: null, $idUsuario);

if ($id > 0 && !$banco->getId()) {
    flash('error', 'Banco nao encontrado.');
    redirect(appUrl('bancos'));
}

$banco->setIdUsuario($idUsuario);
$banco->setNome($_POST['nome'] ?? '');
$banco->setCodigo($_POST['codigo'] ?? null);
$banco->setCor($_POST['cor'] ?? '#28786b');
$banco->setSite($_POST['site'] ?? null);
$banco->setAtivo(isset($_POST['ativo']) ? 1 : 0);
$banco->save();

flash('success', 'Banco salvo.');
redirect(appUrl('bancos'));
