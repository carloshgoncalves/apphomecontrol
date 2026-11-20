<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';

validateCsrf();

$projectId = (int)($_POST['id_projeto'] ?? 0);
$relationId = (int)($_POST['id_relacao'] ?? 0);
$status = (string)($_POST['status_dependencia'] ?? '');
$project = new cProjeto($projectId);

if (!$project->updateSubprojectStatus($relationId, $status)) {
    flash('error', 'Não foi possível atualizar o status da dependência.');
} else {
    flash('success', 'Status da dependência atualizado.');
}

redirect(appUrl('projetos/editar?id=' . $projectId . '&aba=subprojetos'));
