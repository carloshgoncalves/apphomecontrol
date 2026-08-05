<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';

validateCsrf();
$idImportacao = (int)($_POST['id_importacao'] ?? 0);
$total = (new cExtratoImportacao())->validarTodos($idImportacao, (int)$_SESSION['user_id']);
flash('success', $total . ' itens foram validados.');
redirect(appUrl('extratos/itens?id=' . $idImportacao));
