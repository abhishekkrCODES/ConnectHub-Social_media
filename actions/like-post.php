<?php
// ============================================================
// ConnectHub – Like / Unlike Post Action (AJAX)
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

$db = getDB();

// Confirm post exists
$chk = $db->prepare('SELECT user_id FROM posts WHERE id = ?');
$chk->execute([$postId]);
$postRow = $chk->fetch();
if (!$postRow) {
    jsonResponse(false, 'Post not found.');
}

$alreadyLiked = hasLiked($uid, $postId);

if ($alreadyLiked) {
    // Unlike
    $db->prepare('DELETE FROM likes WHERE user_id = ? AND post_id = ?')
       ->execute([$uid, $postId]);
    $liked = false;
} else {
    // Like
    $db->prepare('INSERT IGNORE INTO likes (user_id, post_id) VALUES (?,?)')
       ->execute([$uid, $postId]);
    $liked = true;

    // Notify post owner
    createNotification((int)$postRow['user_id'], $uid, 'like', $postId);
}

$count = countLikes($postId);
jsonResponse(true, $liked ? 'Liked' : 'Unliked', ['liked' => $liked, 'count' => $count]);
