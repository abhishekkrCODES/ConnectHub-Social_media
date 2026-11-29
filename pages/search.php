<?php
// ============================================================
// ConnectHub – Search Users Page
// ============================================================
require_once __DIR__ . '/../includes/auth.php';

$db  = getDB();
$uid = (int)$currentUser['id'];
$q   = trim($_GET['q'] ?? '');

$results = [];
if (!empty($q)) {
    $like = '%' . $q . '%';
    $stmt = $db->prepare(
        'SELECT id, username, full_name, profile_pic,
                (SELECT COUNT(*) FROM follows WHERE following_id = u.id) AS followers
         FROM users u
         WHERE (username LIKE ? OR full_name LIKE ?)
           AND id != ?
         LIMIT 30'
    );
    $stmt->execute([$like, $like, $uid]);
    $results = $stmt->fetchAll();
}

$pageTitle = 'Search';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content narrow">
        <h2 class="page-title">Search</h2>

        <div class="card search-card">
            <form method="GET" class="search-form">
                <input type="text" name="q"
                       value="<?= e($q) ?>"
                       placeholder="Search by name or username…"
                       class="search-input-lg" autofocus>
                <button type="submit" class="btn-primary">Search</button>
            </form>
        </div>

        <?php if (!empty($q)): ?>
            <?php if (empty($results)): ?>
                <div class="card empty-state">
                    <div class="empty-icon">🔍</div>
                    <h3>No results for "<?= e($q) ?>"</h3>
                    <p>Try a different name or username.</p>
                </div>
            <?php else: ?>
                <div class="card">
                    <p class="text-muted search-count"><?= count($results) ?> result(s) for "<?= e($q) ?>"</p>
                    <div class="user-list">
                        <?php foreach ($results as $u): ?>
                            <div class="user-list-item">
                                <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= (int)$u['id'] ?>"
                                   class="user-list-link">
                                    <img src="<?= e(profilePicUrl($u['profile_pic'])) ?>"
                                         alt="<?= e($u['username']) ?>" class="avatar avatar-md">
                                    <div>
                                        <strong><?= e($u['full_name']) ?></strong>
                                        <span class="text-muted">@<?= e($u['username']) ?></span>
                                        <small class="text-muted"><?= (int)$u['followers'] ?> followers</small>
                                    </div>
                                </a>
                                <button class="btn-follow <?= isFollowing($uid, (int)$u['id']) ? 'btn-secondary' : 'btn-primary' ?>"
                                        data-user-id="<?= (int)$u['id'] ?>"
                                        data-action="<?= isFollowing($uid, (int)$u['id']) ? 'unfollow' : 'follow' ?>">
                                    <?= isFollowing($uid, (int)$u['id']) ? 'Unfollow' : 'Follow' ?>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
