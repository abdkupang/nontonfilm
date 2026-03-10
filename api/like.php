<?php
/**
 * NontonFilm — Like API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$postId = intval($data['post_id'] ?? 0);

if (!$postId) jsonResponse(['error' => 'Invalid post'], 400);

$db = getDB();
$userId = currentUserId();

// Check if already liked
$stmt = $db->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
$stmt->execute([$userId, $postId]);
$existing = $stmt->fetch();

if ($existing) {
    $db->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?")->execute([$userId, $postId]);
    $liked = false;
} else {
    $db->prepare("INSERT INTO likes (user_id, post_id) VALUES (?, ?)")->execute([$userId, $postId]);
    $liked = true;
    
    // Create notification
    $stmt = $db->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $postOwner = $stmt->fetchColumn();
    if ($postOwner && $postOwner != $userId) {
        $db->prepare("INSERT INTO notifications (user_id, actor_id, type, reference_id, reference_type) VALUES (?, ?, 'like', ?, 'post')")
           ->execute([$postOwner, $userId, $postId]);
    }
}

$count = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
$count->execute([$postId]);

jsonResponse(['liked' => $liked, 'count' => $count->fetchColumn()]);
