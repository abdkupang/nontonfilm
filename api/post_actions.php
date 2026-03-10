<?php
/**
 * NontonFilm — Post Actions API (edit, delete)
 */
require_once __DIR__ . '/../config.php';
requireLogin();

$data = json_decode(file_get_contents('php://input'), true);
$postId = intval($data['post_id'] ?? 0);
$action = $data['action'] ?? '';
$userId = currentUserId();

if (!$postId) jsonResponse(['error' => 'Invalid post'], 400);

$db = getDB();

// Verify ownership
$stmt = $db->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
$stmt->execute([$postId, $userId]);
$post = $stmt->fetch();

if (!$post) jsonResponse(['error' => 'Post not found or not authorized'], 403);

switch ($action) {
    case 'delete':
        // Delete files
        $videoPath = UPLOAD_DIR . 'videos/' . $post['file_path'];
        $thumbPath = UPLOAD_DIR . 'thumbnails/' . $post['thumbnail'];
        if (file_exists($videoPath)) unlink($videoPath);
        if (file_exists($thumbPath)) unlink($thumbPath);
        
        $db->prepare("DELETE FROM posts WHERE id = ?")->execute([$postId]);
        jsonResponse(['success' => true, 'message' => 'Post deleted']);
        break;
        
    case 'edit':
        $caption = trim($data['caption'] ?? '');
        $location = trim($data['location'] ?? '');
        
        $db->prepare("UPDATE posts SET caption = ?, location = ? WHERE id = ?")->execute([$caption, $location ?: null, $postId]);
        
        // Update hashtags
        $db->prepare("DELETE ph FROM post_hashtags ph JOIN hashtags h ON ph.hashtag_id = h.id WHERE ph.post_id = ?")->execute([$postId]);
        
        preg_match_all('/#(\w+)/', $caption, $matches);
        foreach ($matches[1] as $tag) {
            $tagName = strtolower($tag);
            $db->prepare("INSERT IGNORE INTO hashtags (name) VALUES (?)")->execute([$tagName]);
            $ht = $db->prepare("SELECT id FROM hashtags WHERE name = ?");
            $ht->execute([$tagName]);
            $htId = $ht->fetchColumn();
            if ($htId) {
                $db->prepare("INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)")->execute([$postId, $htId]);
            }
        }
        
        // Update hashtag counts
        $db->exec("UPDATE hashtags SET post_count = (SELECT COUNT(*) FROM post_hashtags WHERE hashtag_id = hashtags.id)");
        
        jsonResponse(['success' => true, 'message' => 'Post updated']);
        break;
        
    case 'toggle_comments':
        // Future: disable comments on a post
        jsonResponse(['success' => true]);
        break;
        
    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}
