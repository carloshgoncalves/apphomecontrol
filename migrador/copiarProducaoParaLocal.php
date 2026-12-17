<?php

ini_set('max_execution_time', '0');
ini_set('output_buffering', '0');

function sendLog(string $message): void
{
    echo $message . "\n";
    @ob_flush();
    flush();
}

function tabelasHomeControl(PDO $pdo): array
{
    $tables = [];
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if (preg_match('/^hc_[a-z0-9_]+$/', (string)$table)) {
            $tables[] = (string)$table;
        }
    }
    sort($tables);
    return $tables;
}

function criarBackupLocal(PDO $pdo, array $tables): string
{
    $directory = dirname(__DIR__) . '/uploads/backups';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Nao foi possivel preparar a pasta de backups locais.');
    }

    $path = $directory . '/antes-copia-producao-' . date('Ymd-His') . '.sql';
    $file = fopen($path, 'wb');
    if ($file === false) {
        throw new RuntimeException('Nao foi possivel criar o backup local.');
    }

    fwrite($file, "SET FOREIGN_KEY_CHECKS=0;\n");
    foreach ($tables as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        fwrite($file, "DROP TABLE IF EXISTS `{$table}`;\n" . $create[1] . ";\n");
        foreach ($pdo->query("SELECT * FROM `{$table}`") as $row) {
            $columns = array_map(fn(string $column): string => "`{$column}`", array_keys($row));
            $values = array_map(fn($value): string => $value === null ? 'NULL' : $pdo->quote((string)$value), array_values($row));
            fwrite($file, "INSERT INTO `{$table}` (" . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\n");
        }
    }
    fwrite($file, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($file);
    return $path;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metodo nao permitido.');
}

require_once dirname(__DIR__) . '/php/includes/bootstrap.php';
validateCsrf();

header('Content-Type: text/plain; charset=UTF-8');
header('X-Accel-Buffering: none');
@ob_end_clean();

$sourcePdo = null;
$targetPdo = null;

try {
    $config = require __DIR__ . '/config.php';
    $local = require dirname(__DIR__) . '/env.php';
    $production = $local;
    $production['host'] = (string)($config['production_db_host'] ?? '');
    if ($production['host'] === '') {
        throw new RuntimeException('Host do banco de producao nao configurado no migrador.');
    }

    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    $sourcePdo = new PDO('mysql:host=' . $production['host'] . ';port=' . $production['port'] . ';dbname=' . $production['database'] . ';charset=' . $production['charset'], $production['username'], $production['password'], $options);
    $targetPdo = new PDO('mysql:host=' . $local['host'] . ';port=' . $local['port'] . ';dbname=' . $local['database'] . ';charset=' . $local['charset'], $local['username'], $local['password'], $options);
    $sourceTables = tabelasHomeControl($sourcePdo);
    if ($sourceTables === []) {
        throw new RuntimeException('Nenhuma tabela do Home Control foi encontrada em producao.');
    }

    $backup = criarBackupLocal($targetPdo, tabelasHomeControl($targetPdo));
    sendLog('[SUCCESS] Backup local criado: ' . basename($backup));
    $targetPdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (array_unique(array_merge(tabelasHomeControl($targetPdo), $sourceTables)) as $table) {
        $targetPdo->exec("DROP TABLE IF EXISTS `{$table}`");
    }
    foreach ($sourceTables as $table) {
        $create = $sourcePdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        $targetPdo->exec($create[1]);
        $rows = $sourcePdo->query("SELECT * FROM `{$table}`");
        $total = 0;
        $insert = null;
        while ($row = $rows->fetch()) {
            if ($insert === null) {
                $columns = array_keys($row);
                $insert = $targetPdo->prepare("INSERT INTO `{$table}` (`" . implode('`,`', $columns) . '`) VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')');
            }
            $insert->execute(array_values($row));
            $total++;
        }
        sendLog('[SUCCESS] ' . $table . ': ' . $total . ' registros copiados.');
    }
    $targetPdo->exec('SET FOREIGN_KEY_CHECKS=1');
    sendLog('[SUCCESS] Copia da producao para o banco local finalizada.');
} catch (Throwable $e) {
    if ($targetPdo instanceof PDO) {
        $targetPdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }
    sendLog('[ERROR] Erro: ' . $e->getMessage());
}
