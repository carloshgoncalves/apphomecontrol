<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';

validateCsrf();
$idUsuario = (int)$_SESSION['user_id'];
$idImportacao = (int)($_POST['id_importacao'] ?? 0);
$idItem = (int)($_POST['id_item'] ?? 0);
$idCategoria = !empty($_POST['id_categoria']) ? (int)$_POST['id_categoria'] : null;
$isAjax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

$responderJson = static function (array $dados, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
};

if ($idImportacao <= 0 || $idItem <= 0) {
    if ($isAjax) {
        $responderJson(['success' => false, 'message' => 'Item de extrato invalido.'], 422);
    }

    flash('error', 'Item de extrato invalido.');
    redirect(appUrl('extratos/itens?id=' . $idImportacao));
}

$lote = (new cExtratoImportacao())->initById($idImportacao, $idUsuario);
if (!$lote) {
    if ($isAjax) {
        $responderJson(['success' => false, 'message' => 'Lote de extrato invalido.'], 404);
    }
    flash('error', 'Lote de extrato invalido.');
    redirect(appUrl('extratos'));
}

if ($idCategoria && !(new cCategoria())->existsForUser($idCategoria, (int)$lote['id_usuario'])) {
    if ($isAjax) {
        $responderJson(['success' => false, 'message' => 'Categoria invalida.'], 422);
    }

    flash('error', 'Categoria invalida.');
    redirect(appUrl('extratos/itens?id=' . $idImportacao));
}

$model = new cExtratoImportacao();
$validado = $model->validarItem($idItem, $idImportacao, $idUsuario, $idCategoria);

if (!$validado) {
    if ($isAjax) {
        $responderJson(['success' => false, 'message' => 'O item nao esta mais pendente ou nao foi encontrado.'], 409);
    }

    flash('error', 'O item nao esta mais pendente ou nao foi encontrado.');
    redirect(appUrl('extratos/itens?id=' . $idImportacao));
}

if ($isAjax) {
    $totais = $model->getTotalizadores($idImportacao, $idUsuario);
    $responderJson([
        'success' => true,
        'item' => [
            'id' => $idItem,
            'status' => 'validado',
            'status_label' => 'Validado',
        ],
        'totais' => [
            'validado_qtde' => (int)$totais['validado_qtde'],
            'validado_saldo' => money_br($totais['validado_saldo']),
            'validado_saldo_positivo' => (float)$totais['validado_saldo'] >= 0,
        ],
    ]);
}

redirect(appUrl('extratos/itens?id=' . $idImportacao));
