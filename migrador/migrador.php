<?php

require_once dirname(__DIR__) . '/php/includes/verificarSessao.php';

$configPath = __DIR__ . '/config.php';
$configExiste = is_file($configPath);
$config = $configExiste ? require $configPath : require __DIR__ . '/config.example.php';
$podeCopiarProducao = $configExiste && !empty($config['production_db_host']);
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Migrador | Home Control</title>
    <link rel="stylesheet" href="migrador.css">
</head>
<body>
    <main class="wrapper">
        <h1>Migrador Home Control</h1>

        <?php if (!$configExiste): ?>
            <div class="alert">
                Crie <strong>migrador/config.php</strong> a partir de <strong>migrador/config.example.php</strong> antes de atualizar o FTP.
            </div>
        <?php endif; ?>

        <section class="box">
            <h2>Destino publico</h2>
            <p>/professorpapai.eti.br/homecontrol</p>
            <small>Recebe apenas o conteudo de <code>public/</code>.</small>
        </section>

        <section class="box">
            <h2>Destino privado</h2>
            <p>/apphomecontrol</p>
            <small>Recebe o restante do projeto, passando pelo filtro de ignorados.</small>
        </section>

        <div class="actions">
            <button id="atualizarFtp" type="button" <?php echo $configExiste ? '' : 'disabled'; ?>>Atualizar FTP</button>
            <button id="copiarProducaoParaLocal" type="button" <?php echo $podeCopiarProducao ? '' : 'disabled'; ?>>Copiar dados da producao</button>
        </div>
        <input id="csrfToken" type="hidden" value="<?php echo e(csrfToken()); ?>">

        <pre id="resultado"></pre>
    </main>

    <script src="migrador.js"></script>
</body>
</html>
