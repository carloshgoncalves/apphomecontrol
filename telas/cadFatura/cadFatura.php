<?php
$titulo = 'Cadastro de fatura';
require_once dirname(__DIR__, 2) . '/php/classes/cFatura.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';
$idUsuario = (int)$_SESSION['user_id'];
$fatura = new cFatura((int)($_GET['id'] ?? 0) ?: null, $idUsuario);
$contas = array_filter((new cConta())->listarAtivas($idUsuario), static fn(array $conta): bool => $conta['tipo'] === 'cartao_credito');
?>
<form method="post" action="<?php echo appUrl('faturas/salvar'); ?>" class="panel form">
<?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)($fatura->getId() ?? 0); ?>">
<label>Conta cartao<select name="id_conta_cartao" required><option value="">Selecione</option><?php foreach ($contas as $conta): ?><option value="<?php echo (int)$conta['id']; ?>" <?php echo $fatura->getIdContaCartao() === (int)$conta['id'] ? 'selected' : ''; ?>><?php echo e($conta['nome']); ?></option><?php endforeach; ?></select></label>
<label>Competencia<input type="month" name="competencia" required value="<?php echo e($fatura->getCompetencia() ?? date('Y-m')); ?>"></label>
<label>Fechamento<input type="date" name="data_fechamento" required value="<?php echo e($fatura->getDataFechamento() ?? date('Y-m-d')); ?>"></label>
<label>Vencimento<input type="date" name="data_vencimento" required value="<?php echo e($fatura->getDataVencimento() ?? date('Y-m-d')); ?>"></label>
<label>Valor total<input type="number" min="0" step="0.01" name="valor_total" required value="<?php echo e((string)$fatura->getValorTotal()); ?>"></label>
<label>Status<select name="status"><?php foreach (['aberta'=>'Aberta','fechada'=>'Fechada','paga'=>'Paga','estornada'=>'Estornada'] as $value=>$label): ?><option value="<?php echo $value; ?>" <?php echo $fatura->getStatus() === $value ? 'selected' : ''; ?>><?php echo $label; ?></option><?php endforeach; ?></select></label>
<div class="actions full"><button class="primary">Salvar</button><a class="button" href="<?php echo appUrl('faturas'); ?>">Voltar</a><?php if ($fatura->getId()): ?><button class="danger" formaction="<?php echo appUrl('faturas/delete'); ?>">Excluir</button><?php endif; ?></div>
</form>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
