<?php
/**
 * NontonFilm — Comments API
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$db = getDB();
$userId = currentUserId();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Fetch comments
    $postId = intval($_GET['post_id'] ?? 0);
    $page = intval($_GET['page'] ?? 1);
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    $stmt = $db->prepare("
        SELECT c.*, u.username, u.avatar, u.is_verified,
               (SELECT COUNT(*) FROM comment_likes WHERE comment_id = c.id) as like_count
        FROM comments c
        JOIN users u ON c.user_id = u.id
        WHERE c.post_id = ? AND c.parent_id IS NULL
        ORDER BY c.created_at DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute([$postId]);
    $comments = $stmt->fetchAll();
    
    // Get replies for each comment
    foreach ($comments as &$comment) {
        $comment['avatar_url'] = avatarUrl($comment['avatar']);
        $comment['time_ago'] = timeAgo($comment['created_at']);
        
        $rStmt = $db->prepare("
            SELECT c.*, u.username, u.avatar
            FROM comments c
            JOIN users u ON c.user_id = u.id
            WHERE c.parent_id = ?
            ORDER BY c.created_at ASC
            LIMIT 3
        ");
        $rStmt->execute([$comment['id']]);
        $comment['replies'] = $rStmt->fetchAll();
        
        foreach ($comment['replies'] as &$reply) {
            $reply['avatar_url'] = avatarUrl($reply['avatar']);
            $reply['time_ago'] = timeAgo($reply['created_at']);
        }
    }
    
    jsonResponse(['comments' => $comments]);
    
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Comment like
    if (($data['action'] ?? '') === 'like') {
        $commentId = intval($data['comment_id'] ?? 0);
        
        $stmt = $db->prepare("SELECT id FROM comment_likes WHERE user_id = ? AND comment_id = ?");
        $stmt->execute([$userId, $commentId]);
        
        if ($stmt->fetch()) {
            $db->prepare("DELETE FROM comment_likes WHERE user_id = ? AND comment_id = ?")->execute([$userId, $commentId]);
        } else {
            $db->prepare("INSERT INTO comment_likes (user_id, comment_id) VALUES (?, ?)")->execute([$userId, $commentId]);
        }
        
        $count = $db->prepare("SELECT COUNT(*) FROM comment_likes WHERE comment_id = ?");
        $count->execute([$commentId]);
        jsonResponse(['count' => $count->fetchColumn()]);
    }
    
    // Add comment
    $postId = intval($data['post_id'] ?? 0);
    $content = trim($data['content'] ?? '');
    $parentId = $data['parent_id'] ? intval($data['parent_id']) : null;
    
    if (!$postId || !$content) {
        jsonResponse(['error' => 'Invalid data'], 400);
    }
    
    $stmt = $db->prepare("INSERT INTO comments (user_id, post_id, parent_id, content) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $postId, $parentId, $content]);
    $commentId = $db->lastInsertId();
    
    // Notification
    $stmt = $db->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $postOwner = $stmt->fetchColumn();
    if ($postOwner && $postOwner != $userId) {
        $db->prepare("INSERT INTO notifications (user_id, actor_id, type, reference_id, reference_type) VALUES (?, ?, 'comment', ?, 'post')")
           ->execute([$postOwner, $userId, $postId]);
    }
    
    // Get the comment back
    $user = currentUser();
    $totalCount = $db->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
    $totalCount->execute([$postId]);
    
    jsonResponse([
        'comment' => [
            'id' => $commentId,
            'content' => $content,
            'username' => $user['username'],
            'avatar_url' => avatarUrl($user['avatar']),
            'time_ago' => 'now',
            'like_count' => 0,
            'replies' => []
        ],
        'total_count' => $totalCount->fetchColumn()
    ]);
}
