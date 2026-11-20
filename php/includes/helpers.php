<?php

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money_br(float|string|null $value): string
{
    return 'R$ ' . number_format((float)$value, 2, ',', '.');
}

function date_br(?string $date): string
{
    if (empty($date)) {
        return '';
    }

    $time = strtotime($date);
    return $time ? date('d/m/Y', $time) : '';
}

function datetime_br(?string $date): string
{
    if (empty($date)) {
        return '';
    }

    $time = strtotime($date);
    return $time ? date('d/m/Y H:i:s', $time) : '';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash_' . $type] = $message;
}

function flashMessage(string $type): ?string
{
    $key = 'flash_' . $type;
    $message = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);

    return $message;
}

function appBaseUrl(): string
{
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/telas/');

    if ($pos !== false) {
        return substr($script, 0, $pos);
    }

    return rtrim($script, '/');
}

function appUrl(string $path = ''): string
{
    $path = ltrim($path, '/');

    if ($path === '') {
        return appBaseUrl() . '/';
    }

    if (str_starts_with($path, 'assets/')) {
        return appBaseUrl() . '/' . $path;
    }

    $query = '';
    $queryPosition = strpos($path, '?');

    if ($queryPosition !== false) {
        $query = substr($path, $queryPosition + 1);
        $path = substr($path, 0, $queryPosition);
    }

    $url = appBaseUrl() . '/index.php?r=' . rawurlencode($path);

    if ($query !== '') {
        $url .= '&' . $query;
    }

    return $url;
}

function sortHeader(string $route, string $column, string $label): string
{
    $query = $_GET;
    unset($query['r']);
    $isCurrent = ($query['ordenar'] ?? '') === $column;
    $query['ordenar'] = $column;
    $query['direcao'] = $isCurrent && ($query['direcao'] ?? 'asc') === 'asc' ? 'desc' : 'asc';
    $indicator = $isCurrent ? (($query['direcao'] === 'asc') ? ' &uarr;' : ' &darr;') : '';

    return '<a class="sort-link" href="' . e(appUrl($route . '?' . http_build_query($query))) . '">' . e($label) . $indicator . '</a>';
}
