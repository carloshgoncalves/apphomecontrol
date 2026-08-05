<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cLancamento.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';

validateCsrf();

$idUsuario = (int)$_SESSION['user_id'];
$id = (int)($_POST['id'] ?? 0);
$idConta = (int)($_POST['id_conta'] ?? 0);
$idCategoria = !empty($_POST['id_categoria']) ? (int)$_POST['id_categoria'] : null;

if (!(new cConta())->existsForUser($idConta, $idUsuario)) {
    flash('error', 'Conta invalida para este usuario.');
    redirect(appUrl('lancamentos' . ($id ? '/editar?id=' . $id : '/novo')));
}

if ($idCategoria && !(new cCategoria())->existsForUser($idCategoria, $idUsuario)) {
    flash('error', 'Categoria invalida para este usuario.');
    redirect(appUrl('lancamentos' . ($id ? '/editar?id=' . $id : '/novo')));
}

$lancamento = new cLancamento($id ?: null, $idUsuario);

if ($id > 0 && !$lancamento->getId()) {
    flash('error', 'Lancamento nao encontrado.');
    redirect(appUrl('lancamentos'));
}

$lancamento->setIdUsuario($idUsuario);
$lancamento->setIdConta($idConta);
$lancamento->setIdCategoria($idCategoria);
$lancamento->setDataMovimento($_POST['data_movimento'] ?? date('Y-m-d'));
$lancamento->setDescricao($_POST['descricao'] ?? '');
$lancamento->setTipo($_POST['tipo'] ?? 'despesa');
$lancamento->setValor($_POST['valor'] ?? 0);
$lancamento->setStatus($_POST['status'] ?? 'ativo');
$lancamento->setObservacao($_POST['observacao'] ?? null);
$lancamento->save();

flash('success', 'Lancamento salvo.');
redirect(appUrl('lancamentos'));
