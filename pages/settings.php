<?php
/**
 * NontonFilm — Settings Page
 */
requireLogin();

$db = getDB();
$user = currentUser();
$userId = currentUserId();

// Get current settings
$stmt = $db->prepare("SELECT * FROM user_settings WHERE user_id = ?");
$stmt->execute([$userId]);
$settings = $stmt->fetch();

if (!$settings) {
    $db->prepare("INSERT INTO user_settings (user_id) VALUES (?)")->execute([$userId]);
    $settings = ['theme' => 'dark', 'language' => 'en', 'notifications_enabled' => 1, 'dm_privacy' => 'everyone', 'activity_status' => 1, 'show_read_receipts' => 1, 'private_likes' => 0];
}

$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_settings') {
        $theme = in_array($_POST['theme'] ?? '', ['dark', 'light', 'auto']) ? $_POST['theme'] : 'dark';
        $notifs = isset($_POST['notifications_enabled']) ? 1 : 0;
        $dmPrivacy = in_array($_POST['dm_privacy'] ?? '', ['everyone', 'followers', 'none']) ? $_POST['dm_privacy'] : 'everyone';
        $activity = isset($_POST['activity_status']) ? 1 : 0;
        $readReceipts = isset($_POST['show_read_receipts']) ? 1 : 0;
        $privateLikes = isset($_POST['private_likes']) ? 1 : 0;
        $privateAccount = isset($_POST['is_private']) ? 1 : 0;
        
        $db->prepare("UPDATE user_settings SET theme = ?, notifications_enabled = ?, dm_privacy = ?, activity_status = ?, show_read_receipts = ?, private_likes = ? WHERE user_id = ?")
           ->execute([$theme, $notifs, $dmPrivacy, $activity, $readReceipts, $privateLikes, $userId]);
        
        $db->prepare("UPDATE users SET is_private = ? WHERE id = ?")->execute([$privateAccount, $userId]);
        
        $success = 'Settings saved successfully!';
        
        // Refresh settings
        $stmt = $db->prepare("SELECT * FROM user_settings WHERE user_id = ?");
        $stmt->execute([$userId]);
        $settings = $stmt->fetch();
        
        // Refresh user
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
    }
    
    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (!password_verify($current, $user['password_hash'])) {
            $success = '❌ Current password is incorrect';
        } elseif (strlen($new) < 6) {
            $success = '❌ New password must be at least 6 characters';
        } elseif ($new !== $confirm) {
            $success = '❌ Passwords do not match';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $userId]);
            $success = '✅ Password changed successfully!';
        }
    }
}

$pageTitle = 'Settings — NontonFilm';
$extraCSS = ['settings.css'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="settings-page">
        <h2 class="settings-title">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"></path>
            </svg>
            Settings
        </h2>
        
        <?php if ($success): ?>
        <div class="settings-alert <?= strpos($success, '❌') !== false ? 'error' : 'success' ?>">
            <?= e($success) ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="settings-form">
            <input type="hidden" name="action" value="save_settings">
            
            <!-- Appearance -->
            <div class="settings-section">
                <h3 class="section-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                    Appearance
                </h3>
                <div class="settings-row">
                    <label>Theme</label>
                    <div class="theme-selector">
                        <label class="theme-option">
                            <input type="radio" name="theme" value="dark" <?= $settings['theme'] === 'dark' ? 'checked' : '' ?>>
                            <span class="theme-preview dark-preview">
                                <span class="theme-dot"></span>
                                Dark
                            </span>
                        </label>
                        <label class="theme-option">
                            <input type="radio" name="theme" value="light" <?= $settings['theme'] === 'light' ? 'checked' : '' ?>>
                            <span class="theme-preview light-preview">
                                <span class="theme-dot"></span>
                                Light
                            </span>
                        </label>
                        <label class="theme-option">
                            <input type="radio" name="theme" value="auto" <?= $settings['theme'] === 'auto' ? 'checked' : '' ?>>
                            <span class="theme-preview auto-preview">
                                <span class="theme-dot"></span>
                                Auto
                            </span>
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- Privacy -->
            <div class="settings-section">
                <h3 class="section-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0110 0v4"></path>
                    </svg>
                    Privacy
                </h3>
                <div class="settings-row toggle-row">
                    <div>
                        <label>Private Account</label>
                        <p class="setting-desc">Only followers can see your posts</p>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" name="is_private" <?= $user['is_private'] ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <div class="settings-row toggle-row">
                    <div>
                        <label>Hide Like Counts</label>
                        <p class="setting-desc">Others won't see how many likes your posts get</p>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" name="private_likes" <?= $settings['private_likes'] ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <div class="settings-row toggle-row">
                    <div>
                        <label>Activity Status</label>
                        <p class="setting-desc">Show when you're active</p>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" name="activity_status" <?= $settings['activity_status'] ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            
            <!-- Messaging -->
            <div class="settings-section">
                <h3 class="section-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"></path>
                    </svg>
                    Messaging
                </h3>
                <div class="settings-row">
                    <label>Who can message you</label>
                    <select name="dm_privacy" class="settings-select">
                        <option value="everyone" <?= $settings['dm_privacy'] === 'everyone' ? 'selected' : '' ?>>Everyone</option>
                        <option value="followers" <?= $settings['dm_privacy'] === 'followers' ? 'selected' : '' ?>>Followers only</option>
                        <option value="none" <?= $settings['dm_privacy'] === 'none' ? 'selected' : '' ?>>Nobody</option>
                    </select>
                </div>
                <div class="settings-row toggle-row">
                    <div>
                        <label>Read Receipts</label>
                        <p class="setting-desc">Show when you've read messages</p>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" name="show_read_receipts" <?= $settings['show_read_receipts'] ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            
            <!-- Notifications -->
            <div class="settings-section">
                <h3 class="section-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 01-3.46 0"></path>
                    </svg>
                    Notifications
                </h3>
                <div class="settings-row toggle-row">
                    <div>
                        <label>Push Notifications</label>
                        <p class="setting-desc">Receive notifications for likes, comments, and follows</p>
                    </div>
                    <label class="toggle">
                        <input type="checkbox" name="notifications_enabled" <?= $settings['notifications_enabled'] ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            
            <button type="submit" class="btn-primary settings-save">Save Changes</button>
        </form>
        
        <!-- Change Password -->
        <form method="POST" class="settings-form" style="margin-top: 32px;">
            <input type="hidden" name="action" value="change_password">
            <div class="settings-section">
                <h3 class="section-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 11-7.778 7.778 5.5 5.5 0 017.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                    </svg>
                    Change Password
                </h3>
                <div class="settings-row">
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="settings-input" required>
                </div>
                <div class="settings-row">
                    <label>New Password</label>
                    <input type="password" name="new_password" class="settings-input" required minlength="6">
                </div>
                <div class="settings-row">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="settings-input" required minlength="6">
                </div>
            </div>
            <button type="submit" class="btn-primary settings-save">Change Password</button>
        </form>
        
        <!-- Danger Zone -->
        <div class="settings-section danger-section" style="margin-top: 32px;">
            <h3 class="section-label danger-label">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                    <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                Account
            </h3>
            <a href="<?= BASE_URL ?>/logout" class="btn-danger">Log Out</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
