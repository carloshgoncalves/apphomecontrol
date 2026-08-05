<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';

validateCsrf();

$excluido = (new cExtratoImportacao())->excluirLote((int)($_POST['id_importacao'] ?? 0), (int)$_SESSION['user_id']);
flash($excluido ? 'success' : 'error', $excluido ? 'Lote excluido.' : 'Somente lotes em validacao podem ser excluidos.');
redirect(appUrl('extratos'));
