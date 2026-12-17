<?php

$titulo = 'Cadastro de projeto';

require_once dirname(__DIR__, 2) . '/php/classes/cProjeto.php';
require_once dirname(__DIR__, 2) . '/php/classes/cUsuario.php';
require_once dirname(__DIR__, 2) . '/php/includes/projetoArquivos.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$id = (int)($_GET['id'] ?? 0);
$project = new cProjeto($id ?: null);
$users = (new cUsuario())->listForSelection();
$selectedResponsible = $project->getIdResponsavel() ?? (int)$_SESSION['user_id'];

if ($id > 0 && $project->getId() === null) {
    flash('error', 'Projeto não encontrado.');
    redirect(appUrl('projetos'));
}

$attachments = $project->listAttachments();
$subprojects = $project->listSubprojects();
$availableSubprojects = $project->listAvailableSubprojects();

function attachmentIcon(array $attachment): string
{
    $mimeType = (string)$attachment['mime_type'];
    $extension = (string)$attachment['extensao'];

    if (str_starts_with($mimeType, 'image/')) {
        return '🖼️';
    }
    if ($mimeType === 'application/pdf') {
        return '📕';
    }
    if (in_array($extension, ['zip', 'rar', '7z'], true)) {
        return '🗜️';
    }
    if (in_array($extension, ['xls', 'xlsx', 'csv', 'ods'], true)) {
        return '📊';
    }

    return '📄';
}
?>
<form method="post" action="<?php echo appUrl('projetos/salvar'); ?>" class="panel form projeto-form">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo (int)($project->getId() ?? 0); ?>">

    <label class="full">Nome
        <input name="nome" required maxlength="150" autofocus value="<?php echo e($project->getNome()); ?>" placeholder="Ex.: Reforma da cozinha">
    </label>
    <label class="full">Responsável
        <select name="id_responsavel">
            <option value="">Sem responsável</option>
            <?php foreach ($users as $user): ?>
                <option value="<?php echo (int)$user['id']; ?>" <?php echo $selectedResponsible === (int)$user['id'] ? 'selected' : ''; ?>>
                    <?php echo e($user['nome']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Tempo previsto
        <input name="tempo_previsto" required maxlength="100" value="<?php echo e($project->getTempoPrevisto()); ?>" placeholder="Ex.: 3 meses">
    </label>
    <label>Prioridade numérica
        <input type="number" name="ordem_prioridade" required min="1" step="1" value="<?php echo $project->getOrdemPrioridade(); ?>">
        <small>Use 1 para a prioridade mais alta.</small>
    </label>
    <label>Valor previsto
        <input type="number" name="valor_previsto" required min="0" step="0.01" value="<?php echo number_format($project->getValorPrevisto(), 2, '.', ''); ?>">
    </label>
    <label>Data de criação
        <input type="date" name="data_criacao" required value="<?php echo e($project->getDataCriacao()); ?>">
    </label>
    <label class="full">Situação
        <select name="situacao" required>
            <?php foreach (cProjeto::getSituations() as $situation): ?>
                <option value="<?php echo e($situation); ?>" <?php echo $project->getSituacao() === $situation ? 'selected' : ''; ?>>
                    <?php echo e(cProjeto::getSituationLabel($situation)); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <div class="actions full">
        <button class="primary">Salvar</button>
        <a class="button" href="<?php echo appUrl('projetos'); ?>">Voltar</a>
        <?php if ($project->getId() !== null): ?>
            <button class="danger" type="submit" formaction="<?php echo appUrl('projetos/delete'); ?>" onclick="return confirm('Excluir este projeto?');">Excluir</button>
        <?php endif; ?>
    </div>
</form>
<?php if ($project->getId() !== null): ?>
    <section class="panel project-resources" data-project-resources>
        <div class="project-tabs" role="tablist" aria-label="Recursos do projeto">
            <button type="button" class="project-tab is-active" role="tab" aria-selected="true" data-project-tab="anexos">Anexos</button>
            <button type="button" class="project-tab" role="tab" aria-selected="false" data-project-tab="subprojetos">Subprojetos</button>
        </div>

        <div class="project-tab-panel" role="tabpanel" data-project-panel="anexos">
            <form method="post" action="<?php echo appUrl('projetos/anexos/upload'); ?>" enctype="multipart/form-data" class="attachment-upload">
                <?php echo csrfField(); ?>
                <input type="hidden" name="id_projeto" value="<?php echo (int)$project->getId(); ?>">
                <label>Adicionar arquivos
                    <input type="file" name="arquivos[]" multiple required>
                    <small>Imagens, PDF e outros documentos, até 2 MB por arquivo. Arquivos executáveis não são aceitos.</small>
                </label>
                <button class="primary" type="submit">Enviar</button>
            </form>

            <?php if ($attachments === []): ?>
                <p class="empty-state">Nenhum anexo adicionado.</p>
            <?php else: ?>
                <div class="attachment-grid" aria-label="Anexos do projeto">
                    <?php foreach ($attachments as $attachment): ?>
                        <?php
                        $fileUrl = appUrl('projetos/anexos/arquivo?projeto=' . (int)$project->getId() . '&id=' . (int)$attachment['id']);
                        $downloadUrl = $fileUrl . '&download=1';
                        $previewable = isPreviewableAttachment((string)$attachment['mime_type']);
                        ?>
                        <div class="attachment-item">
                            <?php if ($previewable): ?>
                                <button
                                    type="button"
                                    class="attachment-icon"
                                    title="<?php echo e($attachment['nome_original']); ?>"
                                    aria-label="Visualizar <?php echo e($attachment['nome_original']); ?>"
                                    data-attachment-preview
                                    data-name="<?php echo e($attachment['nome_original']); ?>"
                                    data-url="<?php echo e($fileUrl); ?>"
                                    data-download="<?php echo e($downloadUrl); ?>"
                                    data-mime="<?php echo e($attachment['mime_type']); ?>"
                                ><?php echo attachmentIcon($attachment); ?></button>
                            <?php else: ?>
                                <a
                                    class="attachment-icon"
                                    href="<?php echo e($downloadUrl); ?>"
                                    title="Baixar <?php echo e($attachment['nome_original']); ?>"
                                    aria-label="Baixar <?php echo e($attachment['nome_original']); ?>"
                                ><?php echo attachmentIcon($attachment); ?></a>
                            <?php endif; ?>
                            <form method="post" action="<?php echo appUrl('projetos/anexos/delete'); ?>" class="attachment-delete">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="id_projeto" value="<?php echo (int)$project->getId(); ?>">
                                <input type="hidden" name="id_anexo" value="<?php echo (int)$attachment['id']; ?>">
                                <button type="submit" title="Excluir <?php echo e($attachment['nome_original']); ?>" aria-label="Excluir <?php echo e($attachment['nome_original']); ?>" onclick="return confirm('Excluir este anexo?');">×</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="project-tab-panel" role="tabpanel" data-project-panel="subprojetos" hidden>
            <?php if ($availableSubprojects !== []): ?>
                <form method="post" action="<?php echo appUrl('projetos/subprojetos/adicionar'); ?>" class="subproject-add-form">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="id_projeto" value="<?php echo (int)$project->getId(); ?>">
                    <label>Projeto relacionado
                        <select name="id_subprojeto" required>
                            <option value="">Selecione</option>
                            <?php foreach ($availableSubprojects as $available): ?>
                                <option value="<?php echo (int)$available['id']; ?>"><?php echo e($available['nome']); ?> — prioridade global <?php echo (int)$available['ordem_prioridade']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Status da dependência
                        <select name="status_dependencia" required>
                            <?php foreach (cProjeto::getDependencyStatuses() as $status): ?>
                                <option value="<?php echo e($status); ?>"><?php echo e(cProjeto::getDependencyStatusLabel($status)); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Prioridade neste projeto
                        <input type="number" name="ordem_prioridade" required min="1" step="1" value="<?php echo count($subprojects) + 1; ?>">
                    </label>
                    <button class="primary" type="submit">Vincular</button>
                </form>
            <?php elseif ($subprojects === []): ?>
                <p class="empty-state">Crie outro projeto para poder vinculá-lo como subprojeto.</p>
            <?php endif; ?>

            <?php if ($subprojects === []): ?>
                <p class="empty-state">Nenhum subprojeto vinculado.</p>
            <?php else: ?>
                <div class="subproject-list">
                    <?php foreach ($subprojects as $subproject): ?>
                        <article class="subproject-item">
                            <div>
                                <a href="<?php echo appUrl('projetos/editar?id=' . (int)$subproject['id_subprojeto']); ?>"><?php echo e($subproject['nome']); ?></a>
                                <small><?php echo e(cProjeto::getSituationLabel((string)$subproject['situacao'])); ?> · prioridade neste projeto <?php echo (int)$subproject['prioridade_relacao']; ?> · prioridade global <?php echo (int)$subproject['prioridade_projeto']; ?></small>
                            </div>
                            <form method="post" action="<?php echo appUrl('projetos/subprojetos/atualizar'); ?>" class="subproject-status-form">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="id_projeto" value="<?php echo (int)$project->getId(); ?>">
                                <input type="hidden" name="id_relacao" value="<?php echo (int)$subproject['id']; ?>">
                                <label>Prioridade
                                    <input type="number" name="ordem_prioridade" required min="1" step="1" value="<?php echo (int)$subproject['prioridade_relacao']; ?>">
                                </label>
                                <select name="status_dependencia" aria-label="Status da dependência de <?php echo e($subproject['nome']); ?>">
                                    <?php foreach (cProjeto::getDependencyStatuses() as $status): ?>
                                        <option value="<?php echo e($status); ?>" <?php echo $subproject['status_dependencia'] === $status ? 'selected' : ''; ?>><?php echo e(cProjeto::getDependencyStatusLabel($status)); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Atualizar</button>
                            </form>
                            <form method="post" action="<?php echo appUrl('projetos/subprojetos/delete'); ?>">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="id_projeto" value="<?php echo (int)$project->getId(); ?>">
                                <input type="hidden" name="id_relacao" value="<?php echo (int)$subproject['id']; ?>">
                                <button class="danger" type="submit" onclick="return confirm('Remover este vínculo?');">Remover</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <dialog class="attachment-dialog" data-attachment-dialog>
        <div class="attachment-dialog-header">
            <strong data-attachment-title></strong>
            <button type="button" aria-label="Fechar visualização" data-attachment-close>×</button>
        </div>
        <div class="attachment-preview" data-attachment-content></div>
        <div class="actions">
            <a class="button primary" href="#" data-attachment-download>Baixar</a>
            <button type="button" data-attachment-close>Fechar</button>
        </div>
    </dialog>
    <script src="<?php echo appUrl('assets/js/projetos.js'); ?>"></script>
<?php endif; ?>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
