<?php
// ============================================================
// ConnectHub – Register Page
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

// Already logged in → redirect home
if (currentUserId()) {
    header('Location: ' . BASE_URL . '/home.php');
    exit;
}

$errors  = [];
$success = '';
$old     = []; // Repopulate form on error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $fullName  = trim($_POST['full_name']  ?? '');
    $username  = trim($_POST['username']   ?? '');
    $email     = trim($_POST['email']      ?? '');
    $password  = $_POST['password']        ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    $old = compact('fullName', 'username', 'email');

    // ── Validation ──────────────────────────────────────────
    if (empty($fullName))  $errors[] = 'Full name is required.';
    if (strlen($fullName) > 100) $errors[] = 'Full name must be under 100 characters.';

    if (empty($username))  $errors[] = 'Username is required.';
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username))
        $errors[] = 'Username may only contain letters, numbers and underscores (3–50 chars).';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'A valid email address is required.';

    if (strlen($password) < 8)
        $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm)
        $errors[] = 'Passwords do not match.';

    // ── Check uniqueness ─────────────────────────────────────
    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        $dup  = $stmt->fetch();
        if ($dup) {
            // Determine which field conflicts
            $stU = $db->prepare('SELECT id FROM users WHERE username = ?');
            $stU->execute([$username]);
            if ($stU->fetch()) $errors[] = 'Username is already taken.';

            $stE = $db->prepare('SELECT id FROM users WHERE email = ?');
            $stE->execute([$email]);
            if ($stE->fetch()) $errors[] = 'Email is already registered.';
        }
    }

    // ── Profile picture upload (optional) ───────────────────
    $profilePic = 'default.png';
    if (!empty($errors) === false && isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $profilePic = handleImageUpload($_FILES['profile_pic'], UPLOAD_PROFILES);
        } catch (RuntimeException $ex) {
            $errors[] = 'Profile picture: ' . $ex->getMessage();
        }
    }

    // ── Insert user ──────────────────────────────────────────
    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $ins = $db->prepare(
            'INSERT INTO users (full_name, username, email, password, profile_pic)
             VALUES (?,?,?,?,?)'
        );
        $ins->execute([$fullName, $username, $email, $hashed, $profilePic]);
        $newId = (int)$db->lastInsertId();

        // Auto-login after registration
        session_regenerate_id(true);
        $_SESSION['user_id'] = $newId;
        header('Location: ' . BASE_URL . '/home.php?welcome=1');
        exit;
    }
}

$pageTitle = 'Register';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register – ConnectHub</title>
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
            <p class="auth-subtitle">Create your account</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name"
                       value="<?= e($old['fullName'] ?? '') ?>"
                       placeholder="Your full name" required maxlength="100">
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username"
                       value="<?= e($old['username'] ?? '') ?>"
                       placeholder="Choose a username" required maxlength="50"
                       pattern="[a-zA-Z0-9_]{3,50}">
                <small class="form-hint">Letters, numbers and underscores only.</small>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       value="<?= e($old['email'] ?? '') ?>"
                       placeholder="you@example.com" required maxlength="150">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password"
                           placeholder="At least 8 characters" required minlength="8">
                    <button type="button" class="toggle-pw" data-target="password">👁</button>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password"
                           placeholder="Repeat your password" required>
                    <button type="button" class="toggle-pw" data-target="confirm_password">👁</button>
                </div>
            </div>

            <div class="form-group">
                <label for="profile_pic">Profile Picture <span class="optional">(optional)</span></label>
                <input type="file" id="profile_pic" name="profile_pic"
                       accept="image/jpeg,image/png,image/webp">
                <small class="form-hint">JPG, PNG or WEBP · Max 5 MB</small>
            </div>

            <button type="submit" class="btn-primary btn-full">Create Account</button>
        </form>

        <p class="auth-switch">
            Already have an account? <a href="<?= BASE_URL ?>/login.php">Sign in</a>
        </p>
    </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
