<?php
/**
 * NontonFilm — Database Setup
 * Run this once to create all tables
 */

// Create database first
try {
    $pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS nontonfilm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE nontonfilm");
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$queries = [
    // Users table
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(30) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) DEFAULT '',
        bio TEXT DEFAULT NULL,
        avatar VARCHAR(255) DEFAULT NULL,
        website VARCHAR(255) DEFAULT NULL,
        is_private TINYINT(1) DEFAULT 0,
        is_verified TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_username (username),
        INDEX idx_email (email)
    ) ENGINE=InnoDB",

    // Posts (videos, reels, images)
    "CREATE TABLE IF NOT EXISTS posts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type ENUM('reel','video','image') DEFAULT 'reel',
        caption TEXT DEFAULT NULL,
        file_path VARCHAR(500) NOT NULL,
        thumbnail VARCHAR(500) DEFAULT NULL,
        view_count INT DEFAULT 0,
        duration FLOAT DEFAULT 0,
        width INT DEFAULT 0,
        height INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user (user_id),
        INDEX idx_type (type),
        INDEX idx_created (created_at DESC)
    ) ENGINE=InnoDB",

    // Stories
    "CREATE TABLE IF NOT EXISTS stories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        type ENUM('image','video') DEFAULT 'image',
        text_overlay TEXT DEFAULT NULL,
        bg_color VARCHAR(20) DEFAULT NULL,
        view_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP DEFAULT (CURRENT_TIMESTAMP + INTERVAL 24 HOUR),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_expires (user_id, expires_at)
    ) ENGINE=InnoDB",

    // Story views
    "CREATE TABLE IF NOT EXISTS story_views (
        id INT AUTO_INCREMENT PRIMARY KEY,
        story_id INT NOT NULL,
        user_id INT NOT NULL,
        viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_view (story_id, user_id)
    ) ENGINE=InnoDB",

    // Likes
    "CREATE TABLE IF NOT EXISTS likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        post_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        UNIQUE KEY unique_like (user_id, post_id),
        INDEX idx_post (post_id)
    ) ENGINE=InnoDB",

    // Comments
    "CREATE TABLE IF NOT EXISTS comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        post_id INT NOT NULL,
        parent_id INT DEFAULT NULL,
        content TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE,
        INDEX idx_post (post_id),
        INDEX idx_parent (parent_id)
    ) ENGINE=InnoDB",

    // Comment likes
    "CREATE TABLE IF NOT EXISTS comment_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        comment_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
        UNIQUE KEY unique_comment_like (user_id, comment_id)
    ) ENGINE=InnoDB",

    // Saves / Bookmarks
    "CREATE TABLE IF NOT EXISTS saves (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        post_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        UNIQUE KEY unique_save (user_id, post_id)
    ) ENGINE=InnoDB",

    // Reposts
    "CREATE TABLE IF NOT EXISTS reposts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        post_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        UNIQUE KEY unique_repost (user_id, post_id)
    ) ENGINE=InnoDB",

    // Follows
    "CREATE TABLE IF NOT EXISTS follows (
        id INT AUTO_INCREMENT PRIMARY KEY,
        follower_id INT NOT NULL,
        following_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_follow (follower_id, following_id),
        INDEX idx_follower (follower_id),
        INDEX idx_following (following_id)
    ) ENGINE=InnoDB",

    // Messages (direct messaging)
    "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        content TEXT NOT NULL,
        type ENUM('text','image','video','post_share') DEFAULT 'text',
        reference_id INT DEFAULT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_sender (sender_id, created_at),
        INDEX idx_receiver (receiver_id, is_read)
    ) ENGINE=InnoDB",

    // Notifications
    "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        actor_id INT NOT NULL,
        type ENUM('like','comment','follow','repost','mention','message') NOT NULL,
        reference_id INT DEFAULT NULL,
        reference_type VARCHAR(50) DEFAULT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_read (user_id, is_read),
        INDEX idx_created (created_at DESC)
    ) ENGINE=InnoDB"
];

$results = [];
foreach ($queries as $i => $sql) {
    try {
        $pdo->exec($sql);
        $results[] = "✅ Table " . ($i + 1) . " created successfully";
    } catch (PDOException $e) {
        $results[] = "❌ Table " . ($i + 1) . " error: " . $e->getMessage();
    }
}

// Create upload directories
$dirs = ['uploads/videos', 'uploads/thumbnails', 'uploads/avatars', 'uploads/stories'];
foreach ($dirs as $dir) {
    $path = __DIR__ . '/' . $dir;
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
        $results[] = "📁 Created directory: $dir";
    }
}

// Seed demo users
try {
    $check = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($check == 0) {
        $hash = password_hash('password', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (username, email, password_hash, full_name, bio, is_verified) VALUES 
            ('admin', 'admin@nontonfilm.test', '$hash', 'Admin NF', 'Official NontonFilm admin account ✨', 1),
            ('johndoe', 'john@nontonfilm.test', '$hash', 'John Doe', 'Content creator 🎬 | Video enthusiast', 0),
            ('janedoe', 'jane@nontonfilm.test', '$hash', 'Jane Doe', 'Filmmaker & storyteller 🎥', 0)
        ");

        // Make them follow each other
        $pdo->exec("INSERT INTO follows (follower_id, following_id) VALUES (1,2),(1,3),(2,1),(2,3),(3,1),(3,2)");
        
        $results[] = "👤 Seeded 3 demo users (password: 'password')";
    }
} catch (PDOException $e) {
    $results[] = "❌ Seed error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NontonFilm — Setup</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',sans-serif; background:#0a0a0a; color:#e0e0e0; display:flex; justify-content:center; align-items:center; min-height:100vh; }
        .container { max-width:600px; width:90%; background:#1a1a1a; border-radius:16px; padding:40px; border:1px solid #333; }
        h1 { font-size:28px; margin-bottom:8px; background:linear-gradient(135deg,#667eea,#764ba2); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
        p.sub { color:#888; margin-bottom:24px; }
        .result { padding:10px 16px; margin:6px 0; border-radius:8px; background:#111; font-size:14px; }
        .btn { display:inline-block; margin-top:20px; padding:12px 32px; background:linear-gradient(135deg,#667eea,#764ba2); color:#fff; text-decoration:none; border-radius:10px; font-weight:600; transition:transform .2s; }
        .btn:hover { transform:scale(1.05); }
    </style>
</head>
<body>
<div class="container">
    <h1>⚡ NontonFilm Setup</h1>
    <p class="sub">Database initialization results:</p>
    <?php foreach ($results as $r): ?>
        <div class="result"><?= $r ?></div>
    <?php endforeach; ?>
    <a href="/nontonfilm/" class="btn">🚀 Go to NontonFilm</a>
</div>
</body>
</html>
