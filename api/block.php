<?php
/**
 * NontonFilm — Block API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$targetId = intval($data['user_id'] ?? 0);
$userId = currentUserId();

if (!$targetId || $targetId === $userId) {
    jsonResponse(['error' => 'Invalid user'], 400);
}

$db = getDB();

$stmt = $db->prepare("SELECT id FROM blocks WHERE blocker_id = ? AND blocked_id = ?");
$stmt->execute([$userId, $targetId]);
$existing = $stmt->fetch();

if ($existing) {
    // Unblock
    $db->prepare("DELETE FROM blocks WHERE blocker_id = ? AND blocked_id = ?")->execute([$userId, $targetId]);
    jsonResponse(['blocked' => false, 'message' => 'User unblocked']);
} else {
    // Block + also unfollow both ways
    $db->prepare("INSERT INTO blocks (blocker_id, blocked_id) VALUES (?, ?)")->execute([$userId, $targetId]);
    $db->prepare("DELETE FROM follows WHERE (follower_id = ? AND following_id = ?) OR (follower_id = ? AND following_id = ?)")
       ->execute([$userId, $targetId, $targetId, $userId]);
    jsonResponse(['blocked' => true, 'message' => 'User blocked']);
}
