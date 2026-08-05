<?php

require_once __DIR__ . '/php/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect(appUrl('dashboard'));
}

redirect(appUrl('login'));
