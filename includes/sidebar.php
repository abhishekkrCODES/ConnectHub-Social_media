<?php
// ============================================================
// ConnectHub – Left Sidebar Navigation
// Requires $currentUser to be set before including.
// ============================================================
$unread = unreadNotifCount((int)$currentUser['id']);
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <a href="<?= BASE_URL ?>/home.php" class="brand-link">
            <div class="brand-icon">CH</div>
            <span class="brand-name">ConnectHub</span>
        </a>
    </div>

    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/home.php"
           class="nav-item <?= $currentPage === 'home' ? 'active' : '' ?>">
            <span class="nav-icon">🏠</span>
            <span class="nav-label">Home</span>
        </a>

        <a href="<?= BASE_URL ?>/explore.php"
           class="nav-item <?= $currentPage === 'explore' ? 'active' : '' ?>">
            <span class="nav-icon">🔭</span>
            <span class="nav-label">Explore</span>
        </a>

        <a href="<?= BASE_URL ?>/notifications.php"
           class="nav-item <?= $currentPage === 'notifications' ? 'active' : '' ?>">
            <span class="nav-icon">🔔</span>
            <span class="nav-label">Notifications</span>
            <?php if ($unread > 0): ?>
                <span class="badge"><?= $unread > 99 ? '99+' : $unread ?></span>
            <?php endif; ?>
        </a>

        <a href="<?= BASE_URL ?>/pages/search.php"
           class="nav-item <?= $currentPage === 'search' ? 'active' : '' ?>">
            <span class="nav-icon">🔍</span>
            <span class="nav-label">Search</span>
        </a>

        <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= $currentUser['id'] ?>"
           class="nav-item <?= $currentPage === 'profile' ? 'active' : '' ?>">
            <span class="nav-icon">👤</span>
            <span class="nav-label">Profile</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <img src="<?= e(profilePicUrl($currentUser['profile_pic'])) ?>"
                 alt="Profile" class="sidebar-avatar">
            <div class="sidebar-user-info">
                <span class="sidebar-name"><?= e($currentUser['full_name']) ?></span>
                <span class="sidebar-username">@<?= e($currentUser['username']) ?></span>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/logout.php" class="btn-logout" title="Logout">⬅ Logout</a>
    </div>
</aside>

<!-- Mobile top nav -->
<header class="mobile-topbar">
    <a href="<?= BASE_URL ?>/home.php" class="brand-link-mobile">ConnectHub</a>
    <button class="hamburger" id="hamburgerBtn" aria-label="Open menu">☰</button>
</header>

<!-- Mobile bottom nav -->
<nav class="mobile-bottom-nav">
    <a href="<?= BASE_URL ?>/home.php"
       class="mobile-nav-item <?= $currentPage === 'home' ? 'active' : '' ?>">
        <span>🏠</span><small>Home</small>
    </a>
    <a href="<?= BASE_URL ?>/explore.php"
       class="mobile-nav-item <?= $currentPage === 'explore' ? 'active' : '' ?>">
        <span>🔭</span><small>Explore</small>
    </a>
    <a href="<?= BASE_URL ?>/notifications.php"
       class="mobile-nav-item <?= $currentPage === 'notifications' ? 'active' : '' ?>">
        <span>🔔</span><small>Notifs</small>
        <?php if ($unread > 0): ?>
            <span class="badge badge-mobile"><?= $unread ?></span>
        <?php endif; ?>
    </a>
    <a href="<?= BASE_URL ?>/pages/search.php"
       class="mobile-nav-item <?= $currentPage === 'search' ? 'active' : '' ?>">
        <span>🔍</span><small>Search</small>
    </a>
    <a href="<?= BASE_URL ?>/pages/profile.php?id=<?= $currentUser['id'] ?>"
       class="mobile-nav-item <?= $currentPage === 'profile' ? 'active' : '' ?>">
        <span>👤</span><small>Profile</small>
    </a>
</nav>
