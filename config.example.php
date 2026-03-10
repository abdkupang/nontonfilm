<?php
/**
 * NontonFilm — Configuration
 * 
 * Copy this file to config.php and update the values below.
 * cp config.example.php config.php
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'nontonfilm');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base URL (adjust to your setup, e.g. '/nontonfilm' or '')
define('BASE_URL', '/nontonfilm');
define('SITE_NAME', 'NontonFilm');

// Upload paths
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

// Max file sizes
define('MAX_VIDEO_SIZE', 100 * 1024 * 1024); // 100MB
define('MAX_IMAGE_SIZE', 10 * 1024 * 1024);  // 10MB

// Database connection
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}

// Helper: Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper: Get current user ID
function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Helper: Get current user data
function currentUser() {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([currentUserId()]);
        $user = $stmt->fetch();
    }
    return $user;
}

// Helper: Redirect
function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit;
}

// Helper: JSON response
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Helper: Require login
function requireLogin() {
    if (!isLoggedIn()) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            jsonResponse(['error' => 'Login required'], 401);
        }
        redirect('/login');
    }
}

// Helper: Sanitize output
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Helper: Time ago format
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) return $diff->y . 'y';
    if ($diff->m > 0) return $diff->m . 'mo';
    if ($diff->d >= 7) return floor($diff->d / 7) . 'w';
    if ($diff->d > 0) return $diff->d . 'd';
    if ($diff->h > 0) return $diff->h . 'h';
    if ($diff->i > 0) return $diff->i . 'm';
    return 'now';
}

// Helper: Format number (1000 -> 1K)
function formatNumber($num) {
    if ($num >= 1000000) return round($num / 1000000, 1) . 'M';
    if ($num >= 1000) return round($num / 1000, 1) . 'K';
    return $num;
}

// Helper: Generate avatar URL
function avatarUrl($avatar) {
    if ($avatar && file_exists(UPLOAD_DIR . 'avatars/' . $avatar)) {
        return UPLOAD_URL . 'avatars/' . $avatar;
    }
    return BASE_URL . '/assets/img/default-avatar.svg';
}

// Helper: Generate thumbnail URL
function thumbnailUrl($thumbnail) {
    if ($thumbnail && file_exists(UPLOAD_DIR . 'thumbnails/' . $thumbnail)) {
        return UPLOAD_URL . 'thumbnails/' . $thumbnail;
    }
    return BASE_URL . '/assets/img/default-thumb.svg';
}
