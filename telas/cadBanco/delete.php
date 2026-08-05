<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';

validateCsrf();

$banco = new cBanco((int)($_POST['id'] ?? 0), (int)$_SESSION['user_id']);
$banco->delete();

flash('success', 'Banco excluido.');
redirect(appUrl('bancos'));
