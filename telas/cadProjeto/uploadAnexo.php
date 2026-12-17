<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/includes/projetoArquivos.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';

validateCsrf();

$projectId = (int)($_POST['id_projeto'] ?? 0);
$project = new cProjeto($projectId);
$redirectUrl = appUrl('projetos/editar?id=' . $projectId . '&aba=anexos');

if ($project->getId() === null) {
    flash('error', 'Projeto não encontrado.');
    redirect(appUrl('projetos'));
}

$files = $_FILES['arquivos'] ?? null;
if (!is_array($files) || !is_array($files['name'] ?? null)) {
    flash('error', 'Selecione ao menos um arquivo.');
    redirect($redirectUrl);
}

$blockedExtensions = [
    'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
    'cgi', 'pl', 'py', 'sh', 'bash', 'js', 'html', 'htm', 'svg',
];
$maxSize = 2 * 1024 * 1024;
$directory = projectAttachmentDirectory($projectId);

if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
    flash('error', 'Não foi possível preparar a pasta dos anexos.');
    redirect($redirectUrl);
}

$saved = 0;
$errors = [];
$fileInfo = new finfo(FILEINFO_MIME_TYPE);

foreach ($files['name'] as $index => $submittedName) {
    $error = (int)($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    if ($error !== UPLOAD_ERR_OK) {
        $errors[] = (string)$submittedName . ': falha no envio.';
        continue;
    }

    $temporaryPath = (string)($files['tmp_name'][$index] ?? '');
    $size = (int)($files['size'][$index] ?? 0);
    $originalName = trim(basename(str_replace('\\', '/', (string)$submittedName)));
    $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?: '';
    $originalName = mb_substr($originalName, 0, 255);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if ($originalName === '' || $extension === '' || in_array($extension, $blockedExtensions, true)) {
        $errors[] = ($originalName ?: 'Arquivo') . ': formato não permitido.';
        continue;
    }
    if ($size <= 0 || $size > $maxSize) {
        $errors[] = $originalName . ': o limite é 2 MB.';
        continue;
    }
    if (!is_uploaded_file($temporaryPath)) {
        $errors[] = $originalName . ': arquivo de envio inválido.';
        continue;
    }

    $mimeType = $fileInfo->file($temporaryPath) ?: 'application/octet-stream';
    $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = projectAttachmentPath($projectId, $storedName);

    if ($destination === null || !move_uploaded_file($temporaryPath, $destination)) {
        $errors[] = $originalName . ': não foi possível armazenar o arquivo.';
        continue;
    }

    if (!$project->addAttachment($originalName, $storedName, $mimeType, $extension, $size)) {
        unlink($destination);
        $errors[] = $originalName . ': não foi possível salvar no banco.';
        continue;
    }

    $saved++;
}

if ($saved > 0) {
    flash('success', $saved === 1 ? 'Anexo adicionado.' : $saved . ' anexos adicionados.');
}
if ($errors !== []) {
    flash('error', implode(' ', $errors));
}
if ($saved === 0 && $errors === []) {
    flash('error', 'Selecione ao menos um arquivo.');
}

redirect($redirectUrl);
