<?php
// ============================================================
// ConnectHub – Authentication Guard
// Include this at the top of every protected page.
// ============================================================
require_once __DIR__ . '/functions.php';
startSecureSession();
requireLogin();
$currentUser = getUserById(currentUserId());
