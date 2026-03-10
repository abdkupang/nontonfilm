<?php
/**
 * NontonFilm — Notifications Page
 */
requireLogin();

$pageTitle = 'Notifications — NontonFilm';
$extraCSS = ['notifications.css'];

$db = getDB();
$userId = currentUserId();

// Mark all as read
$db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$userId]);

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
    LIMIT 50
");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="notifications-page">
        <h2 class="notif-title">Notifications</h2>
        
        <div class="notif-list">
            <?php if (empty($notifications)): ?>
            <div class="empty-state" style="padding:60px 20px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48">
                    <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 01-3.46 0"></path>
                </svg>
                <h3>No notifications yet</h3>
                <p>When someone interacts with your content, you'll see it here</p>
            </div>
            <?php else: ?>
            
            <?php 
            $today = [];
            $thisWeek = [];
            $older = [];
            
            foreach ($notifications as $n) {
                $age = time() - strtotime($n['created_at']);
                if ($age < 86400) $today[] = $n;
                elseif ($age < 604800) $thisWeek[] = $n;
                else $older[] = $n;
            }
            
            $groups = [];
            if (!empty($today)) $groups['Today'] = $today;
            if (!empty($thisWeek)) $groups['This Week'] = $thisWeek;
            if (!empty($older)) $groups['Earlier'] = $older;
            
            foreach ($groups as $label => $items):
            ?>
            <div class="notif-group">
                <h3 class="notif-group-title"><?= $label ?></h3>
                <?php foreach ($items as $n): ?>
                <a href="<?= getNotifLink($n) ?>" class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>">
                    <img src="<?= avatarUrl($n['actor_avatar']) ?>" alt="" class="notif-avatar">
                    <div class="notif-content">
                        <p>
                            <strong><?= e($n['actor_username']) ?></strong>
                            <?= getNotifText($n) ?>
                        </p>
                        <span class="notif-time"><?= timeAgo($n['created_at']) ?></span>
                    </div>
                    <?php if ($n['post_thumb']): ?>
                    <img src="<?= thumbnailUrl($n['post_thumb']) ?>" class="notif-thumb" alt="">
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
            
            <?php endif; ?>
        </div>
    </div>
</div>

<?php 
function getNotifText($n) {
    switch ($n['type']) {
        case 'like': return 'liked your post.';
        case 'comment': return 'commented on your post.';
        case 'follow': return 'started following you.';
        case 'repost': return 'reposted your post.';
        case 'message': return 'sent you a message.';
        default: return 'interacted with you.';
    }
}

function getNotifLink($n) {
    $base = BASE_URL;
    switch ($n['type']) {
        case 'like':
        case 'comment':
        case 'repost':
            return $base . '/watch/' . $n['reference_id'];
        case 'follow':
            return $base . '/@' . $n['actor_username'];
        case 'message':
            return $base . '/inbox?user=' . $n['actor_id'];
        default:
            return $base . '/';
    }
}

include __DIR__ . '/../includes/footer.php'; 
?>
