<?php
/**
 * NontonFilm — Home Feed
 */
requireLogin();

$pageTitle = 'NontonFilm — Home';
$extraCSS = ['feed.css', 'stories.css'];
$extraJS = ['feed.js'];

include __DIR__ . '/../includes/header.php';
?>

<!-- Stories Bar -->
<div class="page-container">
    <div class="stories-bar" id="storiesBar">
        <!-- Add Story -->
        <div class="story-item add-story" onclick="location.href='<?= BASE_URL ?>/upload?type=story'">
            <div class="story-ring no-story">
                <img src="<?= avatarUrl($currentUser['avatar'] ?? null) ?>" alt="">
            </div>
            <div class="add-story-plus">+</div>
            <span class="story-username">Your story</span>
        </div>
        
        <?php
        // Fetch stories from followed users
        $db = getDB();
        $stmt = $db->prepare("
            SELECT u.id, u.username, u.avatar,
                   COUNT(s.id) as story_count,
                   MAX(s.created_at) as latest_story,
                   (SELECT COUNT(*) FROM story_views sv 
                    JOIN stories s2 ON sv.story_id = s2.id 
                    WHERE s2.user_id = u.id AND sv.user_id = ? AND s2.expires_at > NOW()) as viewed_count
            FROM users u
            JOIN follows f ON f.following_id = u.id
            JOIN stories s ON s.user_id = u.id AND s.expires_at > NOW()
            WHERE f.follower_id = ?
            GROUP BY u.id, u.username, u.avatar
            ORDER BY (viewed_count > 0) ASC, latest_story DESC
            LIMIT 20
        ");
        $stmt->execute([currentUserId(), currentUserId()]);
        $storyUsers = $stmt->fetchAll();
        
        foreach ($storyUsers as $su):
        ?>
        <a href="<?= BASE_URL ?>/stories/<?= e($su['username']) ?>" class="story-item">
            <div class="story-ring <?= ($su['viewed_count'] >= $su['story_count']) ? 'viewed' : '' ?>">
                <img src="<?= avatarUrl($su['avatar']) ?>" alt="<?= e($su['username']) ?>">
            </div>
            <span class="story-username"><?= e($su['username']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Feed -->
<div class="page-container">
    <!-- Suggested Users -->
    <div id="suggestedUsers"></div>
    
    <div class="feed" id="feedContainer">
        <!-- Posts will be loaded via JS -->
    </div>
    
    <div class="feed-loading" id="feedLoading">
        <!-- Skeleton loaders -->
        <?php for ($i = 0; $i < 2; $i++): ?>
        <div class="post-skeleton">
            <div class="skeleton-header">
                <div class="skeleton skeleton-circle" style="width:36px;height:36px;"></div>
                <div>
                    <div class="skeleton skeleton-text" style="width:120px;"></div>
                    <div class="skeleton skeleton-text short" style="width:80px;"></div>
                </div>
            </div>
            <div class="skeleton" style="width:100%;aspect-ratio:4/5;margin:12px 0;"></div>
            <div class="skeleton skeleton-text" style="width:60%;"></div>
        </div>
        <?php endfor; ?>
    </div>
    
    <div class="feed-empty hidden" id="feedEmpty">
        <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" width="64" height="64">
                <rect x="2" y="2" width="20" height="20" rx="5"></rect>
                <path d="M10 8l6 4-6 4V8z"></path>
            </svg>
            <h3>Welcome to NontonFilm!</h3>
            <p>Follow people to see their videos here, or upload your own!</p>
            <a href="<?= BASE_URL ?>/explore" class="btn-primary">Explore Videos</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
