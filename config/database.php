<?php
// ============================================================
// ConnectHub – Database Configuration
// ============================================================
// Copy this file and update credentials if needed.
// Never commit real credentials to version control.
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'connecthub_db');
define('DB_USER', 'root');
define('DB_PASS', '');         // Default XAMPP password is empty
define('DB_CHARSET', 'utf8mb4');

// Upload directories (relative to project root)
define('UPLOAD_PROFILES', __DIR__ . '/../uploads/profiles/');
define('UPLOAD_POSTS',    __DIR__ . '/../uploads/posts/');
define('UPLOAD_PROFILES_URL', '/connecthub/uploads/profiles/');
define('UPLOAD_POSTS_URL',    '/connecthub/uploads/posts/');

// App base URL
define('BASE_URL', 'http://localhost:8080/connecthub');

// Allowed image MIME types for uploads
define('ALLOWED_MIME', ['image/jpeg', 'image/png', 'image/webp']);
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

/**
 * Returns a PDO connection (singleton pattern).
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Show a friendly error – never show raw DB credentials
            die('<div style="font-family:sans-serif;padding:40px;color:#c0392b;">
                <h2>Database Connection Failed</h2>
                <p>Could not connect to the database. Please check your XAMPP MySQL service and <code>config/database.php</code> credentials.</p>
                <small>' . htmlspecialchars($e->getMessage()) . '</small>
                </div>');
        }
    }
    return $pdo;
}
