<?php

require_once dirname(__DIR__) . '/php/includes/verificarSessao.php';

$titulo = $titulo ?? 'Home Control';
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($titulo); ?> | Home Control</title>
    <link rel="stylesheet" href="<?php echo appUrl('assets/css/base.css'); ?>">
</head>
<body>
