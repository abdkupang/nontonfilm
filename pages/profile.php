<?php
/**
 * NontonFilm — User Profile Page
 */
requireLogin();

$username = $_GET['username'] ?? '';
if (!$username) redirect('/');

$db = getDB();

// Get user
$stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$isOwn = ($profileUser['id'] == currentUserId());

// Stats
$stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ? AND is_active = 1");
$stmt->execute([$profileUser['id']]);
$postCount = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
$stmt->execute([$profileUser['id']]);
$followerCount = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
$stmt->execute([$profileUser['id']]);
$followingCount = $stmt->fetchColumn();

// Check if following
$isFollowing = false;
if (!$isOwn) {
    $stmt = $db->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([currentUserId(), $profileUser['id']]);
    $isFollowing = (bool)$stmt->fetch();
}

// Get posts
$tab = $_GET['tab'] ?? 'posts';

$pageTitle = e($profileUser['username']) . ' — NontonFilm';
$extraCSS = ['profile.css', 'feed.css'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container wide">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-avatar-section">
            <div class="profile-avatar-wrapper">
                <?php
                // Check if user has active stories
                $stmt = $db->prepare("SELECT COUNT(*) FROM stories WHERE user_id = ? AND expires_at > NOW()");
                $stmt->execute([$profileUser['id']]);
                $hasStory = $stmt->fetchColumn() > 0;
                ?>
                <?php if ($isOwn): ?>
                <a href="<?= BASE_URL ?>/upload-story" class="profile-avatar-link" title="Add story">
                    <div class="story-ring xl <?= $hasStory ? '' : 'no-story' ?>">
                        <img src="<?= avatarUrl($profileUser['avatar']) ?>" alt="<?= e($profileUser['username']) ?>">
                    </div>
                    <div class="profile-add-story-badge">+</div>
                </a>
                <?php elseif ($hasStory): ?>
                <a href="<?= BASE_URL ?>/stories/<?= e($profileUser['username']) ?>" class="profile-avatar-link">
                    <div class="story-ring xl">
                        <img src="<?= avatarUrl($profileUser['avatar']) ?>" alt="<?= e($profileUser['username']) ?>">
                    </div>
                </a>
                <?php else: ?>
                <div class="story-ring xl no-story">
                    <img src="<?= avatarUrl($profileUser['avatar']) ?>" alt="<?= e($profileUser['username']) ?>">
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="profile-info">
            <div class="profile-top">
                <h1 class="profile-username">
                    <?= e($profileUser['username']) ?>
                    <?php if ($profileUser['is_verified']): ?>
                        <svg class="verified-badge" viewBox="0 0 24 24" fill="var(--accent-start)" width="18" height="18"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"></path></svg>
                    <?php endif; ?>
                </h1>
                
                <div class="profile-buttons">
                    <?php if ($isOwn): ?>
                        <a href="<?= BASE_URL ?>/edit-profile" class="btn-secondary">Edit profile</a>
                    <?php else: ?>
                        <button class="btn-follow <?= $isFollowing ? 'following' : '' ?>" 
                                onclick="toggleFollow(<?= $profileUser['id'] ?>, this)">
                            <?= $isFollowing ? 'Following' : 'Follow' ?>
                        </button>
                        <a href="<?= BASE_URL ?>/inbox?user=<?= $profileUser['id'] ?>" class="btn-secondary">Message</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="profile-stats">
                <div class="stat">
                    <span class="stat-count"><?= formatNumber($postCount) ?></span>
                    <span class="stat-label">posts</span>
                </div>
                <a href="<?= BASE_URL ?>/@<?= e($profileUser['username']) ?>/followers" class="stat">
                    <span class="stat-count"><?= formatNumber($followerCount) ?></span>
                    <span class="stat-label">followers</span>
                </a>
                <a href="<?= BASE_URL ?>/@<?= e($profileUser['username']) ?>/following" class="stat">
                    <span class="stat-count"><?= formatNumber($followingCount) ?></span>
                    <span class="stat-label">following</span>
                </a>
            </div>
            
            <div class="profile-bio">
                <?php if ($profileUser['full_name']): ?>
                    <div class="bio-name"><?= e($profileUser['full_name']) ?></div>
                <?php endif; ?>
                <?php if ($profileUser['bio']): ?>
                    <p class="bio-text"><?= nl2br(e($profileUser['bio'])) ?></p>
                <?php endif; ?>
                <?php if ($profileUser['website']): ?>
                    <a href="<?= e($profileUser['website']) ?>" class="bio-link" target="_blank" rel="nofollow">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
                            <path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"></path>
                            <path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"></path>
                        </svg>
                        <?= e(parse_url($profileUser['website'], PHP_URL_HOST) ?? $profileUser['website']) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Profile Tabs -->
    <div class="profile-tabs">
        <a href="<?= BASE_URL ?>/@<?= e($profileUser['username']) ?>" class="profile-tab <?= $tab === 'posts' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
            </svg>
            POSTS
        </a>
        <a href="<?= BASE_URL ?>/@<?= e($profileUser['username']) ?>?tab=reels" class="profile-tab <?= $tab === 'reels' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <rect x="2" y="2" width="20" height="20" rx="5"></rect>
                <path d="M10 8l6 4-6 4V8z"></path>
            </svg>
            REELS
        </a>
        <?php if ($isOwn): ?>
        <a href="<?= BASE_URL ?>/@<?= e($profileUser['username']) ?>?tab=saved" class="profile-tab <?= $tab === 'saved' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <path d="M19 21l-7-5-7 5V5a2 2 0 012-2h10a2 2 0 012 2z"></path>
            </svg>
            SAVED
        </a>
        <?php endif; ?>
    </div>
    
    <!-- Posts Grid -->
    <div class="profile-grid" id="profileGrid">
        <?php
        if ($tab === 'saved') {
            $stmt = $db->prepare("
                SELECT p.*, u.username FROM saves s
                JOIN posts p ON s.post_id = p.id
                JOIN users u ON p.user_id = u.id
                WHERE s.user_id = ? AND p.is_active = 1
                ORDER BY s.created_at DESC LIMIT 30
            ");
            $stmt->execute([$profileUser['id']]);
        } elseif ($tab === 'reels') {
            $stmt = $db->prepare("
                SELECT p.*, u.username FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.user_id = ? AND p.type = 'reel' AND p.is_active = 1
                ORDER BY p.created_at DESC LIMIT 30
            ");
            $stmt->execute([$profileUser['id']]);
        } else {
            $stmt = $db->prepare("
                SELECT p.*, u.username FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.user_id = ? AND p.is_active = 1
                ORDER BY p.created_at DESC LIMIT 30
            ");
            $stmt->execute([$profileUser['id']]);
        }
        $posts = $stmt->fetchAll();
        
        if (empty($posts)):
        ?>
        <div class="profile-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48">
                <rect x="2" y="2" width="20" height="20" rx="5"></rect>
                <path d="M10 8l6 4-6 4V8z"></path>
            </svg>
            <h3><?= $isOwn ? 'Share your first video' : 'No posts yet' ?></h3>
            <?php if ($isOwn): ?>
                <a href="<?= BASE_URL ?>/upload" class="btn-primary">Upload</a>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <?php foreach ($posts as $post): ?>
        <a href="<?= BASE_URL ?>/watch/<?= $post['id'] ?>" class="grid-item">
            <?php if ($post['type'] === 'reel' || $post['type'] === 'video'): ?>
                <img src="<?= thumbnailUrl($post['thumbnail']) ?>" alt="">
                <div class="grid-overlay">
                    <span class="grid-stat">
                        <svg viewBox="0 0 24 24" fill="white" width="16" height="16"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path></svg>
                        <?php
                        $lc = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
                        $lc->execute([$post['id']]);
                        echo formatNumber($lc->fetchColumn());
                        ?>
                    </span>
                    <span class="grid-stat">
                        <svg viewBox="0 0 24 24" fill="white" width="16" height="16">
                            <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path>
                        </svg>
                        <?php
                        $cc = $db->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
                        $cc->execute([$post['id']]);
                        echo formatNumber($cc->fetchColumn());
                        ?>
                    </span>
                </div>
                <?php if ($post['type'] === 'reel'): ?>
                <div class="grid-reel-icon">
                    <svg viewBox="0 0 24 24" fill="white" width="16" height="16"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <img src="<?= BASE_URL ?>/uploads/videos/<?= e($post['file_path']) ?>" alt="">
                <div class="grid-overlay">
                    <span class="grid-stat">❤️ <?php
                        $lc = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?"); $lc->execute([$post['id']]);
                        echo formatNumber($lc->fetchColumn());
                    ?></span>
                </div>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
