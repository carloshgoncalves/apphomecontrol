<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';

validateCsrf();

$projectId = (int)($_POST['id_projeto'] ?? 0);
$subprojectId = (int)($_POST['id_subprojeto'] ?? 0);
$status = (string)($_POST['status_dependencia'] ?? 'planejada');
$priority = max(1, (int)($_POST['ordem_prioridade'] ?? 1));
$project = new cProjeto($projectId);

if (!$project->addSubproject($subprojectId, $status, $priority)) {
    flash('error', 'Não foi possível vincular o subprojeto. Verifique duplicidade ou dependência circular.');
} else {
    flash('success', 'Subprojeto vinculado.');
}

redirect(appUrl('projetos/editar?id=' . $projectId . '&aba=subprojetos'));
