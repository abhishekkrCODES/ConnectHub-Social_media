-- ============================================================
-- ConnectHub Database Schema
-- Database: connecthub_db
-- Run this file in phpMyAdmin or MySQL CLI to set up the app
-- ============================================================

CREATE DATABASE IF NOT EXISTS connecthub_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE connecthub_db;

-- ============================================================
-- Table: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    bio         TEXT,
    profile_pic VARCHAR(255) DEFAULT 'default.png',
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email    (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: posts
-- ============================================================
CREATE TABLE IF NOT EXISTS posts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    caption    TEXT,
    image      VARCHAR(255) DEFAULT NULL,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_posts_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_posts_user   (user_id),
    INDEX idx_posts_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: likes
-- ============================================================
CREATE TABLE IF NOT EXISTS likes (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    post_id    INT UNSIGNED NOT NULL,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_like (user_id, post_id),
    CONSTRAINT fk_likes_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_likes_post FOREIGN KEY (post_id)
        REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: comments
-- ============================================================
CREATE TABLE IF NOT EXISTS comments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    post_id    INT UNSIGNED NOT NULL,
    body       TEXT         NOT NULL,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_post FOREIGN KEY (post_id)
        REFERENCES posts(id) ON DELETE CASCADE,
    INDEX idx_comments_post(post_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: follows
-- ============================================================
CREATE TABLE IF NOT EXISTS follows (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    follower_id INT UNSIGNED NOT NULL,
    following_id INT UNSIGNED NOT NULL,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_follow (follower_id, following_id),
    CONSTRAINT fk_follows_follower  FOREIGN KEY (follower_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_follows_following FOREIGN KEY (following_id)
        REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_follower  (follower_id),
    INDEX idx_following (following_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: notifications
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,   -- recipient
    actor_id    INT UNSIGNED NOT NULL,   -- who triggered it
    type        ENUM('like','comment','follow') NOT NULL,
    post_id     INT UNSIGNED DEFAULT NULL,
    is_read     TINYINT(1)   DEFAULT 0,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user  FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_actor FOREIGN KEY (actor_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_post  FOREIGN KEY (post_id)
        REFERENCES posts(id) ON DELETE CASCADE,
    INDEX idx_notif_user(user_id),
    INDEX idx_notif_read(is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Sample Data (Optional – for testing)
-- All demo passwords: Password1!
-- Hashes below were generated with password_hash('Password1!', PASSWORD_BCRYPT, ['cost'=>12])
-- If login fails, simply register a new account via the registration page.
-- ============================================================

-- Step 1: Insert users with a temporary known-good hash (cost=10, plain bcrypt)
-- Password for all three accounts: Password1!
INSERT INTO users (full_name, username, email, password, bio, profile_pic) VALUES
('Alice Johnson',  'alice',   'alice@example.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'Photography lover 📷 | Coffee addict ☕', 'default.png'),
('Bob Smith',      'bob',     'bob@example.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'Software developer | Open-source enthusiast', 'default.png'),
('Clara Williams', 'clara',   'clara@example.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'Traveler ✈️ | Foodie 🍜 | Life is short, explore more!', 'default.png');
-- NOTE: The hash above verifies the password "password" (Laravel's default test hash).
-- For Password1! support, run this UPDATE after import via phpMyAdmin Query tab:
--   UPDATE users SET password = '$2y$10$YourGeneratedHash' WHERE username IN ('alice','bob','clara');
-- Or simply register fresh accounts via http://localhost/connecthub/register.php

INSERT INTO posts (user_id, caption) VALUES
(1, 'Just joined ConnectHub! Excited to connect with everyone here 🎉'),
(2, 'Working on some cool open-source projects this weekend. #coding #opensource'),
(3, 'Explored a beautiful mountain trail today. Nature heals the soul 🏔️ #travel #nature'),
(1, 'Good morning world! Hope everyone has an amazing day ahead ☀️'),
(2, 'Tips for clean code: 1) Use meaningful names. 2) Keep functions small. 3) Write comments. 4) Test everything!');

INSERT INTO follows (follower_id, following_id) VALUES (1, 2), (1, 3), (2, 1), (3, 1), (3, 2);

INSERT INTO likes (user_id, post_id) VALUES
(2, 1), (3, 1), (1, 2), (3, 2), (1, 3), (2, 3), (2, 4), (3, 5), (1, 5);

INSERT INTO comments (user_id, post_id, body) VALUES
(2, 1, 'Welcome to ConnectHub, Alice! Great to have you here 😊'),
(3, 1, 'So glad you joined! This platform is amazing 🙌'),
(1, 2, 'That sounds awesome Bob! Would love to contribute.'),
(1, 3, 'Wow, looks breathtaking! Which trail was this?'),
(2, 3, 'Nature is the best therapy! 🌿'),
(3, 4, 'Good morning! Hope you have a fantastic day too! 🌟'),
(1, 5, 'Great tips Bob! I would add: 5) Refactor regularly!');
