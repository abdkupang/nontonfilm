<?php
/**
 * NontonFilm — Explore Page
 */
requireLogin();

$pageTitle = 'Explore — NontonFilm';
$extraCSS = ['explore.css', 'profile.css'];
$extraJS = ['explore.js'];

$db = getDB();

// Get trending posts
$stmt = $db->prepare("
    SELECT p.*, u.username, u.avatar,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.is_active = 1
    ORDER BY p.view_count DESC, p.created_at DESC
    LIMIT 30
");
$stmt->execute();
$posts = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container wide">
    <div class="explore-header">
        <h1>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                <circle cx="12" cy="12" r="10"></circle>
                <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon>
            </svg>
            Explore
        </h1>
        <a href="<?= BASE_URL ?>/search" class="explore-search-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </a>
    </div>
    
    <div class="explore-grid" id="exploreGrid">
        <?php foreach ($posts as $i => $post): ?>
        <a href="<?= BASE_URL ?>/watch/<?= $post['id'] ?>" class="grid-item <?= ($i % 10 === 0 || $i % 10 === 6) ? 'grid-large' : '' ?>">
            <?php if ($post['thumbnail']): ?>
                <img src="<?= thumbnailUrl($post['thumbnail']) ?>" alt="" loading="lazy">
            <?php else: ?>
                <img src="<?= BASE_URL ?>/uploads/videos/<?= e($post['file_path']) ?>" alt="" loading="lazy">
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
            
            <?php if ($post['type'] === 'reel'): ?>
            <div class="grid-reel-icon">
                <svg viewBox="0 0 24 24" fill="white" width="16" height="16"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
            </div>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
