<?php

$titulo = 'Contas';

require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/php/classes/cBanco.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$model = new cConta();
$idUsuario = (int)$_SESSION['user_id'];
$filtros = [
    'busca' => $_GET['busca'] ?? '',
    'id_banco' => $_GET['id_banco'] ?? '',
    'tipo' => $_GET['tipo'] ?? '',
    'ativo' => $_GET['ativo'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? '',
    'direcao' => $_GET['direcao'] ?? '',
];
$lista = $model->listar($idUsuario, $filtros);
$bancos = (new cBanco())->listarAtivos($idUsuario);
?>
<form class="filters panel" method="get" action="<?php echo appUrl('contas'); ?>">
    <input type="hidden" name="r" value="contas">
    <input name="busca" placeholder="Conta, banco, agencia ou numero" value="<?php echo e($filtros['busca']); ?>">
    <select name="id_banco">
        <option value="">Todos os bancos</option>
        <?php foreach ($bancos as $banco): ?>
            <option value="<?php echo (int)$banco['id']; ?>" <?php echo (string)$filtros['id_banco'] === (string)$banco['id'] ? 'selected' : ''; ?>>
                <?php echo e($banco['nome']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="tipo">
        <option value="">Todos os tipos</option>
        <option value="corrente" <?php echo $filtros['tipo'] === 'corrente' ? 'selected' : ''; ?>>Corrente</option>
        <option value="poupanca" <?php echo $filtros['tipo'] === 'poupanca' ? 'selected' : ''; ?>>Poupanca</option>
        <option value="carteira" <?php echo $filtros['tipo'] === 'carteira' ? 'selected' : ''; ?>>Carteira</option>
        <option value="investimento" <?php echo $filtros['tipo'] === 'investimento' ? 'selected' : ''; ?>>Investimento</option>
        <option value="cartao_credito" <?php echo $filtros['tipo'] === 'cartao_credito' ? 'selected' : ''; ?>>Cartao de credito</option>
        <option value="emprestimo" <?php echo $filtros['tipo'] === 'emprestimo' ? 'selected' : ''; ?>>Emprestimo</option>
        <option value="outro" <?php echo $filtros['tipo'] === 'outro' ? 'selected' : ''; ?>>Outro</option>
    </select>
    <select name="ativo">
        <option value="">Todos os status</option>
        <option value="1" <?php echo (string)$filtros['ativo'] === '1' ? 'selected' : ''; ?>>Ativas</option>
        <option value="0" <?php echo (string)$filtros['ativo'] === '0' ? 'selected' : ''; ?>>Inativas</option>
    </select>
    <button>Filtrar</button>
    <a class="button primary" href="<?php echo appUrl('contas/nova'); ?>">Nova conta</a>
</form>
<section class="panel">
    <table>
        <thead>
            <tr><th><?php echo sortHeader('contas', 'nome', 'Conta'); ?></th><th><?php echo sortHeader('contas', 'banco', 'Banco'); ?></th><th><?php echo sortHeader('contas', 'tipo', 'Tipo'); ?></th><th><?php echo sortHeader('contas', 'ativo', 'Status'); ?></th><th class="right"><?php echo sortHeader('contas', 'saldo', 'Saldo'); ?></th><th class="right">Acoes</th></tr>
        </thead>
        <tbody>
            <?php foreach ($lista as $item): ?>
                <tr>
                    <td><span class="swatch" style="background: <?php echo e($item['cor']); ?>"></span><?php echo e($item['nome']); ?></td>
                    <td><?php echo e($item['banco_nome']); ?></td>
                    <td><?php echo e($item['tipo']); ?></td>
                    <td><?php echo (int)$item['ativo'] === 1 ? 'Ativa' : 'Inativa'; ?></td>
                    <td class="right"><?php echo money_br($item['saldo_atual']); ?></td>
                    <td class="right">
                        <a href="<?php echo appUrl('contas/editar?id=' . (int)$item['id']); ?>">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
