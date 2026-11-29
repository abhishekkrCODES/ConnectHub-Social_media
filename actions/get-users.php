<?php
// ============================================================
// ConnectHub – Get Followers / Following Lists (AJAX)
// ============================================================
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$type     = $_GET['type']    ?? 'followers'; // 'followers' | 'following'
$targetId = (int)($_GET['user_id'] ?? 0);
$uid      = (int)$currentUser['id'];

if (!$targetId) jsonResponse(false, 'Invalid user.');

$db = getDB();

if ($type === 'followers') {
    $stmt = $db->prepare(
        'SELECT u.id, u.username, u.full_name, u.profile_pic
         FROM follows f JOIN users u ON u.id = f.follower_id
         WHERE f.following_id = ?'
    );
} else {
    $stmt = $db->prepare(
        'SELECT u.id, u.username, u.full_name, u.profile_pic
         FROM follows f JOIN users u ON u.id = f.following_id
         WHERE f.follower_id = ?'
    );
}
$stmt->execute([$targetId]);
$users = $stmt->fetchAll();

$html = '';
foreach ($users as $u) {
    $html .= '<div class="user-list-item">';
    $html .= '<a href="' . BASE_URL . '/pages/profile.php?id=' . (int)$u['id'] . '" class="user-list-link">';
    $html .= '<img src="' . e(profilePicUrl($u['profile_pic'])) . '" class="avatar avatar-sm" alt="">';
    $html .= '<div><strong>' . e($u['full_name']) . '</strong>';
    $html .= '<span class="text-muted">@' . e($u['username']) . '</span></div>';
    $html .= '</a>';
    if ((int)$u['id'] !== $uid) {
        $following = isFollowing($uid, (int)$u['id']);
        $html .= '<button class="btn-follow btn-sm ' . ($following ? 'btn-secondary' : 'btn-primary') . '"'
            . ' data-user-id="' . (int)$u['id'] . '" data-action="' . ($following ? 'unfollow' : 'follow') . '">'
            . ($following ? 'Unfollow' : 'Follow') . '</button>';
    }
    $html .= '</div>';
}

if (empty($users)) $html = '<p class="text-muted" style="padding:16px">None yet.</p>';

jsonResponse(true, '', ['html' => $html]);
