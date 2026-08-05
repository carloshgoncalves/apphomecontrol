<?php

$titulo = 'Importar extrato';

require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cLayoutsExtrato.php';
require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$idUsuario = (int)$_SESSION['user_id'];
$bancos = (new cBanco())->listarAtivos($idUsuario);
$contas = (new cConta())->listarAtivas($idUsuario);
$lotes = (new cExtratoImportacao())->listar($idUsuario, ['ordenar' => $_GET['ordenar'] ?? '', 'direcao' => $_GET['direcao'] ?? '']);
$layoutsPorBanco = [];
foreach ($bancos as $banco) {
    $layoutsPorBanco[(int)$banco['id']] = array_map(fn(cLayoutExtratoInterface $layout): array => ['codigo' => $layout->getCodigo(), 'nome' => $layout->getNome(), 'extensoes' => $layout->getExtensoes()], cLayoutsExtrato::listarPorCodigoBanco($banco['codigo']));
}
$contasParaImportacao = array_map(fn(array $conta): array => [
    'id' => (int)$conta['id'],
    'id_banco' => (int)$conta['id_banco'],
    'nome' => $conta['nome'],
    'agencia' => (string)($conta['agencia'] ?? ''),
], $contas);
?>
<section class="panel">
    <form method="post" action="<?php echo appUrl('extratos/importar'); ?>" class="form" enctype="multipart/form-data" data-extrato-form>
        <?php echo csrfField(); ?>
        <label>Banco
            <select name="id_banco" required data-extrato-banco>
                <option value="">Selecione</option>
                <?php foreach ($bancos as $banco): ?>
                    <option value="<?php echo (int)$banco['id']; ?>"><?php echo e($banco['nome']); ?><?php echo $banco['codigo'] ? ' (' . e($banco['codigo']) . ')' : ''; ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Agencia
            <select name="agencia" data-extrato-agencia disabled>
                <option value="">Selecione o banco</option>
            </select>
        </label>
        <label>Conta corrente
            <select name="id_conta" required data-extrato-conta disabled>
                <option value="">Selecione a agencia</option>
            </select>
        </label>
        <label>Layout
            <select name="layout_codigo" data-extrato-layout disabled>
                <option value="">Selecione o banco</option>
            </select>
        </label>
        <label>Data do extrato
            <input type="date" name="data_extrato" required value="<?php echo date('Y-m-d'); ?>">
        </label>
        <label>Periodo de referencia
            <input type="month" name="periodo" required value="<?php echo date('Y-m'); ?>">
        </label>
        <label>Arquivo do extrato
            <input type="file" name="arquivo" required data-extrato-arquivo accept=".csv,text/csv,.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
        </label>
        <div class="actions full"><button class="primary">Importar para validacao</button></div>
    </form>
</section>

<section class="panel">
    <table>
        <thead><tr><th><?php echo sortHeader('extratos', 'lote', 'Lote'); ?></th><th><?php echo sortHeader('extratos', 'periodo', 'Referencia'); ?></th><th><?php echo sortHeader('extratos', 'banco', 'Banco / conta'); ?></th><th><?php echo sortHeader('extratos', 'layout', 'Layout'); ?></th><th><?php echo sortHeader('extratos', 'itens', 'Itens'); ?></th><th><?php echo sortHeader('extratos', 'status', 'Status'); ?></th><th class="right">Acoes</th></tr></thead>
        <tbody>
            <?php foreach ($lotes as $lote): ?>
                <?php
                $emValidacao = $lote['status'] === 'importado';
                $processado = $lote['status'] === 'processado';
                $status = $lote['status'] === 'estornado' ? 'Estornado' : ($processado ? 'Processado' : 'Em validacao');
                ?>
                <tr>
                    <td>#<?php echo (int)$lote['id']; ?><br><small><?php echo date_br($lote['data_extrato']); ?></small></td>
                    <td><?php echo e($lote['periodo']); ?></td>
                    <td><?php echo e($lote['banco_nome']); ?><br><small><?php echo e($lote['conta_nome']); ?></small></td>
                    <td><?php echo e($lote['layout_codigo']); ?></td>
                    <td><?php echo (int)$lote['total_itens']; ?></td>
                    <td><?php echo e($status); ?></td>
                    <td class="right lote-acoes">
                        <?php if ($emValidacao): ?>
                            <a class="icon-button icon-success" href="<?php echo appUrl('extratos/itens?id=' . (int)$lote['id']); ?>" title="Validar Itens" aria-label="Validar Itens">&#10003;</a>
                            <button class="icon-button" type="button" title="Editar Lote" aria-label="Editar Lote" data-lote-dialog-open="editar-lote-<?php echo (int)$lote['id']; ?>">&#9998;</button>
                            <form method="post" action="<?php echo appUrl('extratos/excluir'); ?>" onsubmit="return confirm('Excluir este lote e todos os seus itens?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="id_importacao" value="<?php echo (int)$lote['id']; ?>">
                                <button class="icon-button icon-danger" title="Excluir Lote" aria-label="Excluir Lote">&#128465;</button>
                            </form>
                        <?php elseif ($processado): ?>
                            <form method="post" action="<?php echo appUrl('extratos/estornar'); ?>" onsubmit="return confirm('Estornar este lote e seus lancamentos?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="id_importacao" value="<?php echo (int)$lote['id']; ?>">
                                <button class="icon-button icon-danger" title="Estornar Lote" aria-label="Estornar Lote">&#8634;</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php foreach ($lotes as $lote): ?>
    <?php if ($lote['status'] !== 'importado') continue; ?>
    <dialog id="editar-lote-<?php echo (int)$lote['id']; ?>" class="lote-dialog">
        <form method="post" action="<?php echo appUrl('extratos/editar'); ?>" class="form" data-lote-edicao>
            <?php echo csrfField(); ?>
            <input type="hidden" name="id_importacao" value="<?php echo (int)$lote['id']; ?>">
            <label>Banco
                <select name="id_banco" required data-lote-banco>
                    <?php foreach ($bancos as $banco): ?>
                        <option value="<?php echo (int)$banco['id']; ?>" <?php echo (int)$lote['id_banco'] === (int)$banco['id'] ? 'selected' : ''; ?>><?php echo e($banco['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Agencia
                <select name="agencia" required data-lote-agencia data-current-agencia="<?php echo e((string)$lote['conta_agencia']); ?>"></select>
            </label>
            <label>Conta corrente
                <select name="id_conta" required data-lote-conta data-current-conta="<?php echo (int)$lote['id_conta']; ?>"></select>
            </label>
            <label>Data do extrato
                <input type="date" name="data_extrato" required value="<?php echo e($lote['data_extrato']); ?>">
            </label>
            <label>Periodo de referencia
                <input type="month" name="periodo" required value="<?php echo e($lote['periodo']); ?>">
            </label>
            <div class="actions full">
                <button class="primary">Salvar</button>
                <button type="button" data-lote-dialog-close>Cancelar</button>
            </div>
        </form>
    </dialog>
<?php endforeach; ?>
<script>window.extratoLayouts = <?php echo json_encode($layoutsPorBanco, JSON_UNESCAPED_UNICODE); ?>;</script>
<script>window.extratoContas = <?php echo json_encode($contasParaImportacao, JSON_UNESCAPED_UNICODE); ?>;</script>
<script src="<?php echo appUrl('assets/js/extratos.js'); ?>"></script>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
