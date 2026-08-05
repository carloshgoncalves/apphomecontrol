<?php

require_once dirname(__DIR__, 2) . '/php/includes/bootstrap.php';

session_unset();
session_destroy();

redirect(appUrl('login'));
