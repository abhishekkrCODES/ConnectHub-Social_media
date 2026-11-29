<?php
// ============================================================
// ConnectHub – Shared Helper Functions
// ============================================================

require_once __DIR__ . '/../config/database.php';

// ── Session ──────────────────────────────────────────────────

/**
 * Start a secure PHP session (call once at the top of every page).
 */
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false,   // set true when using HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Returns the currently logged-in user's ID, or null.
 */
function currentUserId(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Redirect to login if the visitor is not authenticated.
 */
function requireLogin(): void {
    if (!currentUserId()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

// ── CSRF ─────────────────────────────────────────────────────

/**
 * Generate (or reuse) a CSRF token stored in the session.
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify that the submitted CSRF token matches the session token.
 * Terminates with 403 on failure.
 */
function verifyCsrf(): void {
    $submitted = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrfToken(), $submitted)) {
        http_response_code(403);
        die(json_encode(['success' => false, 'message' => 'Invalid CSRF token.']));
    }
}

// ── Output ───────────────────────────────────────────────────

/**
 * Safely escape a value for HTML output.
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format a datetime string relative to now (e.g. "3 hours ago").
 */
function timeAgo(string $datetime): string {
    $now  = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->getTimestamp() - $then->getTimestamp();

    if ($diff < 60)        return 'just now';
    if ($diff < 3600)      return floor($diff / 60)   . 'm ago';
    if ($diff < 86400)     return floor($diff / 3600)  . 'h ago';
    if ($diff < 604800)    return floor($diff / 86400) . 'd ago';
    return $then->format('M j, Y');
}

// ── Users ────────────────────────────────────────────────────

/**
 * Fetch a single user by ID.
 */
function getUserById(int $id): ?array {
    $db  = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Returns the profile-picture URL for a given filename.
 */
function profilePicUrl(string $filename): string {
    if ($filename === 'default.png' || empty($filename)) {
        return BASE_URL . '/assets/images/default.svg';
    }
    return BASE_URL . '/uploads/profiles/' . rawurlencode($filename);
}

/**
 * Returns whether $viewerId follows $targetId.
 */
function isFollowing(int $viewerId, int $targetId): bool {
    $db   = getDB();
    $stmt = $db->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?');
    $stmt->execute([$viewerId, $targetId]);
    return (bool)$stmt->fetchColumn();
}

/**
 * Count followers of a user.
 */
function countFollowers(int $userId): int {
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM follows WHERE following_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Count users that $userId is following.
 */
function countFollowing(int $userId): int {
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Count posts by a user.
 */
function countPosts(int $userId): int {
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM posts WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

// ── Posts ────────────────────────────────────────────────────

/**
 * Returns whether $userId has liked $postId.
 */
function hasLiked(int $userId, int $postId): bool {
    $stmt = getDB()->prepare('SELECT 1 FROM likes WHERE user_id = ? AND post_id = ?');
    $stmt->execute([$userId, $postId]);
    return (bool)$stmt->fetchColumn();
}

/**
 * Count likes for a post.
 */
function countLikes(int $postId): int {
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM likes WHERE post_id = ?');
    $stmt->execute([$postId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Count comments for a post.
 */
function countComments(int $postId): int {
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM comments WHERE post_id = ?');
    $stmt->execute([$postId]);
    return (int)$stmt->fetchColumn();
}

// ── Notifications ────────────────────────────────────────────

/**
 * Create a notification. Silently ignores duplicates within 1 minute
 * (prevents spam when liking/unliking repeatedly).
 */
function createNotification(int $userId, int $actorId, string $type, ?int $postId = null): void {
    if ($userId === $actorId) return; // Don't notify yourself
    $db   = getDB();
    // Avoid duplicate notifications in quick succession
    $stmt = $db->prepare(
        'SELECT id FROM notifications
         WHERE user_id=? AND actor_id=? AND type=? AND COALESCE(post_id,0)=COALESCE(?,0)
           AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)'
    );
    $stmt->execute([$userId, $actorId, $type, $postId]);
    if ($stmt->fetchColumn()) return;

    $ins = $db->prepare(
        'INSERT INTO notifications (user_id, actor_id, type, post_id) VALUES (?,?,?,?)'
    );
    $ins->execute([$userId, $actorId, $type, $postId]);
}

/**
 * Returns the count of unread notifications for a user.
 */
function unreadNotifCount(int $userId): int {
    $stmt = getDB()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

// ── Image Upload ─────────────────────────────────────────────

/**
 * Handles a file upload for profile pics or posts.
 * Returns the saved filename on success, or throws RuntimeException on failure.
 *
 * @param array  $file    $_FILES['fieldname']
 * @param string $destDir Absolute destination directory path (trailing slash)
 */
function handleImageUpload(array $file, string $destDir): string {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload error code: ' . $file['error']);
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('File is too large. Maximum size is 5 MB.');
    }

    // Validate MIME via finfo (not trusting extension or Content-Type header)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_MIME, true)) {
        throw new RuntimeException('Invalid file type. Only JPG, PNG and WEBP are allowed.');
    }

    $ext      = match($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => throw new RuntimeException('Unsupported image type.'),
    };
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest     = $destDir . $filename;

    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save the uploaded file.');
    }
    return $filename;
}

// ── JSON response helper (for AJAX actions) ──────────────────

function jsonResponse(bool $success, string $message, array $data = []): never {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}
