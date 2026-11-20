<?php

$titulo = 'Lancamentos';

require_once dirname(__DIR__, 2) . '/php/classes/cLancamento.php';
require_once dirname(__DIR__, 2) . '/php/classes/cConta.php';
require_once dirname(__DIR__, 2) . '/html/head.php';
require_once dirname(__DIR__, 2) . '/html/menu.php';

$idUsuario = (int)$_SESSION['user_id'];
$filtros = [
    'mes' => $_GET['mes'] ?? date('Y-m'),
    'id_conta' => $_GET['id_conta'] ?? '',
    'tipo' => $_GET['tipo'] ?? '',
    'busca' => $_GET['busca'] ?? '',
    'ordenar' => $_GET['ordenar'] ?? '',
    'direcao' => $_GET['direcao'] ?? '',
];

$model = new cLancamento();
$lista = $model->listar($idUsuario, $filtros);
$contas = (new cConta())->listarAtivas($idUsuario);
?>
<form class="filters panel" method="get" action="<?php echo appUrl('lancamentos'); ?>">
    <input type="hidden" name="r" value="lancamentos">
    <input type="month" name="mes" value="<?php echo e($filtros['mes']); ?>">
    <select name="id_conta">
        <option value="">Todas as contas</option>
        <?php foreach ($contas as $conta): ?>
            <option value="<?php echo (int)$conta['id']; ?>" <?php echo (string)$filtros['id_conta'] === (string)$conta['id'] ? 'selected' : ''; ?>>
                <?php echo e($conta['nome']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="tipo">
        <option value="">Todos os tipos</option>
        <option value="receita" <?php echo $filtros['tipo'] === 'receita' ? 'selected' : ''; ?>>Receitas</option>
        <option value="despesa" <?php echo $filtros['tipo'] === 'despesa' ? 'selected' : ''; ?>>Despesas</option>
    </select>
    <input name="busca" placeholder="Buscar descricao" value="<?php echo e($filtros['busca']); ?>">
    <button>Filtrar</button>
    <a class="button primary" href="<?php echo appUrl('lancamentos/novo'); ?>">Novo lancamento</a>
</form>

<section class="panel">
    <table>
        <thead>
            <tr><th><?php echo sortHeader('lancamentos', 'data', 'Data e hora'); ?></th><th><?php echo sortHeader('lancamentos', 'descricao', 'Descricao'); ?></th><th><?php echo sortHeader('lancamentos', 'conta', 'Conta'); ?></th><th><?php echo sortHeader('lancamentos', 'categoria', 'Categoria'); ?></th><th><?php echo sortHeader('lancamentos', 'status', 'Status'); ?></th><th class="right"><?php echo sortHeader('lancamentos', 'valor', 'Valor'); ?></th><th class="right">Acoes</th></tr>
        </thead>
        <tbody>
            <?php foreach ($lista as $item): ?>
                <tr>
                    <td><?php echo datetime_br($item['data_movimento']); ?></td>
                    <td><?php echo e($item['descricao']); ?></td>
                    <td><?php echo e($item['conta_nome']); ?></td>
                    <td><?php echo e($item['categoria_nome']); ?></td>
                    <td><?php echo $item['status'] === 'ativo' ? 'Ativo' : ($item['status'] === 'estornado' ? 'Estornado' : 'Pendente'); ?></td>
                    <td class="right <?php echo $item['tipo'] === 'receita' ? 'positive' : 'negative'; ?>">
                        <?php echo money_br($item['valor']); ?>
                    </td>
                    <td class="right">
                        <a href="<?php echo appUrl('lancamentos/editar?id=' . (int)$item['id']); ?>">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once dirname(__DIR__, 2) . '/html/footer.php'; ?>
