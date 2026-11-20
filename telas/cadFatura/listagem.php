<?php
$titulo = 'Faturas';
require_once dirname(__DIR__, 2) . '/php/classes/cFatura.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';
$faturas = (new cFatura())->listar((int)$_SESSION['user_id']);
?>
<div class="actions"><a class="button primary" href="<?php echo appUrl('faturas/nova'); ?>">Nova fatura</a></div>
<section class="panel"><table>
<thead><tr><th>Cartao</th><th>Competencia</th><th>Fechamento</th><th>Vencimento</th><th>Status</th><th class="right">Total</th><th class="right">Pago</th><th class="right">Acoes</th></tr></thead>
<tbody><?php foreach ($faturas as $fatura): ?><tr>
<td><?php echo e($fatura['conta_nome']); ?></td><td><?php echo e($fatura['competencia']); ?></td><td><?php echo date_br($fatura['data_fechamento']); ?></td><td><?php echo date_br($fatura['data_vencimento']); ?></td><td><?php echo e(ucfirst($fatura['status'])); ?></td><td class="right"><?php echo money_br($fatura['valor_total']); ?></td><td class="right"><?php echo money_br($fatura['valor_pago']); ?></td><td class="right"><a href="<?php echo appUrl('faturas/editar?id=' . (int)$fatura['id']); ?>">Editar</a></td>
</tr><?php endforeach; ?></tbody></table></section>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
