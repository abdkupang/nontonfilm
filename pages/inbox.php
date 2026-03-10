<?php
/**
 * NontonFilm — Inbox / Messages
 */
requireLogin();

$db = getDB();
$userId = currentUserId();

// Check if specific conversation
$chatUser = isset($_GET['user']) ? intval($_GET['user']) : null;

$pageTitle = 'Inbox — NontonFilm';
$extraCSS = ['chat.css'];
$extraJS = ['chat.js'];

// Get conversation list — use subquery for latest message per partner
$stmt = $db->prepare("
    SELECT m.id, 
           CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END as partner_id,
           m.content as last_message,
           m.created_at as last_time,
           m.is_read,
           m.sender_id
    FROM messages m
    INNER JOIN (
        SELECT MAX(id) as max_id
        FROM (
            SELECT id, 
                   CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as partner
            FROM messages 
            WHERE sender_id = ? OR receiver_id = ?
        ) sub
        GROUP BY partner
    ) latest ON m.id = latest.max_id
    ORDER BY m.created_at DESC
");
$stmt->execute([$userId, $userId, $userId, $userId]);
$conversations = [];

foreach ($stmt->fetchAll() as $conv) {
    $uStmt = $db->prepare("SELECT id, username, full_name, avatar, is_verified FROM users WHERE id = ?");
    $uStmt->execute([$conv['partner_id']]);
    $partner = $uStmt->fetch();
    if ($partner) {
        $conversations[] = array_merge($conv, [
            'partner' => $partner,
            'avatar_url' => avatarUrl($partner['avatar']),
            'time_ago' => timeAgo($conv['last_time']),
            'is_unread' => !$conv['is_read'] && $conv['sender_id'] != $userId
        ]);
    }
}

// Get chat partner info if in conversation
$chatPartner = null;
if ($chatUser) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$chatUser]);
    $chatPartner = $stmt->fetch();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="inbox-page">
    <!-- Conversations List -->
    <div class="inbox-sidebar <?= $chatUser ? 'hidden-mobile' : '' ?>" id="inboxSidebar">
        <div class="inbox-header">
            <h2><?= e(currentUser()['username']) ?></h2>
            <button class="btn-icon" onclick="showNewMessage()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22">
                    <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"></path>
                </svg>
            </button>
        </div>
        
        <div class="inbox-list" id="inboxList">
            <?php foreach ($conversations as $conv): ?>
            <a href="<?= BASE_URL ?>/inbox?user=<?= $conv['partner']['id'] ?>" 
               class="inbox-item <?= $conv['is_unread'] ? 'unread' : '' ?> <?= $chatUser == $conv['partner']['id'] ? 'active' : '' ?>">
                <img src="<?= $conv['avatar_url'] ?>" alt="" class="inbox-avatar">
                <div class="inbox-info">
                    <span class="inbox-name"><?= e($conv['partner']['username']) ?></span>
                    <span class="inbox-preview"><?= e(substr($conv['last_message'], 0, 40)) ?><?= strlen($conv['last_message']) > 40 ? '...' : '' ?> · <?= $conv['time_ago'] ?></span>
                </div>
                <?php if ($conv['is_unread']): ?>
                <div class="inbox-unread-dot"></div>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
            
            <?php if (empty($conversations)): ?>
            <div class="empty-state" style="padding:40px;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48">
                    <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"></path>
                </svg>
                <h3>Your messages</h3>
                <p>Send private messages to friends</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Chat Area -->
    <div class="chat-area <?= !$chatUser ? 'hidden-mobile' : '' ?>" id="chatArea">
        <?php if ($chatPartner): ?>
        <div class="chat-header">
            <a href="<?= BASE_URL ?>/inbox" class="back-btn mobile-only">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </a>
            <a href="<?= BASE_URL ?>/@<?= e($chatPartner['username']) ?>" class="chat-partner">
                <img src="<?= avatarUrl($chatPartner['avatar']) ?>" alt="">
                <div>
                    <span class="chat-partner-name"><?= e($chatPartner['username']) ?></span>
                </div>
            </a>
        </div>
        
        <div class="chat-messages" id="chatMessages" data-partner="<?= $chatPartner['id'] ?>">
            <!-- Loaded via JS -->
        </div>
        
        <div class="chat-input-area">
            <form onsubmit="sendMessage(event)" class="chat-form">
                <input type="text" id="messageInput" placeholder="Message..." autocomplete="off" maxlength="1000">
                <button type="submit" class="chat-send-btn" id="chatSendBtn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                </button>
            </form>
        </div>
        <?php else: ?>
        <div class="chat-placeholder">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="64" height="64">
                <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"></path>
            </svg>
            <h3>Your messages</h3>
            <p>Select a conversation to start chatting</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
