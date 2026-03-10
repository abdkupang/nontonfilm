<?php
/**
 * NontonFilm — Save (Bookmark) API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$postId = intval($data['post_id'] ?? 0);

if (!$postId) jsonResponse(['error' => 'Invalid post'], 400);

$db = getDB();
$userId = currentUserId();

$stmt = $db->prepare("SELECT id FROM saves WHERE user_id = ? AND post_id = ?");
$stmt->execute([$userId, $postId]);

if ($stmt->fetch()) {
    $db->prepare("DELETE FROM saves WHERE user_id = ? AND post_id = ?")->execute([$userId, $postId]);
    $saved = false;
} else {
    $db->prepare("INSERT INTO saves (user_id, post_id) VALUES (?, ?)")->execute([$userId, $postId]);
    $saved = true;
}

jsonResponse(['saved' => $saved]);
