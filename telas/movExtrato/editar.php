<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';

validateCsrf();

$idUsuario = (int)$_SESSION['user_id'];
$idImportacao = (int)($_POST['id_importacao'] ?? 0);
$idBanco = (int)($_POST['id_banco'] ?? 0);
$idConta = (int)($_POST['id_conta'] ?? 0);
$agencia = trim((string)($_POST['agencia'] ?? ''));
$dataExtrato = (string)($_POST['data_extrato'] ?? '');
$periodo = (string)($_POST['periodo'] ?? '');
$voltar = appUrl('extratos');

$banco = new cBanco($idBanco, $idUsuario);
$conta = new cConta($idConta, $idUsuario);
if (!(new cBanco())->ativoParaUsuario($idBanco, $idUsuario) || !(new cConta())->ativaParaUsuario($idConta, $idUsuario) || !$conta->getId() || $conta->getIdBanco() !== $banco->getId() || (string)$conta->getAgencia() !== $agencia || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataExtrato) || !preg_match('/^\d{4}-\d{2}$/', $periodo)) {
    flash('error', 'Informe banco, agencia, conta, data e periodo validos.');
    redirect($voltar);
}

if ((new cExtratoImportacao())->atualizarLote($idImportacao, $idUsuario, $idBanco, $idConta, $dataExtrato, $periodo)) {
    flash('success', 'Lote atualizado.');
} else {
    flash('error', 'Somente lotes em validacao podem ser editados.');
}

redirect($voltar);
