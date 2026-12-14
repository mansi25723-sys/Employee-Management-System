<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
clear_remember_me($userId);

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}
session_destroy();

// Start fresh session to pass logout confirmation flash message
session_start();
set_flash('info', 'You have been signed out successfully.');
header('Location: login.php');
exit;
