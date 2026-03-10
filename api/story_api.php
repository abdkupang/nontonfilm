<?php
/**
 * NontonFilm — Story API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();
$userId = currentUserId();

if ($method === 'POST') {
    // Upload story
    $file = $_FILES['file'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['error' => 'No file'], 400);
    }
    
    $type = str_starts_with($file['type'], 'video/') ? 'video' : 'image';
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'story_' . uniqid() . '.' . $ext;
    
    $dir = UPLOAD_DIR . 'stories/';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    move_uploaded_file($file['tmp_name'], $dir . $filename);
    
    $textOverlay = $_POST['text'] ?? null;
    $bgColor = $_POST['bg_color'] ?? null;
    
    $stmt = $db->prepare("INSERT INTO stories (user_id, file_path, type, text_overlay, bg_color) VALUES (?,?,?,?,?)");
    $stmt->execute([$userId, $filename, $type, $textOverlay, $bgColor]);
    
    jsonResponse(['success' => true, 'id' => $db->lastInsertId()]);
    
} elseif ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    if ($action === 'view') {
        $storyId = intval($_GET['story_id'] ?? 0);
        $db->prepare("INSERT IGNORE INTO story_views (story_id, user_id) VALUES (?,?)")->execute([$storyId, $userId]);
        $db->prepare("UPDATE stories SET view_count = view_count + 1 WHERE id = ?")->execute([$storyId]);
        jsonResponse(['success' => true]);
    }
}
