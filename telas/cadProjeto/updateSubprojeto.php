<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';

validateCsrf();

$projectId = (int)($_POST['id_projeto'] ?? 0);
$relationId = (int)($_POST['id_relacao'] ?? 0);
$status = (string)($_POST['status_dependencia'] ?? '');
$priority = max(1, (int)($_POST['ordem_prioridade'] ?? 1));
$project = new cProjeto($projectId);

if (!$project->updateSubprojectStatus($relationId, $status, $priority)) {
    flash('error', 'Não foi possível atualizar a prioridade e o status da dependência.');
} else {
    flash('success', 'Prioridade e status da dependência atualizados.');
}

redirect(appUrl('projetos/editar?id=' . $projectId . '&aba=subprojetos'));
