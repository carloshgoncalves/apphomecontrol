<?php

require_once dirname(__DIR__, 2) . '/php/includes/verificarSessao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';
require_once dirname(__DIR__, 2) . '/php/classes/cUsuario.php';

validateCsrf();

$id = (int)($_POST['id'] ?? 0);
$project = new cProjeto($id ?: null);

if ($id > 0 && $project->getId() === null) {
    flash('error', 'Projeto não encontrado.');
    redirect(appUrl('projetos'));
}

$name = trim((string)($_POST['nome'] ?? ''));
$estimatedTime = trim((string)($_POST['tempo_previsto'] ?? ''));
$responsibleId = (int)($_POST['id_responsavel'] ?? 0);

if ($name === '' || $estimatedTime === '') {
    flash('error', 'Informe o nome e o tempo previsto do projeto.');
    redirect($id > 0 ? appUrl('projetos/editar?id=' . $id) : appUrl('projetos/novo'));
}

if ($responsibleId > 0 && !(new cUsuario())->exists($responsibleId)) {
    flash('error', 'Responsável não encontrado.');
    redirect($id > 0 ? appUrl('projetos/editar?id=' . $id) : appUrl('projetos/novo'));
}

$project->setIdUsuario((int)$_SESSION['user_id']);
$project->setIdResponsavel($responsibleId ?: null);
$project->setNome($name);
$project->setTempoPrevisto($estimatedTime);
$project->setOrdemPrioridade((int)($_POST['ordem_prioridade'] ?? 1));
$project->setValorPrevisto($_POST['valor_previsto'] ?? 0);
$project->setDataCriacao((string)($_POST['data_criacao'] ?? ''));
$project->setSituacao((string)($_POST['situacao'] ?? 'criada'));
$project->save();

flash('success', 'Projeto salvo.');
redirect(appUrl('projetos'));
