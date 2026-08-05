<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';

validateCsrf();

$idUsuario = (int)$_SESSION['user_id'];
$id = (int)($_POST['id'] ?? 0);
$categoria = new cCategoria($id ?: null, $idUsuario);

if ($id > 0 && !$categoria->getId()) {
    flash('error', 'Categoria nao encontrada.');
    redirect(appUrl('categorias'));
}

$categoria->setIdUsuario($idUsuario);
$categoria->setTipo($_POST['tipo'] ?? 'despesa');
$categoria->setNome($_POST['nome'] ?? '');
$categoria->setIcone($_POST['icone'] ?? 'tag');
$categoria->setCor($_POST['cor'] ?? '#6b7280');
$categoria->setAtivo(isset($_POST['ativo']) ? 1 : 0);
$categoria->save();

flash('success', 'Categoria salva.');
redirect(appUrl('categorias'));
