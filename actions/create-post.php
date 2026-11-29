<?php
// ============================================================
// ConnectHub – Create Post Action (AJAX)
// ============================================================
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

verifyCsrf();

$uid     = (int)$currentUser['id'];
$caption = trim($_POST['caption'] ?? '');
$image   = null;

// Validate: at least caption or image required
if (empty($caption) && (empty($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE)) {
    jsonResponse(false, 'Please write something or add an image.');
}

if (strlen($caption) > 2000) {
    jsonResponse(false, 'Caption is too long (max 2000 characters).');
}

// Handle optional image upload
if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    try {
        $image = handleImageUpload($_FILES['image'], UPLOAD_POSTS);
    } catch (RuntimeException $e) {
        jsonResponse(false, $e->getMessage());
    }
}

$db   = getDB();
$stmt = $db->prepare('INSERT INTO posts (user_id, caption, image) VALUES (?,?,?)');
$stmt->execute([$uid, $caption ?: null, $image]);
$postId = (int)$db->lastInsertId();

// Return full post HTML to inject into the feed
$post = $db->prepare(
    'SELECT p.*, u.username, u.full_name, u.profile_pic
     FROM posts p JOIN users u ON u.id = p.user_id
     WHERE p.id = ?'
);
$post->execute([$postId]);
$post = $post->fetch();

ob_start();
include __DIR__ . '/../includes/post-card.php';
$html = ob_get_clean();

jsonResponse(true, 'Post created!', ['html' => $html, 'post_id' => $postId]);
