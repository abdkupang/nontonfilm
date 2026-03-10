<?php
/**
 * NontonFilm — Chat API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();
$userId = currentUserId();

if ($method === 'GET') {
    $partnerId = intval($_GET['partner_id'] ?? 0);
    $page = intval($_GET['page'] ?? 1);
    $limit = 30;
    $offset = ($page - 1) * $limit;
    
    // Mark messages as read
    $db->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$partnerId, $userId]);
    
    $stmt = $db->prepare("
        SELECT m.*, u.username, u.avatar
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute([$userId, $partnerId, $partnerId, $userId]);
    $messages = array_reverse($stmt->fetchAll());
    
    foreach ($messages as &$msg) {
        $msg['avatar_url'] = avatarUrl($msg['avatar']);
        $msg['is_own'] = $msg['sender_id'] == $userId;
        $msg['time_ago'] = timeAgo($msg['created_at']);
    }
    
    jsonResponse(['messages' => $messages]);
    
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $receiverId = intval($data['receiver_id'] ?? 0);
    $content = trim($data['content'] ?? '');
    
    if (!$receiverId || !$content) {
        jsonResponse(['error' => 'Invalid data'], 400);
    }
    
    $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $receiverId, $content]);
    
    // Notification
    $db->prepare("INSERT INTO notifications (user_id, actor_id, type, reference_id, reference_type) VALUES (?, ?, 'message', ?, 'user')")
       ->execute([$receiverId, $userId, $userId]);
    
    $user = currentUser();
    jsonResponse([
        'message' => [
            'id' => $db->lastInsertId(),
            'content' => $content,
            'is_own' => true,
            'time_ago' => 'now',
            'username' => $user['username'],
            'avatar_url' => avatarUrl($user['avatar'])
        ]
    ]);
}
