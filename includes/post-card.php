<?php
// ============================================================
// ConnectHub – Post Card Partial
// Expects $post array and $currentUser array in scope.
// ============================================================
$postOwnerId  = (int)$post['user_id'];
$postId       = (int)$post['id'];
$isOwner      = ($postOwnerId === (int)$currentUser['id']);
$liked        = hasLiked((int)$currentUser['id'], $postId);
$likeCount    = countLikes($postId);
$commentCount = countComments($postId);
?>
<article class="card post-card" id="post-<?= $postId ?>">
    <!-- Post Header -->
    <div class="post-header">
        <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= $postOwnerId ?>" class="post-author-link">
            <img src="<?= e(profilePicUrl($post['profile_pic'])) ?>"
                 alt="<?= e($post['username']) ?>" class="avatar avatar-md">
            <div class="post-author-info">
                <strong><?= e($post['full_name']) ?></strong>
                <span class="text-muted">@<?= e($post['username']) ?> · <?= timeAgo($post['created_at']) ?></span>
            </div>
        </a>
        <?php if ($isOwner): ?>
            <div class="post-menu-wrapper">
                <button class="btn-icon post-menu-btn" title="Options">⋯</button>
                <div class="post-menu dropdown hidden">
                    <button class="dropdown-item text-danger delete-post-btn"
                            data-post-id="<?= $postId ?>">🗑 Delete Post</button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Caption -->
    <?php if (!empty($post['caption'])): ?>
        <p class="post-caption"><?= nl2br(e($post['caption'])) ?></p>
    <?php endif; ?>

    <!-- Image -->
    <?php if (!empty($post['image'])): ?>
        <div class="post-image-wrapper">
            <img src="<?= BASE_URL ?>/uploads/posts/<?= rawurlencode($post['image']) ?>"
                 alt="Post image" class="post-image" loading="lazy">
        </div>
    <?php endif; ?>

    <!-- Actions -->
    <div class="post-actions">
        <button class="btn-action like-btn <?= $liked ? 'liked' : '' ?>"
                data-post-id="<?= $postId ?>" data-liked="<?= $liked ? '1' : '0' ?>">
            <span class="like-icon"><?= $liked ? '❤️' : '🤍' ?></span>
            <span class="like-count"><?= $likeCount ?></span>
        </button>

        <button class="btn-action comment-toggle-btn" data-post-id="<?= $postId ?>">
            💬 <span class="comment-count"><?= $commentCount ?></span>
        </button>
    </div>

    <!-- Comments Section -->
    <div class="comments-section hidden" id="comments-<?= $postId ?>">
        <!-- Existing comments loaded via AJAX -->
        <div class="comments-list" id="comments-list-<?= $postId ?>"></div>

        <!-- Add comment form -->
        <form class="comment-form" data-post-id="<?= $postId ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <img src="<?= e(profilePicUrl($currentUser['profile_pic'])) ?>"
                 alt="You" class="avatar avatar-xs">
            <input type="text" name="body" placeholder="Add a comment…" required maxlength="500"
                   class="comment-input">
            <button type="submit" class="btn-sm btn-primary">Post</button>
        </form>
    </div>
</article>
