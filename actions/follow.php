<?php
// ============================================================
// ConnectHub – Follow / Unfollow Action (AJAX)
// ============================================================
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

verifyCsrf();

$targetId = (int)($_POST['user_id'] ?? 0);
$uid      = (int)$currentUser['id'];

if (!$targetId || $targetId === $uid) {
    jsonResponse(false, 'Invalid user.');
}

$db = getDB();

// Make sure target exists
$chk = $db->prepare('SELECT id FROM users WHERE id = ?');
$chk->execute([$targetId]);
if (!$chk->fetch()) {
    jsonResponse(false, 'User not found.');
}

$action    = $_POST['action'] ?? 'follow'; // 'follow' | 'unfollow'
$following = isFollowing($uid, $targetId);

if ($action === 'follow' && !$following) {
    $db->prepare('INSERT IGNORE INTO follows (follower_id, following_id) VALUES (?,?)')
       ->execute([$uid, $targetId]);
    createNotification($targetId, $uid, 'follow');
    $nowFollowing = true;
} elseif ($action === 'unfollow' && $following) {
    $db->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?')
       ->execute([$uid, $targetId]);
    $nowFollowing = false;
} else {
    $nowFollowing = $following;
}

$followerCount = countFollowers($targetId);
jsonResponse(true, $nowFollowing ? 'Following' : 'Unfollowed', [
    'following'      => $nowFollowing,
    'follower_count' => $followerCount,
]);
