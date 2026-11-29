<?php
// ============================================================
// ConnectHub – Edit Profile Page
// ============================================================
require_once __DIR__ . '/../includes/auth.php';

$db     = getDB();
$uid    = (int)$currentUser['id'];
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $bio      = trim($_POST['bio']       ?? '');

    if (empty($fullName))        $errors[] = 'Full name is required.';
    if (strlen($fullName) > 100) $errors[] = 'Full name must be under 100 characters.';
    if (strlen($bio) > 300)      $errors[] = 'Bio must be under 300 characters.';

    // Profile pic update
    $profilePic = $currentUser['profile_pic'];
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $newPic = handleImageUpload($_FILES['profile_pic'], UPLOAD_PROFILES);
            // Delete old pic if not default
            if ($profilePic !== 'default.png') {
                $old = UPLOAD_PROFILES . $profilePic;
                if (file_exists($old)) unlink($old);
            }
            $profilePic = $newPic;
        } catch (RuntimeException $e) {
            $errors[] = 'Profile picture: ' . $e->getMessage();
        }
    }

    if (empty($errors)) {
        $db->prepare('UPDATE users SET full_name=?, bio=?, profile_pic=? WHERE id=?')
           ->execute([$fullName, $bio, $profilePic, $uid]);
        $success = 'Profile updated successfully!';
        // Refresh $currentUser
        $currentUser = getUserById($uid);
    }
}

$pageTitle = 'Edit Profile';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content narrow">
        <div class="card">
            <h2 class="page-title">Edit Profile</h2>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <div class="avatar-upload-row">
                    <img src="<?= e(profilePicUrl($currentUser['profile_pic'])) ?>"
                         alt="Profile" class="avatar avatar-xl" id="avatarPreview">
                    <label for="profile_pic" class="btn-secondary">Change Photo</label>
                    <input type="file" id="profile_pic" name="profile_pic"
                           accept="image/jpeg,image/png,image/webp" class="sr-only">
                </div>

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name"
                           value="<?= e($currentUser['full_name']) ?>" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="username_display">Username</label>
                    <input type="text" id="username_display"
                           value="@<?= e($currentUser['username']) ?>" disabled>
                    <small class="form-hint">Username cannot be changed.</small>
                </div>

                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" rows="3" maxlength="300"
                              placeholder="Tell people about yourself…"><?= e($currentUser['bio'] ?? '') ?></textarea>
                    <small class="form-hint char-counter">
                        <span id="bio-count"><?= strlen($currentUser['bio'] ?? '') ?></span>/300
                    </small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Save Changes</button>
                    <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= $uid ?>" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
