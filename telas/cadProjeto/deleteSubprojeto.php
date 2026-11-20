<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';

validateCsrf();

$projectId = (int)($_POST['id_projeto'] ?? 0);
$relationId = (int)($_POST['id_relacao'] ?? 0);
$project = new cProjeto($projectId);

if (!$project->deleteSubproject($relationId)) {
    flash('error', 'Vínculo não encontrado.');
} else {
    flash('success', 'Vínculo removido.');
}

redirect(appUrl('projetos/editar?id=' . $projectId . '&aba=subprojetos'));
