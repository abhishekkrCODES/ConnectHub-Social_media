<?php
// ============================================================
// ConnectHub – Home Feed
// ============================================================
require_once __DIR__ . '/includes/auth.php';

$db  = getDB();
$uid = (int)$currentUser['id'];

// Flash messages
$welcome = isset($_GET['welcome']);

// ── Fetch feed posts (own + following) ──────────────────────
$feedStmt = $db->prepare(
    'SELECT p.*, u.username, u.full_name, u.profile_pic
     FROM posts p
     JOIN users u ON u.id = p.user_id
     WHERE p.user_id = :uid
        OR p.user_id IN (
            SELECT following_id FROM follows WHERE follower_id = :uid2
        )
     ORDER BY p.created_at DESC
     LIMIT 50'
);
$feedStmt->execute([':uid' => $uid, ':uid2' => $uid]);
$posts = $feedStmt->fetchAll();

// ── Suggested users (not yet following, not self) ────────────
$suggestStmt = $db->prepare(
    'SELECT u.id, u.username, u.full_name, u.profile_pic,
            (SELECT COUNT(*) FROM follows WHERE following_id = u.id) AS followers
     FROM users u
     WHERE u.id != :uid
       AND u.id NOT IN (SELECT following_id FROM follows WHERE follower_id = :uid2)
     ORDER BY followers DESC
     LIMIT 5'
);
$suggestStmt->execute([':uid' => $uid, ':uid2' => $uid]);
$suggested = $suggestStmt->fetchAll();

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>
<div class="app-layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <?php if ($welcome): ?>
            <div class="alert alert-success">🎉 Welcome to ConnectHub! Start by creating your first post.</div>
        <?php endif; ?>

        <!-- Create Post -->
        <div class="card create-post-card">
            <div class="create-post-header">
                <img src="<?= e(profilePicUrl($currentUser['profile_pic'])) ?>"
                     alt="You" class="avatar avatar-sm">
                <button class="create-post-trigger" id="createPostToggle">
                    What's on your mind, <?= e($currentUser['full_name']) ?>?
                </button>
            </div>

            <form id="createPostForm" class="create-post-form hidden"
                  method="POST" action="<?= BASE_URL ?>/actions/create-post.php"
                  enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <textarea name="caption" id="postCaption" rows="4"
                          placeholder="Share something with your community…"
                          maxlength="2000"></textarea>

                <div class="create-post-actions">
                    <label for="postImage" class="btn-attach">
                        📷 Add Photo
                        <input type="file" id="postImage" name="image"
                               accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                    <div class="post-preview-container" id="imagePreview"></div>
                    <button type="submit" class="btn-primary">Post</button>
                </div>
            </form>
        </div>

        <!-- Feed -->
        <section class="feed" id="feed">
            <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📭</div>
                    <h3>Your feed is empty</h3>
                    <p>Follow some users or create your first post to get started!</p>
                    <a href="<?= BASE_URL ?>/explore.php" class="btn-primary">Explore Users</a>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <?php include __DIR__ . '/includes/post-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <!-- Right Sidebar -->
    <aside class="right-sidebar">
        <div class="card widget-card">
            <h3 class="widget-title">Suggested for you</h3>
            <?php if (empty($suggested)): ?>
                <p class="text-muted">No suggestions right now.</p>
            <?php else: ?>
                <?php foreach ($suggested as $su): ?>
                    <div class="suggest-item">
                        <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= $su['id'] ?>" class="suggest-link">
                            <img src="<?= e(profilePicUrl($su['profile_pic'])) ?>"
                                 alt="<?= e($su['username']) ?>" class="avatar avatar-sm">
                            <div class="suggest-info">
                                <strong><?= e($su['full_name']) ?></strong>
                                <span>@<?= e($su['username']) ?></span>
                            </div>
                        </a>
                        <button class="btn-follow btn-sm"
                                data-user-id="<?= $su['id'] ?>"
                                data-action="follow">Follow</button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card widget-card">
            <h3 class="widget-title">Trending Topics</h3>
            <ul class="trending-list">
                <li><a href="<?= BASE_URL ?>/explore.php">#coding</a></li>
                <li><a href="<?= BASE_URL ?>/explore.php">#travel</a></li>
                <li><a href="<?= BASE_URL ?>/explore.php">#photography</a></li>
                <li><a href="<?= BASE_URL ?>/explore.php">#nature</a></li>
                <li><a href="<?= BASE_URL ?>/explore.php">#lifestyle</a></li>
            </ul>
        </div>

        <div class="card widget-card footer-links">
            <p>© <?= date('Y') ?> ConnectHub</p>
        </div>
    </aside>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
