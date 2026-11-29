<?php
// ============================================================
// ConnectHub – Root index.php – redirect based on auth state
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

if (currentUserId()) {
    header('Location: ' . BASE_URL . '/home.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
