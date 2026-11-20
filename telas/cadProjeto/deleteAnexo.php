<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/includes/projetoArquivos.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';

validateCsrf();

$projectId = (int)($_POST['id_projeto'] ?? 0);
$attachmentId = (int)($_POST['id_anexo'] ?? 0);
$project = new cProjeto($projectId);
$attachment = $project->getAttachment($attachmentId);

if ($attachment === null || !$project->deleteAttachment($attachmentId)) {
    flash('error', 'Anexo não encontrado.');
    redirect(appUrl('projetos/editar?id=' . $projectId . '&aba=anexos'));
}

$path = projectAttachmentPath($projectId, (string)$attachment['nome_arquivo']);
if ($path !== null && is_file($path)) {
    unlink($path);
}

flash('success', 'Anexo excluído.');
redirect(appUrl('projetos/editar?id=' . $projectId . '&aba=anexos'));
