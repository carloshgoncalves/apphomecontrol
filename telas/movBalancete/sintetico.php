<?php

$titulo = 'Balancete sintetico';

require_once dirname(__DIR__, 2) . '/php/classes/cLancamento.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$idUsuario = (int)$_SESSION['user_id'];
$primeiroDiaMes = date('Y-m-01');
$ultimoDiaMes = date('Y-m-t');
$dataInicial = is_string($_GET['data_inicial'] ?? null) ? $_GET['data_inicial'] : $primeiroDiaMes;
$dataFinal = is_string($_GET['data_final'] ?? null) ? $_GET['data_final'] : $ultimoDiaMes;
$idConta = filter_input(INPUT_GET, 'id_conta', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

$dataInicialValida = DateTimeImmutable::createFromFormat('!Y-m-d', $dataInicial);
$dataFinalValida = DateTimeImmutable::createFromFormat('!Y-m-d', $dataFinal);

if (!$dataInicialValida || $dataInicialValida->format('Y-m-d') !== $dataInicial) {
    $dataInicial = $primeiroDiaMes;
}

if (!$dataFinalValida || $dataFinalValida->format('Y-m-d') !== $dataFinal) {
    $dataFinal = $ultimoDiaMes;
}

if ($dataInicial > $dataFinal) {
    [$dataInicial, $dataFinal] = [$dataFinal, $dataInicial];
}

$balancete = (new cLancamento())->getSyntheticBalance($idUsuario, $dataInicial, $dataFinal, $idConta);
$contas = (new cConta())->listarAtivas($idUsuario);
$totais = $balancete['totais'];
?>
<form class="filters panel balancete-filtros" method="get" action="<?php echo appUrl('balancete-sintetico'); ?>">
    <input type="hidden" name="r" value="balancete-sintetico">
    <label>Data inicial
        <input type="date" name="data_inicial" value="<?php echo e($dataInicial); ?>" required>
    </label>
    <label>Data final
        <input type="date" name="data_final" value="<?php echo e($dataFinal); ?>" required>
    </label>
    <label>Conta
        <select name="id_conta">
            <option value="">Todas as contas</option>
            <?php foreach ($contas as $conta): ?>
                <option value="<?php echo (int)$conta['id']; ?>" <?php echo $idConta === (int)$conta['id'] ? 'selected' : ''; ?>>
                    <?php echo e($conta['nome']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="primary">Gerar balancete</button>
</form>

<section class="grid balancete-resumo">
    <article class="card">
        <span>Saldo anterior</span>
        <strong class="<?php echo (float)$totais['saldo_anterior'] >= 0 ? 'positive' : 'negative'; ?>">
            <?php echo money_br($totais['saldo_anterior']); ?>
        </strong>
    </article>
    <article class="card">
        <span>Receitas do periodo</span>
        <strong class="positive"><?php echo money_br($totais['receitas']); ?></strong>
    </article>
    <article class="card">
        <span>Despesas do periodo</span>
        <strong class="negative"><?php echo money_br($totais['despesas']); ?></strong>
    </article>
    <article class="card">
        <span>Resultado do periodo</span>
        <strong class="<?php echo (float)$totais['resultado'] >= 0 ? 'positive' : 'negative'; ?>">
            <?php echo money_br($totais['resultado']); ?>
        </strong>
    </article>
</section>

<section class="panel balancete-secao">
    <h2>Resumo por conta</h2>
    <?php if ($balancete['contas'] === []): ?>
        <div class="empty-state">Nenhum lancamento ativo encontrado no periodo informado.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Conta</th><th>Banco</th><th class="right">Lancamentos</th><th class="right">Receitas</th><th class="right">Despesas</th><th class="right">Resultado</th></tr>
            </thead>
            <tbody>
                <?php foreach ($balancete['contas'] as $conta): ?>
                    <?php $resultadoConta = (float)$conta['receitas'] - (float)$conta['despesas']; ?>
                    <tr>
                        <td><?php echo e($conta['conta_nome']); ?></td>
                        <td><?php echo e($conta['banco_nome']); ?></td>
                        <td class="right"><?php echo (int)$conta['quantidade']; ?></td>
                        <td class="right positive"><?php echo money_br($conta['receitas']); ?></td>
                        <td class="right negative"><?php echo money_br($conta['despesas']); ?></td>
                        <td class="right <?php echo $resultadoConta >= 0 ? 'positive' : 'negative'; ?>"><?php echo money_br($resultadoConta); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="balancete-total">
                    <td colspan="2">Total</td>
                    <td class="right"><?php echo (int)$totais['quantidade']; ?></td>
                    <td class="right positive"><?php echo money_br($totais['receitas']); ?></td>
                    <td class="right negative"><?php echo money_br($totais['despesas']); ?></td>
                    <td class="right <?php echo (float)$totais['resultado'] >= 0 ? 'positive' : 'negative'; ?>"><?php echo money_br($totais['resultado']); ?></td>
                </tr>
            </tfoot>
        </table>
    <?php endif; ?>
</section>

<section class="panel balancete-secao">
    <h2>Resumo por categoria</h2>
    <?php if ($balancete['categorias'] === []): ?>
        <div class="empty-state">Nenhuma categoria movimentada no periodo informado.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Tipo</th><th>Categoria</th><th class="right">Lancamentos</th><th class="right">Participacao</th><th class="right">Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($balancete['categorias'] as $categoria): ?>
                    <?php
                    $totalTipo = $categoria['tipo'] === 'receita' ? (float)$totais['receitas'] : (float)$totais['despesas'];
                    $participacao = $totalTipo > 0 ? ((float)$categoria['total'] / $totalTipo) * 100 : 0;
                    ?>
                    <tr>
                        <td><?php echo $categoria['tipo'] === 'receita' ? 'Receita' : 'Despesa'; ?></td>
                        <td>
                            <?php if (!empty($categoria['categoria_cor'])): ?><span class="swatch" style="background: <?php echo e($categoria['categoria_cor']); ?>"></span><?php endif; ?>
                            <?php echo e($categoria['categoria_nome']); ?>
                        </td>
                        <td class="right"><?php echo (int)$categoria['quantidade']; ?></td>
                        <td class="right"><?php echo number_format($participacao, 1, ',', '.'); ?>%</td>
                        <td class="right <?php echo $categoria['tipo'] === 'receita' ? 'positive' : 'negative'; ?>"><?php echo money_br($categoria['total']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
