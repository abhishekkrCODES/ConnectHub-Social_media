<?php
// ============================================================
// ConnectHub – Notifications Page
// ============================================================
require_once __DIR__ . '/includes/auth.php';

$db  = getDB();
$uid = (int)$currentUser['id'];

// Mark all as read
$db->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);

// Fetch notifications
$stmt = $db->prepare(
    'SELECT n.*, u.username AS actor_username, u.full_name AS actor_name, u.profile_pic AS actor_pic,
            p.caption AS post_caption
     FROM notifications n
     JOIN users u ON u.id = n.actor_id
     LEFT JOIN posts p ON p.id = n.post_id
     WHERE n.user_id = ?
     ORDER BY n.created_at DESC
     LIMIT 100'
);
$stmt->execute([$uid]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
include __DIR__ . '/includes/header.php';
?>
<div class="app-layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content narrow">
        <h2 class="page-title">Notifications</h2>

        <?php if (empty($notifications)): ?>
            <div class="card empty-state">
                <div class="empty-icon">🔔</div>
                <h3>No notifications yet</h3>
                <p>When someone likes, comments on your posts or follows you, you'll see it here.</p>
            </div>
        <?php else: ?>
            <div class="card notif-list">
                <?php foreach ($notifications as $n): ?>
                    <?php
                    $icon = match($n['type']) {
                        'like'    => '❤️',
                        'comment' => '💬',
                        'follow'  => '👤',
                        default   => '🔔',
                    };
                    $text = match($n['type']) {
                        'like'    => 'liked your post.',
                        'comment' => 'commented on your post.',
                        'follow'  => 'started following you.',
                        default   => 'sent you a notification.',
                    };
                    ?>
                    <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
                        <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= (int)$n['actor_id'] ?>">
                            <img src="<?= e(profilePicUrl($n['actor_pic'])) ?>"
                                 alt="<?= e($n['actor_username']) ?>" class="avatar avatar-sm">
                        </a>
                        <div class="notif-body">
                            <span class="notif-icon"><?= $icon ?></span>
                            <span>
                                <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= (int)$n['actor_id'] ?>">
                                    <strong><?= e($n['actor_name']) ?></strong>
                                </a>
                                <?= $text ?>
                                <?php if ($n['post_id']): ?>
                                    <span class="notif-post-preview">
                                        "<?= e(mb_substr($n['post_caption'] ?? '', 0, 50)) ?>…"
                                    </span>
                                <?php endif; ?>
                            </span>
                            <small class="text-muted notif-time"><?= timeAgo($n['created_at']) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
