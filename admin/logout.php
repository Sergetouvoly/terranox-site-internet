<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    csrf_check();
}

$_SESSION = [];
session_unset();
session_destroy();

header('Location: index.php');
exit;
