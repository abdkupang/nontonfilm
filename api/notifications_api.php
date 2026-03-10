<?php
/**
 * NontonFilm — Notifications API
 * Provides notifications data via AJAX and manages read status
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();
$userId = currentUserId();

if ($method === 'GET') {
    $page = max(intval($_GET['page'] ?? 1), 1);
    $limit = 20;
    $offset = ($page - 1) * $limit;

    // Fetch notifications
    $stmt = $db->prepare("
        SELECT n.*, 
               u.username as actor_username, u.avatar as actor_avatar, u.full_name as actor_name,
               p.caption as post_caption, p.thumbnail as post_thumb
        FROM notifications n
        LEFT JOIN users u ON n.actor_id = u.id
        LEFT JOIN posts p ON n.reference_type = 'post' AND n.reference_id = p.id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute([$userId]);
    $notifications = $stmt->fetchAll();

    foreach ($notifications as &$n) {
        $n['actor_avatar_url'] = avatarUrl($n['actor_avatar']);
        $n['post_thumb_url'] = $n['post_thumb'] ? thumbnailUrl($n['post_thumb']) : null;
        $n['time_ago'] = timeAgo($n['created_at']);
        $n['text'] = getNotificationText($n['type']);
    }

    // Unread count
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $unreadCount = $stmt->fetchColumn();

    jsonResponse([
        'notifications' => $notifications,
        'unread_count' => (int)$unreadCount,
        'has_more' => count($notifications) === $limit
    ]);

} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? 'mark_read';

    switch ($action) {
        case 'mark_read':
            // Mark all notifications as read
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
            $stmt->execute([$userId]);
            jsonResponse(['success' => true]);
            break;

        case 'mark_one_read':
            $notifId = intval($data['notification_id'] ?? 0);
            if ($notifId) {
                $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
                $stmt->execute([$notifId, $userId]);
            }
            jsonResponse(['success' => true]);
            break;

        case 'count':
            $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$userId]);
            jsonResponse(['unread_count' => (int)$stmt->fetchColumn()]);
            break;

        default:
            jsonResponse(['error' => 'Invalid action'], 400);
    }
}

function getNotificationText($type) {
    switch ($type) {
        case 'like': return 'liked your post.';
        case 'comment': return 'commented on your post.';
        case 'follow': return 'started following you.';
        case 'repost': return 'reposted your post.';
        case 'mention': return 'mentioned you.';
        case 'message': return 'sent you a message.';
        default: return 'interacted with you.';
    }
}
