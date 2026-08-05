<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';

validateCsrf();
$idUsuario = (int)$_SESSION['user_id'];
$idImportacao = (int)($_POST['id_importacao'] ?? 0);
$idCategoria = !empty($_POST['id_categoria']) ? (int)$_POST['id_categoria'] : null;

if ($idCategoria && !(new cCategoria())->existsForUser($idCategoria, $idUsuario)) {
    flash('error', 'Categoria invalida.');
} else {
    (new cExtratoImportacao())->validarItem((int)($_POST['id_item'] ?? 0), $idImportacao, $idUsuario, $idCategoria);
    flash('success', 'Item validado.');
}
redirect(appUrl('extratos/itens?id=' . $idImportacao));
