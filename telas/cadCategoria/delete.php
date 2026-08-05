<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';

validateCsrf();

$categoria = new cCategoria((int)($_POST['id'] ?? 0), (int)$_SESSION['user_id']);
$categoria->delete();

flash('success', 'Categoria excluida.');
redirect(appUrl('categorias'));
