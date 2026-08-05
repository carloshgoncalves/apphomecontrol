<?php

return [
    'production_db_host' => 'ip-do-banco-producao',
    'ftp' => [
        'host' => 'ftp.seudominio.com.br',
        'port' => 21,
        'username' => 'usuario_ftp',
        'password' => 'senha_ftp',
        'timeout' => 90,
        'passive' => true,
    ],
    'ignored_items' => [
        '.git',
        '.github',
        '.gitignore',
        'migrador/config.php',
        'env.php',
        'uploads',
        'vendor',
        'node_modules',
        '*.log',
    ],
];
