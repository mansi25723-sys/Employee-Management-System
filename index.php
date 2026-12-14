<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

get_db();

if (is_authenticated()) {
    header('Location: employees.php');
    exit;
}

header('Location: login.php');
exit;
