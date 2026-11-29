<?php
// ============================================================
// ConnectHub – Login Page
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

if (currentUserId()) {
    header('Location: ' . BASE_URL . '/home.php');
    exit;
}

$error = '';
$old   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password']        ?? '';
    $old        = e($identifier);

    if (empty($identifier) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT id, password FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];

            // Remember-me: simple persistent cookie (30 days)
            if (!empty($_POST['remember'])) {
                $token  = bin2hex(random_bytes(32));
                // In a production app store a hashed token in the DB;
                // here we store the user id directly for simplicity.
                setcookie('remember_me', $user['id'] . ':' . $token, [
                    'expires'  => time() + 60 * 60 * 24 * 30,
                    'path'     => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            header('Location: ' . BASE_URL . '/home.php');
            exit;
        } else {
            $error = 'Invalid username/email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – ConnectHub</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-brand">
            <div class="auth-logo">CH</div>
            <h1 class="auth-title">ConnectHub</h1>
            <p class="auth-subtitle">Sign in to continue</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><p><?= e($error) ?></p></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="form-group">
                <label for="identifier">Username or Email</label>
                <input type="text" id="identifier" name="identifier"
                       value="<?= $old ?>"
                       placeholder="Enter username or email" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password"
                           placeholder="Your password" required>
                    <button type="button" class="toggle-pw" data-target="password">👁</button>
                </div>
            </div>

            <div class="form-group form-check">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember" value="1">
                    Remember me for 30 days
                </label>
            </div>

            <button type="submit" class="btn-primary btn-full">Sign In</button>
        </form>

        <p class="auth-switch">
            Don't have an account? <a href="<?= BASE_URL ?>/register.php">Sign up</a>
        </p>
    </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
