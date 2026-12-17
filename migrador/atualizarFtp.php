<?php

ini_set('max_execution_time', '0');
ini_set('output_buffering', '0');

const PUBLIC_REMOTE_ROOT = '/professorpapai.eti.br/homecontrol';
const PRIVATE_REMOTE_ROOT = '/apphomecontrol';

function sendLog(string $message): void
{
    echo $message . "\n";
    @ob_flush();
    flush();
}

function normalizeRemotePath(string $path): string
{
    $path = str_replace('\\', '/', trim($path));
    $path = preg_replace('#/+#', '/', $path);

    if ($path === '') {
        return '';
    }

    if ($path[0] !== '/') {
        $path = '/' . $path;
    }

    return rtrim($path, '/');
}

function joinRemotePath(string $basePath, string $relativePath): string
{
    return normalizeRemotePath(rtrim($basePath, '/') . '/' . ltrim($relativePath, '/'));
}

function isRemotePathInsideRoot(string $remotePath, string $allowedRoot): bool
{
    $remotePath = normalizeRemotePath($remotePath);
    $allowedRoot = normalizeRemotePath($allowedRoot);

    return $remotePath === $allowedRoot || str_starts_with($remotePath, $allowedRoot . '/');
}

function assertRemotePathInsideRoot(string $remotePath, string $allowedRoot): void
{
    if (!isRemotePathInsideRoot($remotePath, $allowedRoot)) {
        throw new RuntimeException('Caminho remoto fora da pasta permitida: ' . $remotePath);
    }
}

function relativePath(string $root, string $path): string
{
    return str_replace('\\', '/', substr($path, strlen($root) + 1));
}

function wildcardMatch(string $pattern, string $path): bool
{
    $pattern = str_replace('\\', '/', trim($pattern, '/'));
    $path = str_replace('\\', '/', trim($path, '/'));

    if ($pattern === '') {
        return false;
    }

    if (fnmatch($pattern, $path, FNM_PATHNAME)) {
        return true;
    }

    return !str_contains($pattern, '/') && fnmatch($pattern, basename($path));
}

function shouldIgnorePath(string $relativePath, array $ignoredItems): bool
{
    $relativePath = str_replace('\\', '/', trim($relativePath, '/'));

    if ($relativePath === '') {
        return false;
    }

    $firstPart = explode('/', $relativePath)[0];

    foreach ($ignoredItems as $ignoredItem) {
        $ignoredItem = str_replace('\\', '/', trim((string)$ignoredItem, '/'));

        if ($ignoredItem === '') {
            continue;
        }

        if ($relativePath === $ignoredItem || str_starts_with($relativePath, $ignoredItem . '/')) {
            return true;
        }

        if ($firstPart === $ignoredItem || wildcardMatch($ignoredItem, $relativePath)) {
            return true;
        }
    }

    return false;
}

function isRemoteDirectoryFtp($ftp, string $path): bool
{
    $current = ftp_pwd($ftp);

    if (@ftp_chdir($ftp, $path)) {
        @ftp_chdir($ftp, $current);
        return true;
    }

    return false;
}

function ensureRemoteDirectoryFtp($ftp, string $remoteDir, string $allowedRoot): void
{
    $remoteDir = normalizeRemotePath($remoteDir);
    $allowedRoot = normalizeRemotePath($allowedRoot);
    assertRemotePathInsideRoot($remoteDir, $allowedRoot);

    if ($remoteDir === '' || $remoteDir === '/' || $remoteDir === $allowedRoot) {
        return;
    }

    if (isRemoteDirectoryFtp($ftp, $remoteDir)) {
        return;
    }

    if (!isRemoteDirectoryFtp($ftp, $allowedRoot)) {
        throw new RuntimeException('Pasta remota raiz nao encontrada: ' . $allowedRoot);
    }

    $relativeDir = trim(substr($remoteDir, strlen($allowedRoot)), '/');
    $parts = array_values(array_filter(explode('/', $relativeDir), 'strlen'));
    $current = $allowedRoot;

    foreach ($parts as $part) {
        $current = joinRemotePath($current, $part);
        assertRemotePathInsideRoot($current, $allowedRoot);

        if (!isRemoteDirectoryFtp($ftp, $current) && !@ftp_mkdir($ftp, $current)) {
            throw new RuntimeException('Nao foi possivel criar a pasta remota: ' . $current);
        }
    }
}

function shouldUploadFileFtp($ftp, string $localFile, string $remoteFile): bool
{
    $remoteSize = @ftp_size($ftp, $remoteFile);

    if ($remoteSize < 0) {
        return true;
    }

    $localSize = filesize($localFile);

    if ($localSize !== false && (int)$localSize !== (int)$remoteSize) {
        return true;
    }

    $localTime = filemtime($localFile);
    $remoteTime = @ftp_mdtm($ftp, $remoteFile);

    if ($localTime === false || $remoteTime < 0) {
        return false;
    }

    return abs((int)$localTime - (int)$remoteTime) > 2;
}

function updateRemoteMtimeFtp($ftp, string $remoteFile, int $mtime, string $allowedRoot): void
{
    assertRemotePathInsideRoot($remoteFile, $allowedRoot);
    @ftp_raw($ftp, 'MFMT ' . gmdate('YmdHis', $mtime) . ' ' . $remoteFile);
}

function uploadDirectoryFtp(
    $ftp,
    string $localRoot,
    string $remoteRoot,
    array $ignoredItems,
    array &$stats,
    string $logPrefix = ''
): void {
    $remoteRoot = normalizeRemotePath($remoteRoot);
    assertRemotePathInsideRoot($remoteRoot, $remoteRoot);

    $directory = new RecursiveDirectoryIterator($localRoot, FilesystemIterator::SKIP_DOTS);
    $filter = new RecursiveCallbackFilterIterator(
        $directory,
        function (SplFileInfo $current) use ($localRoot, $ignoredItems, &$stats): bool {
            $relativePath = relativePath($localRoot, $current->getPathname());

            if (shouldIgnorePath($relativePath, $ignoredItems)) {
                $stats['ignored']++;
                return false;
            }

            return true;
        }
    );
    $iterator = new RecursiveIteratorIterator($filter, RecursiveIteratorIterator::SELF_FIRST);

    foreach ($iterator as $item) {
        $localPath = $item->getPathname();
        $relativePath = relativePath($localRoot, $localPath);
        $remotePath = joinRemotePath($remoteRoot, $relativePath);
        assertRemotePathInsideRoot($remotePath, $remoteRoot);

        if ($item->isDir()) {
            ensureRemoteDirectoryFtp($ftp, $remotePath, $remoteRoot);
            $stats['dirs']++;
            continue;
        }

        if (!$item->isFile()) {
            $stats['ignored']++;
            continue;
        }

        ensureRemoteDirectoryFtp($ftp, dirname($remotePath), $remoteRoot);

        if (!shouldUploadFileFtp($ftp, $localPath, $remotePath)) {
            $stats['unchanged']++;
            continue;
        }

        assertRemotePathInsideRoot($remotePath, $remoteRoot);
        if (@ftp_put($ftp, $remotePath, $localPath, FTP_BINARY)) {
            $stats['uploaded']++;
            updateRemoteMtimeFtp($ftp, $remotePath, (int)$item->getMTime(), $remoteRoot);
            sendLog('[SUCCESS] Enviado ' . $logPrefix . $relativePath);
            continue;
        }

        $stats['errors']++;
        sendLog('[WARNING] Falha ao enviar ' . $logPrefix . $relativePath);
    }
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

try {
    if (!function_exists('ftp_connect')) {
        throw new RuntimeException('A extensao FTP do PHP nao esta habilitada.');
    }

    $configPath = __DIR__ . '/config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Arquivo migrador/config.php nao encontrado.');
    }

    $config = require $configPath;
    $ftpConfig = $config['ftp'] ?? [];
    $ignoredItems = $config['ignored_items'] ?? [];

    foreach (['host', 'port', 'username', 'password', 'timeout'] as $required) {
        if (!isset($ftpConfig[$required]) || $ftpConfig[$required] === '') {
            throw new RuntimeException('Configuracao FTP incompleta: ' . $required);
        }
    }

    $localRoot = dirname(__DIR__);
    $publicLocalRoot = $localRoot . '/public';
    $publicRemoteRoot = normalizeRemotePath(PUBLIC_REMOTE_ROOT);
    $privateRemoteRoot = normalizeRemotePath(PRIVATE_REMOTE_ROOT);
    $privateIgnoredItems = array_values(array_unique(array_merge(
        array_diff($ignoredItems, ['migrador']),
        ['public', 'migrador/config.php']
    )));
    $publicIgnoredItems = [];

    $stats = [
        'dirs' => 0,
        'uploaded' => 0,
        'unchanged' => 0,
        'ignored' => 0,
        'errors' => 0,
    ];

    sendLog('[INFO] Conectando ao FTP ' . $ftpConfig['host'] . ':' . $ftpConfig['port'] . '...');

    $ftp = @ftp_connect((string)$ftpConfig['host'], (int)$ftpConfig['port'], (int)$ftpConfig['timeout']);
    if (!$ftp) {
        throw new RuntimeException('Nao foi possivel conectar ao FTP.');
    }

    if (!@ftp_login($ftp, (string)$ftpConfig['username'], (string)$ftpConfig['password'])) {
        @ftp_close($ftp);
        throw new RuntimeException('Login FTP recusado.');
    }

    if (!empty($ftpConfig['passive'])) {
        @ftp_pasv($ftp, true);
    }

    sendLog('[SUCCESS] Conectado ao FTP.');
    sendLog('[INFO] Public local: ' . $publicLocalRoot);
    sendLog('[INFO] Public remoto: ' . $publicRemoteRoot);
    sendLog('[INFO] Privado local: ' . $localRoot);
    sendLog('[INFO] Privado remoto: ' . $privateRemoteRoot);
    sendLog('[INFO] Ignorados no privado: ' . implode(', ', $privateIgnoredItems));

    if (!isRemoteDirectoryFtp($ftp, $publicRemoteRoot)) {
        throw new RuntimeException('Pasta publica remota nao encontrada ou inacessivel: ' . $publicRemoteRoot);
    }

    if (!isRemoteDirectoryFtp($ftp, $privateRemoteRoot)) {
        throw new RuntimeException('Pasta privada remota nao encontrada ou inacessivel: ' . $privateRemoteRoot);
    }

    sendLog('[INFO] Enviando public/ para ' . $publicRemoteRoot . '...');
    uploadDirectoryFtp($ftp, $publicLocalRoot, $publicRemoteRoot, $publicIgnoredItems, $stats, 'public/');

    sendLog('[INFO] Enviando arquivos privados para ' . $privateRemoteRoot . '...');
    uploadDirectoryFtp($ftp, $localRoot, $privateRemoteRoot, $privateIgnoredItems, $stats, '');

    @ftp_close($ftp);

    sendLog('[SUCCESS] Atualizacao finalizada. Enviados: ' . $stats['uploaded'] . ', iguais: ' . $stats['unchanged'] . ', pastas: ' . $stats['dirs'] . ', ignorados: ' . $stats['ignored'] . ', falhas: ' . $stats['errors'] . '.');
} catch (Throwable $e) {
    if (isset($ftp) && $ftp) {
        @ftp_close($ftp);
    }

    sendLog('[ERROR] Erro: ' . $e->getMessage());
}
