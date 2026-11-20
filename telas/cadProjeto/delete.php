<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/includes/projetoArquivos.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';

validateCsrf();

$project = new cProjeto((int)($_POST['id'] ?? 0));
$projectId = (int)($project->getId() ?? 0);
$attachments = $project->listAttachments();

if (!$project->delete()) {
    flash('error', 'Projeto não encontrado.');
    redirect(appUrl('projetos'));
}

foreach ($attachments as $attachment) {
    $path = projectAttachmentPath($projectId, (string)$attachment['nome_arquivo']);
    if ($path !== null && is_file($path)) {
        unlink($path);
    }
}
$directory = projectAttachmentDirectory($projectId);
if (is_dir($directory)) {
    @rmdir($directory);
}

flash('success', 'Projeto excluído.');
redirect(appUrl('projetos'));
