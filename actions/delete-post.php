<?php
// ============================================================
// ConnectHub – Delete Post Action (AJAX)
// ============================================================
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

verifyCsrf();

$postId = (int)($_POST['post_id'] ?? 0);
$uid    = (int)$currentUser['id'];

if (!$postId) {
    jsonResponse(false, 'Invalid post.');
}

$db   = getDB();
$stmt = $db->prepare('SELECT id, user_id, image FROM posts WHERE id = ?');
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    jsonResponse(false, 'Post not found.');
}

// Authorization check
if ((int)$post['user_id'] !== $uid) {
    jsonResponse(false, 'You are not allowed to delete this post.');
}

// Delete image file from disk
if (!empty($post['image'])) {
    $imagePath = UPLOAD_POSTS . $post['image'];
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
}

$del = $db->prepare('DELETE FROM posts WHERE id = ?');
$del->execute([$postId]);

jsonResponse(true, 'Post deleted.');
