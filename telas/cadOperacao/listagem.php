<?php
$titulo = 'Operacoes financeiras';
require_once dirname(__DIR__, 2) . '/php/classes/cOperacaoFinanceira.php';
require_once dirname(__DIR__, 2) . '/html/head.php'; require_once dirname(__DIR__, 2) . '/html/menu.php';
$idUsuario = (int)$_SESSION['user_id']; $model = new cOperacaoFinanceira();
$operacoes = $model->listar($idUsuario); $sugestoes = $model->listarSugestoes($idUsuario); $semOperacao = $model->listarLancamentosSemOperacao($idUsuario);
$debitos = array_filter($semOperacao, static fn(array $item): bool => $item['tipo'] === 'despesa');
$creditos = array_filter($semOperacao, static fn(array $item): bool => $item['tipo'] === 'receita');
$labels = ['receita'=>'Receita','despesa'=>'Despesa','transferencia'=>'Transferencia','aplicacao'=>'Aplicacao','resgate'=>'Resgate','emprestimo'=>'Emprestimo','pagamento_emprestimo'=>'Pagamento de emprestimo','compra_cartao'=>'Compra no cartao','pagamento_fatura'=>'Pagamento de fatura','ajuste'=>'Ajuste','estorno'=>'Estorno'];
?>
<div class="actions"><a class="button primary" href="<?php echo appUrl('operacoes/nova'); ?>">Nova operacao</a></div>
<section class="panel"><h2>Operacoes</h2><table><thead><tr><th>Data</th><th>Natureza</th><th>Descricao</th><th>Movimentos</th><th>Status</th><th class="right">Acoes</th></tr></thead><tbody>
<?php foreach ($operacoes as $op): ?><tr><td><?php echo datetime_br($op['data_operacao']); ?></td><td><?php echo e($labels[$op['natureza']] ?? $op['natureza']); ?></td><td><?php echo e($op['descricao']); ?></td><td><?php echo e($op['movimentos']); ?></td><td><?php echo e(ucfirst($op['status'])); ?></td><td class="right"><?php if ($op['status'] === 'ativo' && $op['natureza'] !== 'estorno'): ?><form method="post" action="<?php echo appUrl('operacoes/estornar'); ?>" onsubmit="return confirm('Estornar esta operacao?');"><?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$op['id']; ?>"><button class="danger">Estornar</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></section>
<section class="panel"><h2>Conciliar movimentos existentes</h2><p>Vincula um debito e um credito de mesmo valor sem criar novos lancamentos.</p>
<form method="post" action="<?php echo appUrl('operacoes/vincular'); ?>" class="form"><?php echo csrfField(); ?>
<label>Natureza<select name="natureza"><option value="transferencia">Transferencia</option><option value="aplicacao">Aplicacao</option><option value="resgate">Resgate</option><option value="pagamento_fatura">Pagamento de fatura</option><option value="emprestimo">Emprestimo</option></select></label>
<label>Debito<select name="id_debito" required><option value="">Selecione</option><?php foreach ($debitos as $item): ?><option value="<?php echo (int)$item['id']; ?>"><?php echo e(datetime_br($item['data_movimento']) . ' | ' . $item['conta_nome'] . ' | ' . money_br($item['valor']) . ' | ' . $item['descricao']); ?></option><?php endforeach; ?></select></label>
<label>Credito<select name="id_credito" required><option value="">Selecione</option><?php foreach ($creditos as $item): ?><option value="<?php echo (int)$item['id']; ?>"><?php echo e(datetime_br($item['data_movimento']) . ' | ' . $item['conta_nome'] . ' | ' . money_br($item['valor']) . ' | ' . $item['descricao']); ?></option><?php endforeach; ?></select></label>
<div class="actions full"><button class="primary">Vincular</button></div></form></section>
<?php if ($sugestoes): ?><section class="panel"><h2>Sugestoes automaticas</h2><table><thead><tr><th>Debito</th><th>Credito</th><th class="right">Valor</th><th></th></tr></thead><tbody><?php foreach ($sugestoes as $item): ?><tr><td><?php echo e($item['conta_debito'] . ' - ' . $item['descricao_debito']); ?></td><td><?php echo e($item['conta_credito'] . ' - ' . $item['descricao_credito']); ?></td><td class="right"><?php echo money_br($item['valor']); ?></td><td><form method="post" action="<?php echo appUrl('operacoes/vincular'); ?>"><?php echo csrfField(); ?><input type="hidden" name="natureza" value="transferencia"><input type="hidden" name="id_debito" value="<?php echo (int)$item['id_debito']; ?>"><input type="hidden" name="id_credito" value="<?php echo (int)$item['id_credito']; ?>"><button>Vincular</button></form></td></tr><?php endforeach; ?></tbody></table></section><?php endif; ?>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
