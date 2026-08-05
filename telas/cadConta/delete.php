<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';

validateCsrf();

$conta = new cConta((int)($_POST['id'] ?? 0), (int)$_SESSION['user_id']);
$conta->delete();

flash('success', 'Conta excluida.');
redirect(appUrl('contas'));
