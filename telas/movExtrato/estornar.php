<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';

validateCsrf();

try {
    $estornado = (new cExtratoImportacao())->estornarLote((int)($_POST['id_importacao'] ?? 0), (int)$_SESSION['user_id']);
    flash($estornado ? 'success' : 'error', $estornado ? 'Lote e lancamentos estornados.' : 'Somente lotes processados podem ser estornados.');
} catch (Throwable $e) {
    flash('error', 'Nao foi possivel estornar o lote.');
}

redirect(appUrl('extratos'));
