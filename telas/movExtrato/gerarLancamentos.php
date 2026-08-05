<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';

validateCsrf();
$idImportacao = (int)($_POST['id_importacao'] ?? 0);

try {
    $total = (new cExtratoImportacao())->gerarLancamentos($idImportacao, (int)$_SESSION['user_id']);
    flash('success', $total . ' lancamentos foram gerados.');
} catch (Throwable $e) {
    flash('error', $e->getMessage());
}
redirect(appUrl('extratos/itens?id=' . $idImportacao));
