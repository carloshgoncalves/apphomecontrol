<?php

$titulo = 'Cadastro de conta';

require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$idUsuario = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? 0);
$conta = new cConta($id ?: null, $idUsuario);
$bancos = (new cBanco())->listarAtivos($idUsuario);
$agencias = (new cConta())->listarAgenciasPorBanco($idUsuario);
$agenciasPorBanco = [];
foreach ($agencias as $agencia) {
    $agenciasPorBanco[(int)$agencia['id_banco']][] = $agencia['agencia'];
}
?>
<form method="post" action="<?php echo appUrl('contas/salvar'); ?>" class="panel form">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo (int)($conta->getId() ?? 0); ?>">

    <label>Banco
        <select name="id_banco" required data-conta-banco>
            <option value="">Selecione o banco</option>
            <?php foreach ($bancos as $banco): ?>
                <option value="<?php echo (int)$banco['id']; ?>" <?php echo (int)$conta->getIdBanco() === (int)$banco['id'] ? 'selected' : ''; ?>>
                    <?php echo e($banco['nome']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Nome
        <input name="nome" required maxlength="120" value="<?php echo e($conta->getNome()); ?>">
    </label>
    <label>Tipo
        <select name="tipo">
            <?php foreach (['corrente' => 'Corrente', 'poupanca' => 'Poupanca', 'carteira' => 'Carteira', 'investimento' => 'Investimento', 'cartao_credito' => 'Cartao de credito', 'emprestimo' => 'Emprestimo', 'outro' => 'Outro'] as $value => $label): ?>
                <option value="<?php echo e($value); ?>" <?php echo $conta->getTipo() === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Agencia
        <input name="agencia" maxlength="30" list="agencias-do-banco" data-conta-agencia value="<?php echo e($conta->getAgencia()); ?>">
        <small>Obrigatoria para contas bancarias; opcional para cartoes e emprestimos.</small>
        <datalist id="agencias-do-banco" data-conta-agencias></datalist>
    </label>
    <label>Numero
        <input name="numero" maxlength="80" value="<?php echo e($conta->getNumero()); ?>">
    </label>
    <label>Saldo inicial
        <input name="saldo_inicial" type="number" step="0.01" value="<?php echo e((string)$conta->getSaldoInicial()); ?>">
    </label>
    <label>Cor
        <input type="color" name="cor" value="<?php echo e($conta->getCor()); ?>">
    </label>
    <label class="checkbox">
        <input type="checkbox" name="ativo" value="1" <?php echo $conta->getAtivo() ? 'checked' : ''; ?>> Ativa
    </label>
    <div class="actions full">
        <button class="primary">Salvar</button>
        <a class="button" href="<?php echo appUrl('contas'); ?>">Voltar</a>
        <?php if ($conta->getId()): ?>
            <button class="danger" type="submit" formaction="<?php echo appUrl('contas/delete'); ?>">Excluir</button>
        <?php endif; ?>
    </div>
</form>
<script>window.contaAgenciasPorBanco = <?php echo json_encode($agenciasPorBanco, JSON_UNESCAPED_UNICODE); ?>;</script>
<script src="<?php echo appUrl('assets/js/contas.js'); ?>"></script>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
