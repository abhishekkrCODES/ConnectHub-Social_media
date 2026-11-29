<?php
// ============================================================
// ConnectHub – Explore Page
// ============================================================
require_once __DIR__ . '/includes/auth.php';

$db  = getDB();
$uid = (int)$currentUser['id'];

// All recent posts (public feed)
$stmt = $db->prepare(
    'SELECT p.*, u.username, u.full_name, u.profile_pic
     FROM posts p JOIN users u ON u.id = p.user_id
     ORDER BY p.created_at DESC
     LIMIT 60'
);
$stmt->execute();
$allPosts = $stmt->fetchAll();

// Suggested users
$suggestStmt = $db->prepare(
    'SELECT u.id, u.username, u.full_name, u.profile_pic,
            (SELECT COUNT(*) FROM follows WHERE following_id = u.id) AS followers
     FROM users u
     WHERE u.id != ?
     ORDER BY followers DESC, RAND()
     LIMIT 8'
);
$suggestStmt->execute([$uid]);
$suggested = $suggestStmt->fetchAll();

$pageTitle = 'Explore';
include __DIR__ . '/includes/header.php';
?>
<div class="app-layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <h2 class="page-title">Explore</h2>

        <!-- People to Follow -->
        <div class="card widget-card mb-4">
            <h3 class="widget-title">People You May Know</h3>
            <div class="explore-users-grid">
                <?php foreach ($suggested as $su): ?>
                    <div class="explore-user-card">
                        <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= $su['id'] ?>">
                            <img src="<?= e(profilePicUrl($su['profile_pic'])) ?>"
                                 alt="<?= e($su['username']) ?>" class="avatar avatar-lg">
                            <strong><?= e($su['full_name']) ?></strong>
                            <span class="text-muted">@<?= e($su['username']) ?></span>
                        </a>
                        <?php if ($su['id'] !== $uid): ?>
                            <button class="btn-follow btn-sm <?= isFollowing($uid, (int)$su['id']) ? 'btn-secondary' : 'btn-primary' ?>"
                                    data-user-id="<?= $su['id'] ?>"
                                    data-action="<?= isFollowing($uid, (int)$su['id']) ? 'unfollow' : 'follow' ?>">
                                <?= isFollowing($uid, (int)$su['id']) ? 'Unfollow' : 'Follow' ?>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Posts -->
        <h3 class="page-title">Recent Posts</h3>
        <section class="feed">
            <?php if (empty($allPosts)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🌐</div>
                    <h3>No posts yet</h3>
                    <p>Be the first to share something!</p>
                </div>
            <?php else: ?>
                <?php foreach ($allPosts as $post): ?>
                    <?php include __DIR__ . '/includes/post-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <aside class="right-sidebar">
        <div class="card widget-card">
            <h3 class="widget-title">Search Users</h3>
            <form action="<?= BASE_URL ?>/pages/search.php" method="GET">
                <div class="search-bar-inline">
                    <input type="text" name="q" placeholder="Search by name or username…"
                           class="search-input">
                    <button type="submit" class="btn-primary btn-sm">Go</button>
                </div>
            </form>
        </div>
    </aside>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
