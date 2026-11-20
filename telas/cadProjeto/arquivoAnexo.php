<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/includes/projetoArquivos.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';

$projectId = (int)($_GET['projeto'] ?? 0);
$attachmentId = (int)($_GET['id'] ?? 0);
$project = new cProjeto($projectId);
$attachment = $project->getAttachment($attachmentId);

if ($attachment === null) {
    http_response_code(404);
    exit('Anexo não encontrado.');
}

$path = projectAttachmentPath($projectId, (string)$attachment['nome_arquivo']);
if ($path === null || !is_file($path)) {
    http_response_code(404);
    exit('Arquivo não encontrado.');
}

$mimeType = (string)$attachment['mime_type'];
$download = isset($_GET['download']) || !isPreviewableAttachment($mimeType);
$disposition = $download ? 'attachment' : 'inline';
$safeName = str_replace(["\r", "\n", '"'], ['', '', "'"], (string)$attachment['nome_original']);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"; filename*=UTF-8\'\'' . rawurlencode($safeName));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
exit;
