<?php
/**
 * NontonFilm — Follow API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$targetUserId = intval($data['user_id'] ?? 0);
$userId = currentUserId();

if (!$targetUserId || $targetUserId === $userId) {
    jsonResponse(['error' => 'Invalid request'], 400);
}

$db = getDB();

$stmt = $db->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
$stmt->execute([$userId, $targetUserId]);

if ($stmt->fetch()) {
    $db->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?")->execute([$userId, $targetUserId]);
    $following = false;
} else {
    $db->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)")->execute([$userId, $targetUserId]);
    $following = true;
    
    // Notification
    $db->prepare("INSERT INTO notifications (user_id, actor_id, type, reference_id, reference_type) VALUES (?, ?, 'follow', ?, 'user')")
       ->execute([$targetUserId, $userId, $userId]);
}

$count = $db->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
$count->execute([$targetUserId]);

jsonResponse(['following' => $following, 'follower_count' => $count->fetchColumn()]);
