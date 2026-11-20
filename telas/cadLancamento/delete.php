<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cLancamento.php';

validateCsrf();

$lancamento = new cLancamento((int)($_POST['id'] ?? 0), (int)$_SESSION['user_id']);
$excluido = $lancamento->delete();
flash($excluido ? 'success' : 'error', $excluido ? 'Lancamento excluido.' : 'Lancamentos vinculados devem ser tratados pela operacao financeira.');
redirect(appUrl('lancamentos'));
