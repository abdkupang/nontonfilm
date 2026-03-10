<?php
/**
 * NontonFilm — Repost API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$postId = intval($data['post_id'] ?? 0);

if (!$postId) jsonResponse(['error' => 'Invalid post'], 400);

$db = getDB();
$userId = currentUserId();

$stmt = $db->prepare("SELECT id FROM reposts WHERE user_id = ? AND post_id = ?");
$stmt->execute([$userId, $postId]);

if ($stmt->fetch()) {
    $db->prepare("DELETE FROM reposts WHERE user_id = ? AND post_id = ?")->execute([$userId, $postId]);
    $reposted = false;
} else {
    $db->prepare("INSERT INTO reposts (user_id, post_id) VALUES (?, ?)")->execute([$userId, $postId]);
    $reposted = true;
    
    // Notify
    $stmt = $db->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $postOwner = $stmt->fetchColumn();
    if ($postOwner && $postOwner != $userId) {
        $db->prepare("INSERT INTO notifications (user_id, actor_id, type, reference_id, reference_type) VALUES (?, ?, 'repost', ?, 'post')")
           ->execute([$postOwner, $userId, $postId]);
    }
}

$count = $db->prepare("SELECT COUNT(*) FROM reposts WHERE post_id = ?");
$count->execute([$postId]);

jsonResponse(['reposted' => $reposted, 'count' => $count->fetchColumn()]);
