<?php
$titulo = 'Nova operacao financeira';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php'; require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php'; require_once dirname(__DIR__, 2) . '/php/classes/cFatura.php';
require_once dirname(__DIR__, 2) . '/html/head.php'; require_once dirname(__DIR__, 2) . '/html/menu.php';
$idUsuario = (int)$_SESSION['user_id']; $contas = (new cConta())->listarAtivas($idUsuario); $categorias = (new cCategoria())->listarAtivas($idUsuario); $faturas = (new cFatura())->listar($idUsuario, true);
?>
<form method="post" action="<?php echo appUrl('operacoes/salvar'); ?>" class="panel form" data-operacao-form><?php echo csrfField(); ?>
<label>Natureza<select name="natureza" required><?php foreach (['receita'=>'Receita real','despesa'=>'Despesa real','transferencia'=>'Transferencia','aplicacao'=>'Aplicacao','resgate'=>'Resgate','emprestimo'=>'Emprestimo recebido','pagamento_emprestimo'=>'Pagamento de emprestimo','compra_cartao'=>'Compra no cartao','pagamento_fatura'=>'Pagamento de fatura','ajuste'=>'Ajuste'] as $value=>$label): ?><option value="<?php echo $value; ?>"><?php echo $label; ?></option><?php endforeach; ?></select></label>
<label>Data e hora<input type="datetime-local" step="1" name="data_operacao" required value="<?php echo date('Y-m-d\TH:i:s'); ?>"></label>
<label class="full">Descricao<input name="descricao" required maxlength="255"></label>
<label>Conta principal/origem<select name="id_conta_origem" required><option value="">Selecione</option><?php foreach ($contas as $conta): ?><option value="<?php echo (int)$conta['id']; ?>"><?php echo e($conta['nome'] . ' (' . $conta['tipo'] . ')'); ?></option><?php endforeach; ?></select></label>
<label>Conta destino<select name="id_conta_destino"><option value="">Nao se aplica</option><?php foreach ($contas as $conta): ?><option value="<?php echo (int)$conta['id']; ?>"><?php echo e($conta['nome'] . ' (' . $conta['tipo'] . ')'); ?></option><?php endforeach; ?></select></label>
<label>Direcao do ajuste<select name="tipo"><option value="despesa">Despesa</option><option value="receita">Receita</option></select></label>
<label>Categoria<select name="id_categoria"><option value="">Sem categoria</option><?php foreach ($categorias as $categoria): ?><option value="<?php echo (int)$categoria['id']; ?>"><?php echo e(ucfirst($categoria['tipo']) . ' - ' . $categoria['nome']); ?></option><?php endforeach; ?></select></label>
<label>Valor principal<input type="number" min="0.01" step="0.01" name="valor" required></label>
<label>Juros<input type="number" min="0" step="0.01" name="juros" value="0"></label>
<label>Fatura<select name="id_fatura"><option value="">Nao se aplica</option><?php foreach ($faturas as $fatura): ?><option value="<?php echo (int)$fatura['id']; ?>"><?php echo e($fatura['conta_nome'] . ' - ' . $fatura['competencia']); ?></option><?php endforeach; ?></select></label>
<div class="full"><small>Transferencias, aplicacoes, resgates e pagamentos criam automaticamente debito e credito. Em emprestimos, use a conta de emprestimo como principal; no pagamento, use a conta bancaria como origem e a conta de emprestimo como destino.</small></div>
<div class="actions full"><button class="primary">Salvar operacao</button><a class="button" href="<?php echo appUrl('operacoes'); ?>">Voltar</a></div></form>
<script src="<?php echo appUrl('assets/js/operacoes.js'); ?>"></script>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
