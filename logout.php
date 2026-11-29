<?php
// ============================================================
// ConnectHub – Logout
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

// Clear remember-me cookie
if (isset($_COOKIE['remember_me'])) {
    setcookie('remember_me', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

$_SESSION = [];
session_destroy();

header('Location: ' . BASE_URL . '/login.php');
exit;
