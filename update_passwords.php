<?php
// ============================================================
// ConnectHub – One-time utility: Set demo passwords
// Run ONCE via: http://localhost/connecthub/update_passwords.php
// Delete this file afterwards for security!
// ============================================================
require_once __DIR__ . '/config/database.php';

$password = 'Password1!';
$hash     = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$db = getDB();
$db->prepare("UPDATE users SET password = ? WHERE username IN ('alice','bob','clara')")
   ->execute([$hash]);

echo '<pre style="font-family:monospace;padding:20px;">';
echo "✅ Demo passwords updated successfully!\n";
echo "Password: Password1!\n";
echo "Hash used: " . $hash . "\n\n";
echo "⚠️  DELETE THIS FILE NOW for security!\n";
echo "Path: " . __FILE__ . "\n";
echo '</pre>';
