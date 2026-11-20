<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';

validateCsrf();

$idUsuario = (int)$_SESSION['user_id'];
$id = (int)($_POST['id'] ?? 0);
$idBanco = (int)($_POST['id_banco'] ?? 0);
$agencia = trim((string)($_POST['agencia'] ?? ''));
$tipo = (string)($_POST['tipo'] ?? 'corrente');

if (!(new cBanco())->ativoParaUsuario($idBanco, $idUsuario) || ($agencia === '' && !in_array($tipo, ['cartao_credito', 'emprestimo'], true))) {
    flash('error', 'Selecione um banco ativo e informe a agencia.');
    redirect(appUrl('contas' . ($id ? '/editar?id=' . $id : '/nova')));
}

$conta = new cConta($id ?: null, $idUsuario);

if ($id > 0 && !$conta->getId()) {
    flash('error', 'Conta nao encontrada.');
    redirect(appUrl('contas'));
}

$conta->setIdUsuario($idUsuario);
$conta->setIdBanco($idBanco);
$conta->setNome($_POST['nome'] ?? '');
$conta->setTipo($tipo);
$conta->setAgencia($agencia);
$conta->setNumero($_POST['numero'] ?? null);
$conta->setSaldoInicial($_POST['saldo_inicial'] ?? 0);
$conta->setCor($_POST['cor'] ?? '#28786b');
$conta->setAtivo(isset($_POST['ativo']) ? 1 : 0);
$conta->save();

flash('success', 'Conta salva.');
redirect(appUrl('contas'));
