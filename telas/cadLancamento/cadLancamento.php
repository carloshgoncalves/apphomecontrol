<?php

$titulo = 'Cadastro de lancamento';

require_once dirname(__DIR__, 2) . '/php/classes/cLancamento.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/php/classes/cCategoria.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$idUsuario = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? 0);
$lancamento = new cLancamento($id ?: null, $idUsuario);
$contas = (new cConta())->listarAtivas($idUsuario);
$categorias = (new cCategoria())->listarAtivas($idUsuario);
$dataMovimento = $lancamento->getDataMovimento();
$dataMovimentoInput = $dataMovimento ? date('Y-m-d\TH:i:s', strtotime($dataMovimento)) : date('Y-m-d\TH:i:s');
?>
<form method="post" action="<?php echo appUrl('lancamentos/salvar'); ?>" class="panel form">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo (int)($lancamento->getId() ?? 0); ?>">

    <label>Conta
        <select name="id_conta" required>
            <?php foreach ($contas as $conta): ?>
                <option value="<?php echo (int)$conta['id']; ?>" <?php echo (int)$lancamento->getIdConta() === (int)$conta['id'] ? 'selected' : ''; ?>>
                    <?php echo e($conta['nome']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Tipo
        <select name="tipo">
            <option value="despesa" <?php echo $lancamento->getTipo() === 'despesa' ? 'selected' : ''; ?>>Despesa</option>
            <option value="receita" <?php echo $lancamento->getTipo() === 'receita' ? 'selected' : ''; ?>>Receita</option>
        </select>
    </label>
    <label>Categoria
        <select name="id_categoria">
            <option value="">Sem categoria</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?php echo (int)$categoria['id']; ?>" <?php echo (int)$lancamento->getIdCategoria() === (int)$categoria['id'] ? 'selected' : ''; ?>>
                    <?php echo $categoria['tipo'] === 'receita' ? 'Receita' : 'Despesa'; ?> - <?php echo e($categoria['nome']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Data e hora
        <input type="datetime-local" name="data_movimento" step="1" required value="<?php echo e($dataMovimentoInput); ?>">
    </label>
    <label class="full">Descricao
        <input name="descricao" required maxlength="255" value="<?php echo e($lancamento->getDescricao()); ?>">
    </label>
    <label>Valor
        <input name="valor" type="number" step="0.01" min="0.01" required value="<?php echo e((string)$lancamento->getValor()); ?>">
    </label>
    <label>Status
        <select name="status">
            <option value="ativo" <?php echo $lancamento->getStatus() === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
            <option value="pendente" <?php echo $lancamento->getStatus() === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
        </select>
    </label>
    <label class="full">Observacoes
        <textarea name="observacao" rows="4"><?php echo e($lancamento->getObservacao()); ?></textarea>
    </label>
    <div class="actions full">
        <button class="primary">Salvar</button>
        <a class="button" href="<?php echo appUrl('lancamentos'); ?>">Voltar</a>
        <?php if ($lancamento->getId()): ?>
            <button class="danger" type="submit" formaction="<?php echo appUrl('lancamentos/delete'); ?>">Excluir</button>
        <?php endif; ?>
    </div>
</form>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
