<?php
/**
 * NontonFilm — Search Page
 */
requireLogin();

$query = trim($_GET['q'] ?? '');

$pageTitle = 'Search — NontonFilm';
$extraCSS = ['explore.css', 'profile.css'];

$db = getDB();
$users = [];
$posts = [];

if ($query) {
    // Search users
    $stmt = $db->prepare("SELECT *, (SELECT COUNT(*) FROM follows WHERE following_id = users.id) as follower_count FROM users WHERE username LIKE ? OR full_name LIKE ? LIMIT 10");
    $stmt->execute(["%$query%", "%$query%"]);
    $users = $stmt->fetchAll();
    
    // Search posts
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.caption LIKE ? AND p.is_active = 1
        ORDER BY p.created_at DESC
        LIMIT 20
    ");
    $stmt->execute(["%$query%"]);
    $posts = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container wide">
    <div class="search-header">
        <form action="<?= BASE_URL ?>/search" method="GET" class="search-form">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" name="q" value="<?= e($query) ?>" placeholder="Search users and videos..." autofocus>
        </form>
    </div>
    
    <?php if ($query): ?>
    
    <?php if (!empty($users)): ?>
    <div class="search-section">
        <h3 class="search-section-title">People</h3>
        <div class="search-users">
            <?php foreach ($users as $u): ?>
            <a href="<?= BASE_URL ?>/@<?= e($u['username']) ?>" class="search-user-item">
                <img src="<?= avatarUrl($u['avatar']) ?>" alt="" class="follow-avatar">
                <div class="follow-info">
                    <span class="follow-name"><?= e($u['username']) ?></span>
                    <span class="follow-fullname"><?= e($u['full_name']) ?> · <?= formatNumber($u['follower_count']) ?> followers</span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($posts)): ?>
    <div class="search-section">
        <h3 class="search-section-title">Videos</h3>
        <div class="profile-grid">
            <?php foreach ($posts as $post): ?>
            <a href="<?= BASE_URL ?>/watch/<?= $post['id'] ?>" class="grid-item">
                <?php if ($post['thumbnail']): ?>
                    <img src="<?= thumbnailUrl($post['thumbnail']) ?>" alt="">
                <?php else: ?>
                    <img src="<?= BASE_URL ?>/uploads/videos/<?= e($post['file_path']) ?>" alt="">
                <?php endif; ?>
                <div class="grid-overlay">
                    <span class="grid-stat">❤️ <?= formatNumber($post['like_count']) ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (empty($users) && empty($posts)): ?>
    <div class="empty-state">
        <h3>No results</h3>
        <p>No users or videos found for "<?= e($query) ?>"</p>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <div class="empty-state">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <h3>Search NontonFilm</h3>
        <p>Find users, videos, and more</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
