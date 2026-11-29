<?php
// ============================================================
// ConnectHub – Comment Action (AJAX – add & fetch)
// ============================================================
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.');
}

verifyCsrf();

$action = $_POST['action'] ?? 'add'; // 'add' | 'fetch' | 'delete'
$postId = (int)($_POST['post_id'] ?? 0);
$uid    = (int)$currentUser['id'];

if (!$postId) {
    jsonResponse(false, 'Invalid post.');
}

$db = getDB();

// ── Fetch comments ───────────────────────────────────────────
if ($action === 'fetch') {
    $stmt = $db->prepare(
        'SELECT c.id, c.body, c.created_at, c.user_id,
                u.username, u.full_name, u.profile_pic
         FROM comments c JOIN users u ON u.id = c.user_id
         WHERE c.post_id = ?
         ORDER BY c.created_at ASC
         LIMIT 100'
    );
    $stmt->execute([$postId]);
    $comments = $stmt->fetchAll();

    $html = '';
    foreach ($comments as $c) {
        $isOwn = ((int)$c['user_id'] === $uid);
        $html .= '<div class="comment" id="comment-' . (int)$c['id'] . '">';
        $html .= '<a href="' . BASE_URL . '/pages/profile.php?id=' . (int)$c['user_id'] . '">';
        $html .= '<img src="' . e(profilePicUrl($c['profile_pic'])) . '" class="avatar avatar-xs" alt="">';
        $html .= '</a>';
        $html .= '<div class="comment-body">';
        $html .= '<span class="comment-author"><strong>' . e($c['full_name']) . '</strong>';
        $html .= ' <small class="text-muted">@' . e($c['username']) . ' · ' . timeAgo($c['created_at']) . '</small></span>';
        $html .= '<p>' . nl2br(e($c['body'])) . '</p>';
        $html .= '</div>';
        if ($isOwn) {
            $html .= '<button class="btn-icon delete-comment-btn" data-comment-id="' . (int)$c['id'] . '" title="Delete">🗑</button>';
        }
        $html .= '</div>';
    }
    jsonResponse(true, '', ['html' => $html, 'count' => count($comments)]);
}

// ── Add comment ──────────────────────────────────────────────
if ($action === 'add' || $action === '') {
    $body = trim($_POST['body'] ?? '');
    if (empty($body)) {
        jsonResponse(false, 'Comment cannot be empty.');
    }
    if (strlen($body) > 500) {
        jsonResponse(false, 'Comment is too long (max 500 characters).');
    }

    // Confirm post exists
    $chk = $db->prepare('SELECT user_id FROM posts WHERE id = ?');
    $chk->execute([$postId]);
    $postRow = $chk->fetch();
    if (!$postRow) {
        jsonResponse(false, 'Post not found.');
    }

    $ins = $db->prepare('INSERT INTO comments (user_id, post_id, body) VALUES (?,?,?)');
    $ins->execute([$uid, $postId, $body]);
    $commentId = (int)$db->lastInsertId();

    // Notify post owner
    createNotification((int)$postRow['user_id'], $uid, 'comment', $postId);

    $count = countComments($postId);
    jsonResponse(true, 'Comment added.', ['comment_id' => $commentId, 'count' => $count]);
}

// ── Delete comment ───────────────────────────────────────────
if ($action === 'delete') {
    $commentId = (int)($_POST['comment_id'] ?? 0);
    if (!$commentId) jsonResponse(false, 'Invalid comment.');

    $stmt = $db->prepare('SELECT user_id, post_id FROM comments WHERE id = ?');
    $stmt->execute([$commentId]);
    $comment = $stmt->fetch();

    if (!$comment) jsonResponse(false, 'Comment not found.');
    if ((int)$comment['user_id'] !== $uid) jsonResponse(false, 'Not authorized.');

    $db->prepare('DELETE FROM comments WHERE id = ?')->execute([$commentId]);
    $count = countComments((int)$comment['post_id']);
    jsonResponse(true, 'Comment deleted.', ['count' => $count]);
}

jsonResponse(false, 'Unknown action.');
