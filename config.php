<?php

declare(strict_types=1);

function getDbConfig(string $ambiente = 'local'): array
{
    $config = [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'tunacc14_homecontrol',
        'username' => 'tunacc14_homecontrol',
        'password' => '',
        'charset' => 'utf8mb4',
    ];

    $envFile = __DIR__ . '/env.php';
    if (is_file($envFile)) {
        $local = require $envFile;
        if (is_array($local)) {
            $config = array_replace($config, $local);
        }
    }

    return $config;
}

function buildMysqlDsn(array $config): string
{
    return sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        (int)$config['port'],
        $config['database'],
        $config['charset']
    );
}
