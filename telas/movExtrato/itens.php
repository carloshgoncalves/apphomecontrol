<?php

$titulo = 'Validar itens do extrato';
require_once dirname(__DIR__, 2) . '/php/classes/cExtratoImportacao.php';
require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$idUsuario = (int)$_SESSION['user_id'];
$idImportacao = (int)($_GET['id'] ?? 0);
$model = new cExtratoImportacao();
$lote = $model->initById($idImportacao, $idUsuario);
if (!$lote) { flash('error', 'Lote de importacao nao encontrado.'); redirect(appUrl('extratos')); }
$filtrosPermitidos = [
    'status' => ['', 'pendente', 'validado'],
    'tipo' => ['', 'receita', 'despesa'],
    'ordenar' => ['', 'data', 'descricao', 'identificador', 'documento', 'tipo', 'valor', 'categoria', 'status'],
    'direcao' => ['', 'asc', 'desc'],
];
$filtrosSalvos = $_SESSION['extrato_itens_filtros'][$idImportacao] ?? [];
$filtros = [];

foreach ($filtrosPermitidos as $nome => $valoresPermitidos) {
    $valor = array_key_exists($nome, $_GET) ? $_GET[$nome] : ($filtrosSalvos[$nome] ?? '');
    $valor = is_string($valor) && in_array($valor, $valoresPermitidos, true) ? $valor : '';
    $filtros[$nome] = $valor;
    $_GET[$nome] = $valor;
}

$_SESSION['extrato_itens_filtros'][$idImportacao] = $filtros;
$itens = $model->listarItens($idImportacao, $idUsuario, $filtros);
$totais = $model->getTotalizadores($idImportacao, $idUsuario);
$categorias = (new cCategoria())->listarAtivas((int)$lote['id_usuario']);
?>
<div class="actions">
    <a class="button" href="<?php echo appUrl('extratos'); ?>">Voltar aos lotes</a>
    <form method="post" action="<?php echo appUrl('extratos/validar-todos'); ?>"><?php echo csrfField(); ?><input type="hidden" name="id_importacao" value="<?php echo $idImportacao; ?>"><button>Validar todos pendentes</button></form>
    <form method="post" action="<?php echo appUrl('extratos/gerar-lancamentos'); ?>"><?php echo csrfField(); ?><input type="hidden" name="id_importacao" value="<?php echo $idImportacao; ?>"><button class="primary">Gerar lancamentos validados</button></form>
</div>
<section class="panel"><strong>Lote #<?php echo $idImportacao; ?></strong> | <?php echo e($lote['banco_nome']); ?> | <?php echo e($lote['conta_nome']); ?> | responsavel <?php echo e($lote['usuario_nome']); ?> | referencia <?php echo e($lote['periodo']); ?></section>
<form class="filters panel extrato-filtros" method="get" action="<?php echo appUrl('extratos/itens'); ?>">
    <input type="hidden" name="r" value="extratos/itens">
    <input type="hidden" name="id" value="<?php echo $idImportacao; ?>">
    <select name="status" onchange="this.form.submit()">
        <option value="">Todos</option>
        <option value="pendente" <?php echo $filtros['status'] === 'pendente' ? 'selected' : ''; ?>>Pendentes</option>
        <option value="validado" <?php echo $filtros['status'] === 'validado' ? 'selected' : ''; ?>>Validados</option>
    </select>
    <select name="tipo" onchange="this.form.submit()">
        <option value="">Todos os tipos</option>
        <option value="despesa" <?php echo $filtros['tipo'] === 'despesa' ? 'selected' : ''; ?>>Debitos</option>
        <option value="receita" <?php echo $filtros['tipo'] === 'receita' ? 'selected' : ''; ?>>Creditos</option>
    </select>
</form>
<section class="panel" data-extrato-itens data-status-filtro="<?php echo e($filtros['status']); ?>"><table><thead><tr><th><?php echo sortHeader('extratos/itens', 'data', 'Data e hora'); ?></th><th><?php echo sortHeader('extratos/itens', 'descricao', 'Descricao'); ?></th><th><?php echo sortHeader('extratos/itens', 'identificador', 'Identificador'); ?></th><th><?php echo sortHeader('extratos/itens', 'documento', 'Documento'); ?></th><th><?php echo sortHeader('extratos/itens', 'tipo', 'Tipo'); ?></th><th class="right"><?php echo sortHeader('extratos/itens', 'valor', 'Valor'); ?></th><th><?php echo sortHeader('extratos/itens', 'categoria', 'Categoria'); ?></th><th><?php echo sortHeader('extratos/itens', 'status', 'Status'); ?></th><th class="right">Acao</th></tr></thead><tbody>
<?php foreach ($itens as $item): ?>
<?php $formId = 'validar-item-' . (int)$item['id']; $statusClass = $item['status'] === 'validado' ? 'status-validado' : ($item['status'] === 'pendente' ? 'status-pendente' : ''); ?>
<tr data-extrato-item="<?php echo (int)$item['id']; ?>"><td><?php echo datetime_br($item['data_movimento']); ?></td><td><?php echo e($item['descricao']); ?><?php if ($item['estabelecimento'] || $item['parcela_total']): ?><br><small><?php echo e($item['estabelecimento']); ?><?php echo $item['parcela_total'] ? ' | Parcela ' . (int)$item['parcela_atual'] . '/' . (int)$item['parcela_total'] : ''; ?></small><?php endif; ?></td><td><?php echo e($item['identificador_origem']); ?></td><td><?php echo e($item['documento']); ?></td><td><?php echo $item['tipo'] === 'receita' ? 'Receita' : 'Despesa'; ?></td><td class="right <?php echo $item['tipo'] === 'receita' ? 'positive' : 'negative'; ?>"><?php echo money_br($item['valor']); ?></td><td><select name="id_categoria" form="<?php echo $formId; ?>"><option value="">Sem categoria</option><?php foreach ($categorias as $categoria): if ($categoria['tipo'] !== $item['tipo']) continue; ?><option value="<?php echo (int)$categoria['id']; ?>" <?php echo (string)$item['id_categoria'] === (string)$categoria['id'] ? 'selected' : ''; ?>><?php echo e($categoria['nome']); ?></option><?php endforeach; ?></select></td><td class="<?php echo $statusClass; ?>" data-item-status><?php echo e(ucfirst($item['status'])); ?></td><td class="right" data-item-acao><?php if ($item['status'] === 'pendente'): ?><form id="<?php echo $formId; ?>" method="post" action="<?php echo appUrl('extratos/validar'); ?>" data-validar-item><?php echo csrfField(); ?><input type="hidden" name="id_importacao" value="<?php echo $idImportacao; ?>"><input type="hidden" name="id_item" value="<?php echo (int)$item['id']; ?>"><button>Validar</button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></section>
<section class="panel split extrato-totalizadores">
    <div>
        <h2>Importado</h2>
        <dl class="totalizadores-lista">
            <div><dt>Qtde</dt><dd><?php echo (int)$totais['importado_qtde']; ?></dd></div>
            <div><dt>Creditos</dt><dd class="positive"><?php echo money_br($totais['importado_creditos']); ?></dd></div>
            <div><dt>Debitos</dt><dd class="negative"><?php echo money_br($totais['importado_debitos']); ?></dd></div>
            <div><dt>Saldo</dt><dd class="<?php echo (float)$totais['importado_saldo'] >= 0 ? 'positive' : 'negative'; ?>"><?php echo money_br($totais['importado_saldo']); ?></dd></div>
        </dl>
    </div>
    <div>
        <h2>Validado</h2>
        <dl class="totalizadores-lista">
            <div><dt>Qtde</dt><dd data-validado-qtde><?php echo (int)$totais['validado_qtde']; ?></dd></div>
            <div><dt>Saldo</dt><dd class="<?php echo (float)$totais['validado_saldo'] >= 0 ? 'positive' : 'negative'; ?>" data-validado-saldo><?php echo money_br($totais['validado_saldo']); ?></dd></div>
        </dl>
    </div>
</section>
<script src="<?php echo appUrl('assets/js/extrato-itens.js?v=' . filemtime(dirname(__DIR__, 2) . '/public/assets/js/extrato-itens.js')); ?>"></script>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
