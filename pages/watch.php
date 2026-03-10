<?php
/**
 * NontonFilm — Watch Video
 */
requireLogin();

$postId = intval($_GET['id'] ?? 0);
if (!$postId) redirect('/');

$db = getDB();

// Get post with user info
$stmt = $db->prepare("
    SELECT p.*, u.username, u.full_name, u.avatar, u.is_verified,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
           (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
           (SELECT COUNT(*) FROM saves WHERE post_id = p.id) as save_count,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
           (SELECT COUNT(*) FROM saves WHERE post_id = p.id AND user_id = ?) as is_saved,
           (SELECT COUNT(*) FROM reposts WHERE post_id = p.id AND user_id = ?) as is_reposted,
           (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = p.user_id) as is_following
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ? AND p.is_active = 1
");
$stmt->execute([currentUserId(), currentUserId(), currentUserId(), currentUserId(), $postId]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Increment view
$db->prepare("UPDATE posts SET view_count = view_count + 1 WHERE id = ?")->execute([$postId]);

$pageTitle = ($post['caption'] ? mb_substr($post['caption'], 0, 50) . '...' : 'Video') . ' — NontonFilm';
$extraCSS = ['feed.css', 'watch.css'];
$extraJS = ['comments.js'];

include __DIR__ . '/../includes/header.php';
?>

<div class="watch-container">
    <div class="watch-main">
        <!-- Video Player -->
        <div class="watch-player">
            <video 
                src="<?= BASE_URL ?>/uploads/videos/<?= e($post['file_path']) ?>" 
                controls 
                autoplay 
                playsinline
                poster="<?= thumbnailUrl($post['thumbnail']) ?>"
                id="videoPlayer"
            ></video>
        </div>
        
        <!-- Post Info -->
        <div class="watch-info">
            <div class="watch-header">
                <a href="<?= BASE_URL ?>/@<?= e($post['username']) ?>" class="watch-user">
                    <div class="story-ring no-story" style="width:42px;height:42px;">
                        <img src="<?= avatarUrl($post['avatar']) ?>" alt="">
                    </div>
                    <div class="watch-user-info">
                        <span class="watch-username">
                            <?= e($post['username']) ?>
                            <?php if ($post['is_verified']): ?>
                                <svg class="verified-badge" viewBox="0 0 24 24" fill="var(--accent-start)" width="14" height="14"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"></path></svg>
                            <?php endif; ?>
                        </span>
                        <span class="watch-time"><?= timeAgo($post['created_at']) ?></span>
                    </div>
                </a>
                
                <?php if ($post['user_id'] != currentUserId()): ?>
                <button class="btn-follow <?= $post['is_following'] ? 'following' : '' ?>" 
                        onclick="toggleFollow(<?= $post['user_id'] ?>, this)">
                    <?= $post['is_following'] ? 'Following' : 'Follow' ?>
                </button>
                <?php endif; ?>
            </div>
            
            <?php if ($post['caption']): ?>
            <div class="watch-caption">
                <p><?= nl2br(e($post['caption'])) ?></p>
            </div>
            <?php endif; ?>
            
            <!-- Actions -->
            <div class="watch-actions">
                <div class="action-group">
                    <button class="action-btn like-btn <?= $post['is_liked'] ? 'liked' : '' ?>" 
                            onclick="toggleLike(<?= $post['id'] ?>, this)" data-post="<?= $post['id'] ?>">
                        <svg viewBox="0 0 24 24" fill="<?= $post['is_liked'] ? 'var(--color-like)' : 'none' ?>" stroke="currentColor" stroke-width="2" style="<?= $post['is_liked'] ? 'color:var(--color-like)' : '' ?>">
                            <path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path>
                        </svg>
                        <span class="like-count"><?= formatNumber($post['like_count']) ?></span>
                    </button>
                    
                    <button class="action-btn comment-btn" onclick="document.getElementById('commentInput').focus()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path>
                        </svg>
                        <span><?= formatNumber($post['comment_count']) ?></span>
                    </button>
                    
                    <button class="action-btn repost-btn <?= $post['is_reposted'] ? 'reposted' : '' ?>" 
                            onclick="toggleRepost(<?= $post['id'] ?>, this)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="17 1 21 5 17 9"></polyline>
                            <path d="M3 11V9a4 4 0 014-4h14"></path>
                            <polyline points="7 23 3 19 7 15"></polyline>
                            <path d="M21 13v2a4 4 0 01-4 4H3"></path>
                        </svg>
                        <span class="repost-count"><?= formatNumber($post['repost_count']) ?></span>
                    </button>
                    
                    <button class="action-btn" onclick="sharePost(<?= $post['id'] ?>)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                        <span>Share</span>
                    </button>
                </div>
                
                <button class="action-btn save-btn <?= $post['is_saved'] ? 'saved' : '' ?>" 
                        onclick="toggleSave(<?= $post['id'] ?>, this)">
                    <svg viewBox="0 0 24 24" fill="<?= $post['is_saved'] ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 012-2h10a2 2 0 012 2z"></path>
                    </svg>
                </button>
            </div>
            
            <div class="watch-views">
                <?= formatNumber($post['view_count']) ?> views
            </div>
        </div>
        
        <!-- Comments Section -->
        <div class="comments-section" id="commentsSection" data-post-id="<?= $post['id'] ?>">
            <h3 class="comments-title">Comments <span class="comment-total"><?= formatNumber($post['comment_count']) ?></span></h3>
            
            <div class="comment-input-box">
                <img src="<?= avatarUrl($currentUser['avatar'] ?? null) ?>" alt="" class="comment-avatar">
                <form class="comment-form" onsubmit="submitComment(event, <?= $post['id'] ?>)">
                    <input type="text" id="commentInput" placeholder="Add a comment..." autocomplete="off">
                    <button type="submit" class="comment-submit">Post</button>
                </form>
            </div>
            
            <div class="comments-list" id="commentsList">
                <!-- Comments loaded via JS -->
            </div>
        </div>
    </div>
    
    <!-- Related Videos Sidebar -->
    <div class="watch-sidebar">
        <h3 class="sidebar-title">More videos</h3>
        <div class="related-videos" id="relatedVideos">
            <?php
            $stmt = $db->prepare("
                SELECT p.*, u.username, u.avatar,
                       (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.id != ? AND p.is_active = 1
                ORDER BY p.view_count DESC
                LIMIT 10
            ");
            $stmt->execute([$postId]);
            $related = $stmt->fetchAll();
            
            foreach ($related as $vid):
            ?>
            <a href="<?= BASE_URL ?>/watch/<?= $vid['id'] ?>" class="related-item">
                <div class="related-thumb">
                    <img src="<?= thumbnailUrl($vid['thumbnail']) ?>" alt="">
                    <?php if ($vid['duration']): ?>
                    <span class="related-duration"><?= gmdate($vid['duration'] >= 3600 ? "H:i:s" : "i:s", intval($vid['duration'])) ?></span>
                    <?php endif; ?>
                </div>
                <div class="related-info">
                    <p class="related-caption"><?= e(mb_substr($vid['caption'] ?? 'Untitled', 0, 60)) ?></p>
                    <span class="related-user"><?= e($vid['username']) ?></span>
                    <span class="related-stats"><?= formatNumber($vid['view_count']) ?> views · <?= timeAgo($vid['created_at']) ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
