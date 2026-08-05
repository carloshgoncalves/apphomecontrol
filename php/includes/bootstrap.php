<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('apphomecontrol_session');
    session_start();
}

date_default_timezone_set('America/Bahia');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

