<?php
/**
 * NontonFilm — Profile API
 * Handles profile-related API actions (heartbeat, etc.)
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();
$userId = currentUserId();

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? '';

    switch ($action) {
        case 'heartbeat':
            // Update last seen timestamp
            $stmt = $db->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
            $stmt->execute([$userId]);
            jsonResponse(['ok' => true]);
            break;

        default:
            jsonResponse(['error' => 'Invalid action'], 400);
    }
} elseif ($method === 'GET') {
    // Get profile data by username
    $username = $_GET['username'] ?? '';
    
    if (!$username) {
        jsonResponse(['error' => 'Username required'], 400);
    }

    $stmt = $db->prepare("
        SELECT u.id, u.username, u.full_name, u.bio, u.avatar, u.website, u.is_verified, u.is_private,
               (SELECT COUNT(*) FROM posts WHERE user_id = u.id AND is_active = 1) as post_count,
               (SELECT COUNT(*) FROM follows WHERE following_id = u.id) as follower_count,
               (SELECT COUNT(*) FROM follows WHERE follower_id = u.id) as following_count
        FROM users u
        WHERE u.username = ?
    ");
    $stmt->execute([$username]);
    $profile = $stmt->fetch();

    if (!$profile) {
        jsonResponse(['error' => 'User not found'], 404);
    }

    $profile['avatar_url'] = avatarUrl($profile['avatar']);
    $profile['is_following'] = false;

    if ($userId != $profile['id']) {
        $stmt = $db->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$userId, $profile['id']]);
        $profile['is_following'] = (bool)$stmt->fetch();
    }

    jsonResponse(['profile' => $profile]);
}
