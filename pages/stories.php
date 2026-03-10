<?php
/**
 * NontonFilm — Stories Viewer
 */
requireLogin();

$username = $_GET['username'] ?? '';
$db = getDB();

$pageTitle = 'Stories — NontonFilm';
$extraCSS = ['stories.css'];
$extraJS = ['stories.js'];

// Get story user(s)
if ($username) {
    $stmt = $db->prepare("SELECT u.id, u.username, u.avatar FROM users u WHERE u.username = ?");
    $stmt->execute([$username]);
    $storyUser = $stmt->fetch();
    $userIds = $storyUser ? [$storyUser['id']] : [];
} else {
    // Get all followed users with stories
    $stmt = $db->prepare("
        SELECT DISTINCT u.id FROM users u
        JOIN follows f ON f.following_id = u.id AND f.follower_id = ?
        JOIN stories s ON s.user_id = u.id AND s.expires_at > NOW()
        ORDER BY (SELECT MAX(s2.created_at) FROM stories s2 WHERE s2.user_id = u.id AND s2.expires_at > NOW()) DESC
    ");
    $stmt->execute([currentUserId()]);
    $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    // Also include own stories
    array_unshift($userIds, currentUserId());
}

// Get all stories data
$storiesData = [];
foreach ($userIds as $uid) {
    $stmt = $db->prepare("SELECT s.*, u.username, u.avatar FROM stories s JOIN users u ON s.user_id = u.id WHERE s.user_id = ? AND s.expires_at > NOW() ORDER BY s.created_at ASC");
    $stmt->execute([$uid]);
    $items = $stmt->fetchAll();
    if (!empty($items)) {
        $storiesData[] = [
            'user' => ['id' => $uid, 'username' => $items[0]['username'], 'avatar' => avatarUrl($items[0]['avatar'])],
            'stories' => array_map(function($s) {
                return [
                    'id' => $s['id'],
                    'file_url' => BASE_URL . '/uploads/stories/' . $s['file_path'],
                    'type' => $s['type'],
                    'text_overlay' => $s['text_overlay'],
                    'time_ago' => timeAgo($s['created_at']),
                    'bg_color' => $s['bg_color']
                ];
            }, $items)
        ];
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="stories-viewer" id="storiesViewer">
    <button class="story-close" onclick="location.href='<?= BASE_URL ?>/'">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="28" height="28">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
    </button>
    
    <button class="story-nav story-prev" id="storyPrev">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
    </button>
    
    <div class="story-screen" id="storyScreen">
        <!-- Rendered by JS -->
    </div>
    
    <button class="story-nav story-next" id="storyNext">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
    </button>
</div>

<script>
    const STORIES_DATA = <?= json_encode($storiesData) ?>;
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
