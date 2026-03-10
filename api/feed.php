<?php
/**
 * NontonFilm — Feed API
 * Returns paginated feed posts as JSON
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$page = intval($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$type = $_GET['type'] ?? 'feed'; // feed, reels, explore, user, saved

$db = getDB();
$userId = currentUserId();

switch ($type) {
    case 'reels':
        $sql = "SELECT p.*, u.username, u.full_name, u.avatar, u.is_verified,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
                       (SELECT COUNT(*) FROM saves WHERE post_id = p.id AND user_id = ?) as is_saved,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id AND user_id = ?) as is_reposted,
                       (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = p.user_id) as is_following
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.type = 'reel' AND p.is_active = 1
                ORDER BY p.created_at DESC
                LIMIT $limit OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $userId, $userId, $userId]);
        break;
    
    case 'explore':
        $sql = "SELECT p.*, u.username, u.full_name, u.avatar, u.is_verified,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
                       (SELECT COUNT(*) FROM saves WHERE post_id = p.id AND user_id = ?) as is_saved,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id AND user_id = ?) as is_reposted,
                       (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = p.user_id) as is_following
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.is_active = 1
                ORDER BY p.view_count DESC, p.created_at DESC
                LIMIT $limit OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $userId, $userId, $userId]);
        break;
    
    case 'user':
        $targetUser = intval($_GET['user_id'] ?? 0);
        $sql = "SELECT p.*, u.username, u.full_name, u.avatar, u.is_verified,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
                       (SELECT COUNT(*) FROM saves WHERE post_id = p.id AND user_id = ?) as is_saved,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id AND user_id = ?) as is_reposted,
                       (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = p.user_id) as is_following
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.user_id = ? AND p.is_active = 1
                ORDER BY p.created_at DESC
                LIMIT $limit OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $userId, $userId, $userId, $targetUser]);
        break;
    
    case 'saved':
        $sql = "SELECT p.*, u.username, u.full_name, u.avatar, u.is_verified,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                       1 as is_liked,
                       1 as is_saved,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id AND user_id = ?) as is_reposted,
                       (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = p.user_id) as is_following
                FROM saves s
                JOIN posts p ON s.post_id = p.id
                JOIN users u ON p.user_id = u.id
                WHERE s.user_id = ? AND p.is_active = 1
                ORDER BY s.created_at DESC
                LIMIT $limit OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $userId, $userId]);
        break;
    
    default: // feed - all posts, followed users prioritized first
        $sql = "SELECT p.*, u.username, u.full_name, u.avatar, u.is_verified,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                       (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
                       (SELECT COUNT(*) FROM saves WHERE post_id = p.id AND user_id = ?) as is_saved,
                       (SELECT COUNT(*) FROM reposts WHERE post_id = p.id AND user_id = ?) as is_reposted,
                       (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = p.user_id) as is_following
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.is_active = 1
                ORDER BY 
                    (p.user_id = ? OR p.user_id IN (SELECT following_id FROM follows WHERE follower_id = ?)) DESC,
                    p.created_at DESC
                LIMIT $limit OFFSET $offset";
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId]);
}

$posts = $stmt->fetchAll();

// Add URLs
foreach ($posts as &$post) {
    $post['file_url'] = BASE_URL . '/uploads/videos/' . $post['file_path'];
    $post['thumb_url'] = thumbnailUrl($post['thumbnail']);
    $post['avatar_url'] = avatarUrl($post['avatar']);
    $post['profile_url'] = BASE_URL . '/@' . $post['username'];
    $post['watch_url'] = BASE_URL . '/watch/' . $post['id'];
    $post['time_ago'] = timeAgo($post['created_at']);
}

jsonResponse([
    'posts' => $posts,
    'page' => $page,
    'has_more' => count($posts) === $limit
]);
