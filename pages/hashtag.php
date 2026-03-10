<?php
/**
 * NontonFilm — Hashtag Page
 * Shows posts tagged with a specific hashtag
 */
requireLogin();

$tag = trim($_GET['tag'] ?? '', '#');
if (!$tag) redirect('/explore');

$db = getDB();

// Get hashtag info
$stmt = $db->prepare("SELECT * FROM hashtags WHERE name = ?");
$stmt->execute([strtolower($tag)]);
$hashtag = $stmt->fetch();

if (!$hashtag) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Get posts with this hashtag
$stmt = $db->prepare("
    SELECT p.*, u.username, u.avatar,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
    FROM posts p
    JOIN post_hashtags ph ON ph.post_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE ph.hashtag_id = ? AND p.is_active = 1
    ORDER BY p.created_at DESC
    LIMIT 60
");
$stmt->execute([$hashtag['id']]);
$posts = $stmt->fetchAll();

$pageTitle = '#' . e($tag) . ' — NontonFilm';
$extraCSS = ['explore.css', 'profile.css'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container wide">
    <div class="hashtag-header">
        <div class="hashtag-icon">
            <span>#</span>
        </div>
        <div class="hashtag-info">
            <h1>#<?= e($tag) ?></h1>
            <p class="hashtag-count"><?= formatNumber($hashtag['post_count']) ?> posts</p>
        </div>
    </div>
    
    <div class="profile-grid">
        <?php foreach ($posts as $post): ?>
        <a href="<?= BASE_URL ?>/watch/<?= $post['id'] ?>" class="grid-item">
            <?php if ($post['thumbnail']): ?>
                <img src="<?= thumbnailUrl($post['thumbnail']) ?>" alt="" loading="lazy">
            <?php else: ?>
                <div class="grid-placeholder">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="32" height="32">
                        <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                </div>
            <?php endif; ?>
            <div class="grid-overlay">
                <span class="grid-stat">
                    <svg viewBox="0 0 24 24" fill="white" width="16" height="16"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path></svg>
                    <?= formatNumber($post['like_count']) ?>
                </span>
                <span class="grid-stat">
                    <svg viewBox="0 0 24 24" fill="white" width="16" height="16">
                        <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path>
                    </svg>
                    <?= formatNumber($post['comment_count']) ?>
                </span>
            </div>
            <?php if ($post['type'] !== 'image'): ?>
            <div class="grid-reel-icon">
                <svg viewBox="0 0 24 24" fill="white" width="16" height="16"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
            </div>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>
    
    <?php if (empty($posts)): ?>
    <div class="empty-state">
        <h3>No posts yet</h3>
        <p>Be the first to use #<?= e($tag) ?></p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
