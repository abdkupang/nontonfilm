<?php
/**
 * NontonFilm — Upload Handler API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$file = $_FILES['file'] ?? null;
$caption = trim($_POST['caption'] ?? '');
$type = $_POST['type'] ?? 'reel';
$musicName = trim($_POST['music_name'] ?? '') ?: null;
$musicArtist = trim($_POST['music_artist'] ?? '') ?: null;

if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(['error' => 'No file uploaded or upload error'], 400);
}

// Validate type
if (!in_array($type, ['reel', 'video', 'image'])) {
    $type = 'reel';
}

// Validate file size
$maxSize = ($type === 'image') ? MAX_IMAGE_SIZE : MAX_VIDEO_SIZE;
if ($file['size'] > $maxSize) {
    jsonResponse(['error' => 'File too large. Max: ' . ($maxSize / 1024 / 1024) . 'MB'], 400);
}

// Validate file type
$allowedVideo = ['video/mp4', 'video/quicktime', 'video/avi', 'video/webm', 'video/x-msvideo'];
$allowedImage = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$fType = $file['type'];

if ($type === 'image' && !in_array($fType, $allowedImage)) {
    jsonResponse(['error' => 'Invalid image format'], 400);
}
if (in_array($type, ['reel', 'video']) && !in_array($fType, $allowedVideo)) {
    jsonResponse(['error' => 'Invalid video format'], 400);
}

// Generate unique filename
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$filename = uniqid('nf_') . '_' . time() . '.' . $ext;

// Move file
$uploadDir = UPLOAD_DIR . 'videos/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$thumbDir = UPLOAD_DIR . 'thumbnails/';
if (!is_dir($thumbDir)) mkdir($thumbDir, 0777, true);

if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
    jsonResponse(['error' => 'Failed to save file'], 500);
}

// Generate thumbnail for images
$thumbnail = null;
if ($type === 'image') {
    // For images, use the image itself as thumbnail
    $thumbName = 'thumb_' . $filename;
    copy($uploadDir . $filename, $thumbDir . $thumbName);
    $thumbnail = $thumbName;
}

// Get video duration (basic approach using file info)
$duration = 0;

// Insert into database
$db = getDB();
$stmt = $db->prepare("INSERT INTO posts (user_id, type, caption, file_path, thumbnail, duration, music_name, music_artist) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([currentUserId(), $type, $caption, $filename, $thumbnail, $duration, $musicName, $musicArtist]);
$postId = $db->lastInsertId();

jsonResponse([
    'success' => true,
    'post_id' => $postId,
    'redirect' => BASE_URL . '/watch/' . $postId
]);
