<?php
/**
 * NontonFilm — Followers / Following List
 */
requireLogin();

$username = $_GET['username'] ?? '';
$tab = $_GET['tab'] ?? 'followers';

$db = getDB();
$stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    redirect('/');
}

if ($tab === 'following') {
    $stmt = $db->prepare("
        SELECT u.*, 
               (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following_them
        FROM follows f
        JOIN users u ON f.following_id = u.id
        WHERE f.follower_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([currentUserId(), $profileUser['id']]);
} else {
    $stmt = $db->prepare("
        SELECT u.*, 
               (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following_them
        FROM follows f
        JOIN users u ON f.follower_id = u.id
        WHERE f.following_id = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([currentUserId(), $profileUser['id']]);
}
$users = $stmt->fetchAll();

$pageTitle = ucfirst($tab) . ' — ' . e($profileUser['username']);
$extraCSS = ['profile.css'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="followers-page">
        <div class="followers-header">
            <a href="<?= BASE_URL ?>/@<?= e($profileUser['username']) ?>" class="back-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </a>
            <h2><?= e($profileUser['username']) ?></h2>
        </div>
        
        <div class="follow-tabs">
            <a href="<?= BASE_URL ?>/@<?= e($profileUser['username']) ?>/followers" 
               class="follow-tab <?= $tab === 'followers' ? 'active' : '' ?>">
                Followers
            </a>
            <a href="<?= BASE_URL ?>/@<?= e($profileUser['username']) ?>/following" 
               class="follow-tab <?= $tab === 'following' ? 'active' : '' ?>">
                Following
            </a>
        </div>
        
        <div class="follow-list">
            <?php foreach ($users as $u): ?>
            <div class="follow-item">
                <a href="<?= BASE_URL ?>/@<?= e($u['username']) ?>" class="follow-user">
                    <img src="<?= avatarUrl($u['avatar']) ?>" alt="" class="follow-avatar">
                    <div class="follow-info">
                        <span class="follow-name"><?= e($u['username']) ?></span>
                        <span class="follow-fullname"><?= e($u['full_name']) ?></span>
                    </div>
                </a>
                <?php if ($u['id'] != currentUserId()): ?>
                <button class="btn-follow <?= $u['is_following_them'] ? 'following' : '' ?>" 
                        onclick="toggleFollow(<?= $u['id'] ?>, this)">
                    <?= $u['is_following_them'] ? 'Following' : 'Follow' ?>
                </button>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($users)): ?>
            <div class="empty-state" style="padding:40px;">
                <p>No <?= $tab ?> yet</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
