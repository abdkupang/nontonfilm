<?php
/**
 * NontonFilm — Search API
 * Provides search results for users and posts via AJAX
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$db = getDB();
$userId = currentUserId();
$query = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'all'; // all, users, posts
$limit = min(intval($_GET['limit'] ?? 20), 50);
$offset = max(intval($_GET['offset'] ?? 0), 0);

if (!$query) {
    // Return trending hashtags when no query
    $stmt = $db->prepare("SELECT name, post_count FROM hashtags ORDER BY post_count DESC LIMIT 10");
    $stmt->execute();
    $tags = $stmt->fetchAll();
    jsonResponse(['trending' => $tags]);
}

$results = ['users' => [], 'posts' => []];

// Search users
if ($type === 'all' || $type === 'users') {
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.full_name, u.avatar, u.is_verified,
               (SELECT COUNT(*) FROM follows WHERE following_id = u.id) as follower_count,
               (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following
        FROM users u
        WHERE u.username LIKE ? OR u.full_name LIKE ?
        ORDER BY 
            CASE WHEN u.username = ? THEN 0
                 WHEN u.username LIKE ? THEN 1
                 ELSE 2 END,
            follower_count DESC
        LIMIT ? OFFSET ?
    ");
    $searchTerm = "%$query%";
    $exactStart = "$query%";
    $stmt->execute([$userId, $searchTerm, $searchTerm, $query, $exactStart, $limit, $offset]);
    $users = $stmt->fetchAll();

    foreach ($users as &$u) {
        $u['avatar_url'] = avatarUrl($u['avatar']);
        $u['is_following'] = (bool)$u['is_following'];
    }
    $results['users'] = $users;
}

// Search posts
if ($type === 'all' || $type === 'posts') {
    $stmt = $db->prepare("
        SELECT p.id, p.type, p.caption, p.thumbnail, p.view_count, p.created_at,
               u.username, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.caption LIKE ? AND p.is_active = 1
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(["%$query%", $limit, $offset]);
    $posts = $stmt->fetchAll();

    foreach ($posts as &$post) {
        $post['thumbnail_url'] = thumbnailUrl($post['thumbnail']);
        $post['avatar_url'] = avatarUrl($post['avatar']);
    }
    $results['posts'] = $posts;
}

jsonResponse($results);
