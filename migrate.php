<?php
/**
 * NontonFilm — Migration: Add new features tables
 */
$pdo = new PDO("mysql:host=localhost;dbname=nontonfilm;charset=utf8mb4", "root", "", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

$tables = [
    // Hashtags
    "CREATE TABLE IF NOT EXISTS hashtags (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        post_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_name (name),
        INDEX idx_count (post_count DESC)
    ) ENGINE=InnoDB",

    // Post-hashtag relationship
    "CREATE TABLE IF NOT EXISTS post_hashtags (
        id INT AUTO_INCREMENT PRIMARY KEY,
        post_id INT NOT NULL,
        hashtag_id INT NOT NULL,
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        FOREIGN KEY (hashtag_id) REFERENCES hashtags(id) ON DELETE CASCADE,
        UNIQUE KEY unique_post_tag (post_id, hashtag_id)
    ) ENGINE=InnoDB",

    // Mentions
    "CREATE TABLE IF NOT EXISTS mentions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        post_id INT DEFAULT NULL,
        comment_id INT DEFAULT NULL,
        user_id INT NOT NULL,
        mentioned_user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (mentioned_user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    // Story Highlights
    "CREATE TABLE IF NOT EXISTS highlights (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(50) NOT NULL,
        cover_image VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB",

    // Highlight stories
    "CREATE TABLE IF NOT EXISTS highlight_stories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        highlight_id INT NOT NULL,
        story_id INT NOT NULL,
        sort_order INT DEFAULT 0,
        FOREIGN KEY (highlight_id) REFERENCES highlights(id) ON DELETE CASCADE,
        FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE,
        UNIQUE KEY unique_hs (highlight_id, story_id)
    ) ENGINE=InnoDB",

    // Post reports
    "CREATE TABLE IF NOT EXISTS reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reporter_id INT NOT NULL,
        post_id INT DEFAULT NULL,
        user_id INT DEFAULT NULL,
        comment_id INT DEFAULT NULL,
        reason ENUM('spam','inappropriate','harassment','violence','false_info','other') NOT NULL,
        description TEXT DEFAULT NULL,
        status ENUM('pending','reviewed','resolved') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    // User blocks
    "CREATE TABLE IF NOT EXISTS blocks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blocker_id INT NOT NULL,
        blocked_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (blocker_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (blocked_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_block (blocker_id, blocked_id)
    ) ENGINE=InnoDB",

    // User settings
    "CREATE TABLE IF NOT EXISTS user_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        theme ENUM('dark','light','auto') DEFAULT 'dark',
        language VARCHAR(5) DEFAULT 'en',
        notifications_enabled TINYINT(1) DEFAULT 1,
        dm_privacy ENUM('everyone','followers','none') DEFAULT 'everyone',
        activity_status TINYINT(1) DEFAULT 1,
        show_read_receipts TINYINT(1) DEFAULT 1,
        private_likes TINYINT(1) DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    // Collections (saved collections like Instagram)
    "CREATE TABLE IF NOT EXISTS collections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        cover_post_id INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB",

    // Collection items
    "CREATE TABLE IF NOT EXISTS collection_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        collection_id INT NOT NULL,
        post_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE,
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        UNIQUE KEY unique_ci (collection_id, post_id)
    ) ENGINE=InnoDB",
];

// ALTERs for existing tables
$alters = [
    "ALTER TABLE posts ADD COLUMN IF NOT EXISTS location VARCHAR(255) DEFAULT NULL AFTER caption",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS last_seen TIMESTAMP NULL DEFAULT NULL AFTER updated_at",
];

echo "=== NontonFilm Migration ===\n\n";

foreach ($tables as $i => $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Table " . ($i+1) . " OK\n";
    } catch (PDOException $e) {
        echo "❌ Table " . ($i+1) . ": " . $e->getMessage() . "\n";
    }
}

foreach ($alters as $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ ALTER OK\n";
    } catch (PDOException $e) {
        // If column already exists, that's fine
        if (strpos($e->getMessage(), 'Duplicate column') !== false) {
            echo "⚠️ Column already exists, skipping\n";
        } else {
            echo "❌ ALTER: " . $e->getMessage() . "\n";
        }
    }
}

// Seed hashtags
try {
    $pdo->exec("INSERT IGNORE INTO hashtags (name, post_count) VALUES 
        ('trending', 0), ('viral', 0), ('fyp', 0), ('foryou', 0), ('reels', 0), 
        ('film', 0), ('cinema', 0), ('movie', 0), ('vlog', 0), ('creative', 0),
        ('photography', 0), ('art', 0), ('music', 0), ('funny', 0), ('love', 0),
        ('travel', 0), ('food', 0), ('fashion', 0), ('fitness', 0), ('nature', 0)
    ");
    echo "✅ Hashtags seeded\n";
} catch (PDOException $e) {
    echo "❌ Hashtags: " . $e->getMessage() . "\n";
}

// Create default settings for existing users
try {
    $pdo->exec("INSERT IGNORE INTO user_settings (user_id) SELECT id FROM users");
    echo "✅ User settings created\n";
} catch (PDOException $e) {
    echo "❌ Settings: " . $e->getMessage() . "\n";
}

// Seed some sample posts for demo content
try {
    $check = $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
    if ($check == 0) {
        // Create demo posts with captions and hashtags
        $posts = [
            [1, 'reel', 'Amazing sunset timelapse 🌅 #nature #creative #film', 'demo_sunset.mp4'],
            [1, 'video', 'Behind the scenes of our latest production 🎬 #cinema #vlog', 'demo_bts.mp4'],
            [2, 'reel', 'Quick recipe: 3-minute pasta 🍝 #food #creative #trending', 'demo_recipe.mp4'],
            [2, 'image', 'Morning coffee vibes ☕ #photography #vlog', 'demo_coffee.jpg'],
            [3, 'reel', 'Dance challenge accepted 💃 #viral #fyp #trending', 'demo_dance.mp4'],
            [3, 'video', 'City night walk — Tokyo edition 🌃 #travel #film #creative', 'demo_tokyo.mp4'],
            [1, 'reel', 'Learn this camera trick 📸 #photography #creative #film', 'demo_trick.mp4'],
            [2, 'reel', 'Outfit of the day ✨ #fashion #trending #fyp', 'demo_ootd.mp4'],
            [3, 'image', 'Abstract art experiment 🎨 #art #creative', 'demo_art.jpg'],
            [1, 'reel', 'Guitar solo cover 🎸 #music #creative #trending', 'demo_guitar.mp4'],
        ];
        
        foreach ($posts as $p) {
            $stmt = $pdo->prepare("INSERT INTO posts (user_id, type, caption, file_path, view_count) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$p[0], $p[1], $p[2], $p[3], rand(100, 50000)]);
            $postId = $pdo->lastInsertId();
            
            // Extract and link hashtags
            preg_match_all('/#(\w+)/', $p[2], $matches);
            foreach ($matches[1] as $tag) {
                $ht = $pdo->prepare("SELECT id FROM hashtags WHERE name = ?");
                $ht->execute([strtolower($tag)]);
                $htId = $ht->fetchColumn();
                if ($htId) {
                    $pdo->prepare("INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)")->execute([$postId, $htId]);
                    $pdo->prepare("UPDATE hashtags SET post_count = post_count + 1 WHERE id = ?")->execute([$htId]);
                }
            }
            
            // Add some random likes
            $likers = range(1, 3);
            shuffle($likers);
            $numLikes = rand(0, 3);
            for ($l = 0; $l < $numLikes; $l++) {
                $pdo->prepare("INSERT IGNORE INTO likes (user_id, post_id) VALUES (?, ?)")->execute([$likers[$l], $postId]);
            }
        }
        
        // Add some comments
        $comments = [
            [2, 1, 'This is absolutely stunning! 😍'],
            [3, 1, 'The colors are incredible'],
            [1, 3, 'I need to try this recipe!'],
            [3, 3, 'Looks delicious 😋'],
            [1, 5, 'Those moves though 🔥'],
            [2, 5, 'Amazing dancer!'],
            [3, 7, 'Great trick! Gonna try this'],
            [1, 8, 'Love the outfit ✨'],
        ];
        
        foreach ($comments as $c) {
            $pdo->prepare("INSERT INTO comments (user_id, post_id, content) VALUES (?, ?, ?)")->execute($c);
        }
        
        echo "✅ 10 demo posts seeded with likes, comments, and hashtags\n";
    } else {
        echo "⚠️ Posts already exist, skipping seed\n";
    }
} catch (PDOException $e) {
    echo "❌ Posts seed: " . $e->getMessage() . "\n";
}

echo "\n🎉 Migration complete!\n";
