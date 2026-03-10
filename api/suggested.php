<?php
/**
 * NontonFilm — Suggested Users API
 * Returns users the current user may want to follow
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$db = getDB();
$userId = currentUserId();
$limit = intval($_GET['limit'] ?? 5);

// Get users not followed, not blocked, ordered by follower count
$stmt = $db->prepare("
    SELECT u.id, u.username, u.full_name, u.avatar, u.is_verified,
           (SELECT COUNT(*) FROM follows WHERE following_id = u.id) as follower_count,
           (SELECT COUNT(*) FROM posts WHERE user_id = u.id) as post_count
    FROM users u
    WHERE u.id != ?
      AND u.id NOT IN (SELECT following_id FROM follows WHERE follower_id = ?)
      AND u.id NOT IN (SELECT blocked_id FROM blocks WHERE blocker_id = ?)
    ORDER BY follower_count DESC, u.created_at DESC
    LIMIT $limit
");
$stmt->execute([$userId, $userId, $userId]);
$users = $stmt->fetchAll();

foreach ($users as &$u) {
    $u['avatar_url'] = avatarUrl($u['avatar']);
    // Get mutual followers
    $stmt2 = $db->prepare("
        SELECT COUNT(*) FROM follows f1
        JOIN follows f2 ON f1.following_id = f2.following_id
        WHERE f1.follower_id = ? AND f2.follower_id = ? AND f1.following_id = ?
    ");
    // Actually: mutual = people I follow who also follow this user
    $stmt2 = $db->prepare("
        SELECT u2.username FROM follows f1
        JOIN follows f2 ON f1.following_id = f2.follower_id
        JOIN users u2 ON f1.following_id = u2.id
        WHERE f1.follower_id = ? AND f2.following_id = ?
        LIMIT 1
    ");
    $stmt2->execute([$userId, $u['id']]);
    $mutual = $stmt2->fetch();
    $u['mutual'] = $mutual ? 'Followed by ' . $mutual['username'] : '';
}

jsonResponse(['users' => $users]);
