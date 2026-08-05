<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cLancamento.php';

validateCsrf();

$lancamento = new cLancamento((int)($_POST['id'] ?? 0), (int)$_SESSION['user_id']);
$lancamento->delete();

flash('success', 'Lancamento excluido.');
redirect(appUrl('lancamentos'));
