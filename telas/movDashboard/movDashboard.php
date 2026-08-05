<?php

$titulo = 'Dashboard';

require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/php/classes/cLancamento.php';
require_once dirname(__DIR__, 2) . '/php/classes/cDashboard.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$idUsuario = (int)$_SESSION['user_id'];
$conta = new cConta();
$lancamento = new cLancamento();
$dashboard = new cDashboard();

$resumo = $lancamento->resumoMes($idUsuario);
$contas = $conta->listar($idUsuario);
$ultimos = $lancamento->ultimos($idUsuario);
$saldoTotal = $dashboard->saldoTotal($idUsuario);
?>
<section class="grid">
    <article class="card">
        <span>Receitas do mes</span>
        <strong><?php echo money_br($resumo['receitas'] ?? 0); ?></strong>
    </article>
    <article class="card">
        <span>Despesas do mes</span>
        <strong><?php echo money_br($resumo['despesas'] ?? 0); ?></strong>
    </article>
    <article class="card">
        <span>Saldo total</span>
        <strong><?php echo money_br($saldoTotal); ?></strong>
    </article>
</section>

<section class="split">
    <div class="panel">
        <h2>Contas</h2>
        <table>
            <thead>
                <tr><th>Conta</th><th>Banco</th><th class="right">Saldo</th></tr>
            </thead>
            <tbody>
                <?php foreach ($contas as $item): ?>
                    <tr>
                        <td><?php echo e($item['nome']); ?></td>
                        <td><?php echo e($item['banco_nome']); ?></td>
                        <td class="right"><?php echo money_br($item['saldo_atual']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h2>Ultimos lancamentos</h2>
        <table>
            <thead>
                <tr><th>Data</th><th>Descricao</th><th class="right">Valor</th></tr>
            </thead>
            <tbody>
                <?php foreach ($ultimos as $item): ?>
                    <tr>
                        <td><?php echo date_br($item['data_movimento']); ?></td>
                        <td><?php echo e($item['descricao']); ?></td>
                        <td class="right <?php echo $item['tipo'] === 'receita' ? 'positive' : 'negative'; ?>">
                            <?php echo money_br($item['valor']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>

