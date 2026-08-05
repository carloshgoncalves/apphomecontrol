<?php

ini_set('max_execution_time', '0');
ini_set('output_buffering', '0');

function sendLog(string $message): void
{
    echo $message . "\n";
    @ob_flush();
    flush();
}

function executeSqlFile(PDO $pdo, string $path): int
{
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException('Arquivo SQL nao encontrado ou sem permissao de leitura: ' . $path);
    }

    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Nao foi possivel ler o arquivo SQL: ' . $path);
    }

    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    $executed = 0;

    foreach ($statements as $statement) {
        if ($statement === '') {
            continue;
        }

        $pdo->exec($statement);
        $executed++;
    }

    return $executed;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metodo nao permitido.');
}

header('Content-Type: text/plain; charset=UTF-8');
header('X-Accel-Buffering: none');
@ob_end_clean();

try {
    require_once dirname(__DIR__) . '/config.php';

    $config = getDbConfig('local');
    $pdo = new PDO(
        buildMysqlDsn($config),
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    sendLog('[INFO] Conectado ao banco: ' . $config['database']);

    $schemaStatements = executeSqlFile($pdo, dirname(__DIR__) . '/database/schema.sql');
    sendLog('[SUCCESS] Schema aplicado (' . $schemaStatements . ' comandos).');

    $seedStatements = executeSqlFile($pdo, dirname(__DIR__) . '/database/seeds.sql');
    sendLog('[SUCCESS] Seeds aplicados (' . $seedStatements . ' comandos).');

    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM hc_usuario WHERE usuario = 'administrador'");
    $row = $stmt->fetch();
    sendLog('[SUCCESS] Usuario mestre encontrado: ' . (int)($row['total'] ?? 0));
    sendLog('[SUCCESS] Atualizacao do banco finalizada.');
} catch (Throwable $e) {
    sendLog('[ERROR] Erro: ' . $e->getMessage());
}
