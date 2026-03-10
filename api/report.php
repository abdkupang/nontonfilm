<?php
/**
 * NontonFilm — Report API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$reason = $data['reason'] ?? '';
$postId = intval($data['post_id'] ?? 0);
$userId = intval($data['user_id'] ?? 0);
$commentId = intval($data['comment_id'] ?? 0);
$description = trim($data['description'] ?? '');

$validReasons = ['spam', 'inappropriate', 'harassment', 'violence', 'false_info', 'other'];

if (!in_array($reason, $validReasons)) {
    jsonResponse(['error' => 'Invalid reason'], 400);
}

if (!$postId && !$userId && !$commentId) {
    jsonResponse(['error' => 'Nothing to report'], 400);
}

$db = getDB();

// Check if already reported
$stmt = $db->prepare("SELECT id FROM reports WHERE reporter_id = ? AND post_id <=> ? AND user_id <=> ? AND comment_id <=> ?");
$stmt->execute([currentUserId(), $postId ?: null, $userId ?: null, $commentId ?: null]);

if ($stmt->fetch()) {
    jsonResponse(['error' => 'Already reported']);
}

$stmt = $db->prepare("INSERT INTO reports (reporter_id, post_id, user_id, comment_id, reason, description) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute([currentUserId(), $postId ?: null, $userId ?: null, $commentId ?: null, $reason, $description]);

jsonResponse(['success' => true, 'message' => 'Report submitted. We\'ll review it soon.']);
