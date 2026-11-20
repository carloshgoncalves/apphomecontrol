<?php

$privatePathCandidates = array_filter([
    getenv('APP_PRIVATE_PATH') ?: null,
    dirname(__DIR__),
    dirname(dirname(__DIR__)) . '/apphomecontrol',
    '/apphomecontrol',
]);

$appPrivatePath = null;
foreach ($privatePathCandidates as $candidate) {
    $candidate = rtrim((string)$candidate, '/');

    if (is_file($candidate . '/php/includes/bootstrap.php')) {
        $appPrivatePath = $candidate;
        break;
    }
}

if ($appPrivatePath === null) {
    http_response_code(500);
    exit('Pasta privada do apphomecontrol nao encontrada.');
}

define('APP_PRIVATE_PATH', $appPrivatePath);

require_once APP_PRIVATE_PATH . '/php/includes/bootstrap.php';

$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}

$path = trim($path, '/');
if ($path === 'index.php') {
    $path = '';
} elseif (str_starts_with($path, 'index.php/')) {
    $path = substr($path, strlen('index.php/'));
}

if (isset($_GET['r']) && is_string($_GET['r'])) {
    $path = trim($_GET['r'], '/');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'HEAD') {
    $method = 'GET';
}

$privateAssets = [
    'migrador/migrador.css' => 'text/css; charset=UTF-8',
    'migrador/migrador.js' => 'application/javascript; charset=UTF-8',
];

if ($method === 'GET' && isset($privateAssets[$path])) {
    $assetPath = APP_PRIVATE_PATH . '/' . $path;

    if (!is_file($assetPath)) {
        http_response_code(404);
        exit('Arquivo nao encontrado.');
    }

    header('Content-Type: ' . $privateAssets[$path]);
    readfile($assetPath);
    exit;
}

$routes = [
    'GET' => [
        '' => 'telas/movLogin/movLogin.php',
        'login' => 'telas/movLogin/movLogin.php',
        'logout' => 'telas/movLogin/logout.php',
        'dashboard' => 'telas/movDashboard/movDashboard.php',
        'projetos' => 'telas/cadProjeto/listagem.php',
        'projetos/novo' => 'telas/cadProjeto/cadProjeto.php',
        'projetos/editar' => 'telas/cadProjeto/cadProjeto.php',
        'projetos/anexos/arquivo' => 'telas/cadProjeto/arquivoAnexo.php',
        'bancos' => 'telas/cadBanco/listagem.php',
        'bancos/novo' => 'telas/cadBanco/cadBanco.php',
        'bancos/editar' => 'telas/cadBanco/cadBanco.php',
        'contas' => 'telas/cadConta/listagem.php',
        'contas/nova' => 'telas/cadConta/cadConta.php',
        'contas/editar' => 'telas/cadConta/cadConta.php',
        'categorias' => 'telas/cadCategoria/listagem.php',
        'categorias/nova' => 'telas/cadCategoria/cadCategoria.php',
        'categorias/editar' => 'telas/cadCategoria/cadCategoria.php',
        'usuarios' => 'telas/cadUsuario/listagem.php',
        'usuarios/novo' => 'telas/cadUsuario/cadUsuario.php',
        'usuarios/editar' => 'telas/cadUsuario/cadUsuario.php',
        'lancamentos' => 'telas/cadLancamento/listagem.php',
        'lancamentos/novo' => 'telas/cadLancamento/cadLancamento.php',
        'lancamentos/editar' => 'telas/cadLancamento/cadLancamento.php',
        'operacoes' => 'telas/cadOperacao/listagem.php',
        'operacoes/nova' => 'telas/cadOperacao/cadOperacao.php',
        'faturas' => 'telas/cadFatura/listagem.php',
        'faturas/nova' => 'telas/cadFatura/cadFatura.php',
        'faturas/editar' => 'telas/cadFatura/cadFatura.php',
        'balancete-sintetico' => 'telas/movBalancete/sintetico.php',
        'extratos' => 'telas/movExtrato/listagem.php',
        'extratos/itens' => 'telas/movExtrato/itens.php',
        'migrador/migrador.php' => 'migrador/migrador.php',
        'migrador.php' => 'migrador/migrador.php',
    ],
    'POST' => [
        'login' => 'telas/movLogin/login.php',
        'projetos/salvar' => 'telas/cadProjeto/salvar.php',
        'projetos/delete' => 'telas/cadProjeto/delete.php',
        'projetos/anexos/upload' => 'telas/cadProjeto/uploadAnexo.php',
        'projetos/anexos/delete' => 'telas/cadProjeto/deleteAnexo.php',
        'projetos/subprojetos/adicionar' => 'telas/cadProjeto/addSubprojeto.php',
        'projetos/subprojetos/atualizar' => 'telas/cadProjeto/updateSubprojeto.php',
        'projetos/subprojetos/delete' => 'telas/cadProjeto/deleteSubprojeto.php',
        'bancos/salvar' => 'telas/cadBanco/salvar.php',
        'bancos/delete' => 'telas/cadBanco/delete.php',
        'contas/salvar' => 'telas/cadConta/salvar.php',
        'contas/delete' => 'telas/cadConta/delete.php',
        'categorias/salvar' => 'telas/cadCategoria/salvar.php',
        'categorias/delete' => 'telas/cadCategoria/delete.php',
        'usuarios/salvar' => 'telas/cadUsuario/salvar.php',
        'lancamentos/salvar' => 'telas/cadLancamento/salvar.php',
        'lancamentos/delete' => 'telas/cadLancamento/delete.php',
        'operacoes/salvar' => 'telas/cadOperacao/salvar.php',
        'operacoes/vincular' => 'telas/cadOperacao/vincular.php',
        'operacoes/estornar' => 'telas/cadOperacao/estornar.php',
        'faturas/salvar' => 'telas/cadFatura/salvar.php',
        'faturas/delete' => 'telas/cadFatura/delete.php',
        'extratos/importar' => 'telas/movExtrato/importar.php',
        'extratos/editar' => 'telas/movExtrato/editar.php',
        'extratos/excluir' => 'telas/movExtrato/excluir.php',
        'extratos/estornar' => 'telas/movExtrato/estornar.php',
        'extratos/validar' => 'telas/movExtrato/validar.php',
        'extratos/validar-todos' => 'telas/movExtrato/validarTodos.php',
        'extratos/gerar-lancamentos' => 'telas/movExtrato/gerarLancamentos.php',
        'migrador/atualizarFtp.php' => 'migrador/atualizarFtp.php',
        'migrador/copiarProducaoParaLocal.php' => 'migrador/copiarProducaoParaLocal.php',
    ],
];

$target = $routes[$method][$path] ?? null;

if ($target === null) {
    http_response_code(404);
    exit('Pagina nao encontrada.');
}

require APP_PRIVATE_PATH . '/' . $target;
