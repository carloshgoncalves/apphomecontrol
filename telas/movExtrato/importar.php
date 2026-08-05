<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/php/classes/cLayoutsExtrato.php';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';

validateCsrf();
$idUsuario = (int)$_SESSION['user_id'];
$idBanco = (int)($_POST['id_banco'] ?? 0);
$idConta = (int)($_POST['id_conta'] ?? 0);
$agencia = trim((string)($_POST['agencia'] ?? ''));
$dataExtrato = (string)($_POST['data_extrato'] ?? '');
$periodo = (string)($_POST['periodo'] ?? '');
$arquivo = $_FILES['arquivo'] ?? null;
$voltar = appUrl('extratos');

$banco = new cBanco($idBanco, $idUsuario);
$conta = new cConta($idConta, $idUsuario);
if (!(new cBanco())->ativoParaUsuario($idBanco, $idUsuario) || !(new cConta())->ativaParaUsuario($idConta, $idUsuario) || !$conta->getId() || $conta->getIdBanco() !== $banco->getId() || (string)($conta->getAgencia() ?? '') !== $agencia) {
    flash('error', 'Banco, agencia, conta ou layout invalido para esta importacao.');
    redirect($voltar);
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataExtrato) || !preg_match('/^\d{4}-\d{2}$/', $periodo)) {
    flash('error', 'Informe a data e o periodo do extrato.');
    redirect($voltar);
}

if (!is_array($arquivo) || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($arquivo['size'] ?? 0) > 10 * 1024 * 1024) {
    flash('error', 'Envie um arquivo CSV ou XLSX de ate 10 MB.');
    redirect($voltar);
}

$extension = strtolower(pathinfo((string)$arquivo['name'], PATHINFO_EXTENSION));
if (!in_array($extension, ['csv', 'xlsx'], true)) {
    flash('error', 'O arquivo deve estar no formato CSV ou XLSX.');
    redirect($voltar);
}

$layout = cLayoutsExtrato::initByBancoEExtensao($banco->getCodigo(), $extension);
if (!$layout) {
    flash('error', 'Nao existe layout compativel com este banco e extensao de arquivo.');
    redirect($voltar);
}

$directory = dirname(__DIR__, 2) . '/uploads/extratos';

try {
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Nao foi possivel preparar o armazenamento de extratos.');
    }

    $storedFile = bin2hex(random_bytes(16)) . '.' . $extension;
    $target = $directory . '/' . $storedFile;
    if (!move_uploaded_file((string)$arquivo['tmp_name'], $target)) {
        throw new RuntimeException('Nao foi possivel armazenar o arquivo enviado.');
    }

    $items = $layout->importar($target);
    if ($items === []) throw new RuntimeException('Nenhum movimento foi encontrado no arquivo.');
    $id = (new cExtratoImportacao())->criar($idUsuario, $idBanco, $idConta, $layout->getCodigo(), $dataExtrato, $periodo, basename((string)$arquivo['name']), (string)hash_file('sha256', $target), $items);
    flash('success', count($items) . ' itens importados para validacao.');
    redirect(appUrl('extratos/itens?id=' . $id));
} catch (Throwable $e) {
    if (isset($target) && is_file($target)) {
        @unlink($target);
    }
    flash('error', $e->getMessage());
    redirect($voltar);
}
