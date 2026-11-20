<?php
require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cFatura.php';
validateCsrf();
$idUsuario = (int)$_SESSION['user_id']; $id = (int)($_POST['id'] ?? 0);
try {
    $fatura = new cFatura($id ?: null, $idUsuario);
    if ($id && !$fatura->getId()) throw new RuntimeException('Fatura nao encontrada.');
    $fatura->setIdUsuario($idUsuario); $fatura->setIdContaCartao((int)($_POST['id_conta_cartao'] ?? 0));
    $fatura->setCompetencia((string)($_POST['competencia'] ?? '')); $fatura->setDataFechamento((string)($_POST['data_fechamento'] ?? ''));
    $fatura->setDataVencimento((string)($_POST['data_vencimento'] ?? '')); $fatura->setValorTotal($_POST['valor_total'] ?? 0); $fatura->setStatus((string)($_POST['status'] ?? 'aberta')); $fatura->save();
    flash('success', 'Fatura salva.');
} catch (Throwable $e) { flash('error', $e->getMessage()); }
redirect(appUrl('faturas'));
