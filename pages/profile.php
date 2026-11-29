<?php
// ============================================================
// ConnectHub – User Profile Page
// ============================================================
require_once __DIR__ . '/../includes/auth.php';

$db  = getDB();
$uid = (int)$currentUser['id'];

$profileId = (int)($_GET['id'] ?? $uid);
$profileUser = getUserById($profileId);

if (!$profileUser) {
    http_response_code(404);
    echo '<p>User not found.</p>';
    exit;
}

$isOwnProfile = ($profileId === $uid);
$isFollowingUser = !$isOwnProfile && isFollowing($uid, $profileId);

$followerCount  = countFollowers($profileId);
$followingCount = countFollowing($profileId);
$postCount      = countPosts($profileId);

// Fetch user's posts
$postStmt = $db->prepare(
    'SELECT p.*, u.username, u.full_name, u.profile_pic
     FROM posts p JOIN users u ON u.id = p.user_id
     WHERE p.user_id = ?
     ORDER BY p.created_at DESC'
);
$postStmt->execute([$profileId]);
$userPosts = $postStmt->fetchAll();

$pageTitle = e($profileUser['full_name']) . "'s Profile";
include __DIR__ . '/../includes/header.php';
?>
<div class="app-layout">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">
        <!-- Profile Header -->
        <div class="card profile-header-card">
            <div class="profile-cover"></div>
            <div class="profile-info">
                <div class="profile-pic-wrapper">
                    <img src="<?= e(profilePicUrl($profileUser['profile_pic'])) ?>"
                         alt="<?= e($profileUser['username']) ?>"
                         class="profile-pic-lg" id="profilePicDisplay">
                </div>

                <div class="profile-meta">
                    <div class="profile-name-row">
                        <div>
                            <h1 class="profile-name"><?= e($profileUser['full_name']) ?></h1>
                            <p class="profile-username">@<?= e($profileUser['username']) ?></p>
                        </div>
                        <div class="profile-actions">
                            <?php if ($isOwnProfile): ?>
                                <a href="<?= BASE_URL ?>/pages/edit-profile.php" class="btn-secondary">Edit Profile</a>
                            <?php else: ?>
                                <button class="btn-follow <?= $isFollowingUser ? 'btn-secondary' : 'btn-primary' ?>"
                                        data-user-id="<?= $profileId ?>"
                                        data-action="<?= $isFollowingUser ? 'unfollow' : 'follow' ?>">
                                    <?= $isFollowingUser ? 'Unfollow' : 'Follow' ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($profileUser['bio'])): ?>
                        <p class="profile-bio"><?= nl2br(e($profileUser['bio'])) ?></p>
                    <?php endif; ?>

                    <div class="profile-stats">
                        <div class="stat-item">
                            <strong><?= $postCount ?></strong>
                            <span>Posts</span>
                        </div>
                        <button class="stat-item stat-btn" data-modal="followers-modal">
                            <strong id="follower-count"><?= $followerCount ?></strong>
                            <span>Followers</span>
                        </button>
                        <button class="stat-item stat-btn" data-modal="following-modal">
                            <strong><?= $followingCount ?></strong>
                            <span>Following</span>
                        </button>
                        <div class="stat-item">
                            <strong><?= (new DateTime($profileUser['created_at']))->format('M Y') ?></strong>
                            <span>Joined</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Posts Grid -->
        <div class="profile-tabs">
            <button class="tab-btn active" data-view="grid">⊞ Grid</button>
            <button class="tab-btn" data-view="feed">≡ Feed</button>
        </div>

        <div id="posts-grid" class="posts-grid">
            <?php if (empty($userPosts)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📸</div>
                    <h3>No posts yet</h3>
                    <?php if ($isOwnProfile): ?>
                        <p>Share your first post with the world!</p>
                    <?php else: ?>
                        <p><?= e($profileUser['full_name']) ?> hasn't posted yet.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($userPosts as $gp): ?>
                    <div class="grid-item" onclick="window.location='#post-<?= (int)$gp['id'] ?>'">
                        <?php if (!empty($gp['image'])): ?>
                            <img src="<?= BASE_URL ?>/uploads/posts/<?= rawurlencode($gp['image']) ?>"
                                 alt="Post" loading="lazy">
                        <?php else: ?>
                            <div class="grid-text-post"><?= e(mb_substr($gp['caption'] ?? '', 0, 80)) ?></div>
                        <?php endif; ?>
                        <div class="grid-overlay">
                            <span>❤️ <?= countLikes((int)$gp['id']) ?></span>
                            <span>💬 <?= countComments((int)$gp['id']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Feed View (hidden by default) -->
        <div id="posts-feed" class="hidden">
            <?php foreach ($userPosts as $post): ?>
                <?php include __DIR__ . '/../includes/post-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </main>

    <aside class="right-sidebar">
        <?php if (!$isOwnProfile): ?>
        <div class="card widget-card">
            <h3 class="widget-title">About <?= e($profileUser['full_name']) ?></h3>
            <p class="text-muted">Member since <?= (new DateTime($profileUser['created_at']))->format('F Y') ?></p>
        </div>
        <?php endif; ?>
    </aside>
</div>

<!-- Followers Modal -->
<div class="modal-overlay hidden" id="followers-modal">
    <div class="modal">
        <div class="modal-header">
            <h3>Followers</h3>
            <button class="modal-close" data-modal="followers-modal">✕</button>
        </div>
        <div class="modal-body" id="followers-list">Loading…</div>
    </div>
</div>

<!-- Following Modal -->
<div class="modal-overlay hidden" id="following-modal">
    <div class="modal">
        <div class="modal-header">
            <h3>Following</h3>
            <button class="modal-close" data-modal="following-modal">✕</button>
        </div>
        <div class="modal-body" id="following-list">Loading…</div>
    </div>
</div>

<script>
const PROFILE_ID  = <?= $profileId ?>;
const CSRF_TOKEN  = "<?= e(csrfToken()) ?>";
const BASE_URL    = "<?= BASE_URL ?>";
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
