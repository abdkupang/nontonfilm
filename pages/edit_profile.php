<?php
/**
 * NontonFilm — Edit Profile
 */
requireLogin();

$db = getDB();
$user = currentUser();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $website = trim($_POST['website'] ?? '');
    
    if (empty($username) || strlen($username) < 3) {
        $error = 'Username must be at least 3 characters';
    } else {
        // Check username unique (if changed)
        if ($username !== $user['username']) {
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$username, $user['id']]);
            if ($stmt->fetch()) {
                $error = 'Username already taken';
            }
        }
        
        if (!$error) {
            // Handle avatar upload
            $avatar = $user['avatar'];
            if (!empty($_FILES['avatar']['tmp_name'])) {
                $avatarFile = $_FILES['avatar'];
                $allowed = ['image/jpeg', 'image/png', 'image/webp'];
                
                if (in_array($avatarFile['type'], $allowed) && $avatarFile['size'] <= 5 * 1024 * 1024) {
                    $ext = pathinfo($avatarFile['name'], PATHINFO_EXTENSION);
                    $avatarName = 'avatar_' . $user['id'] . '_' . time() . '.' . $ext;
                    $avatarDir = UPLOAD_DIR . 'avatars/';
                    if (!is_dir($avatarDir)) mkdir($avatarDir, 0777, true);
                    
                    if (move_uploaded_file($avatarFile['tmp_name'], $avatarDir . $avatarName)) {
                        $avatar = $avatarName;
                    }
                } else {
                    $error = 'Avatar must be JPG, PNG, or WebP, max 5MB';
                }
            }
            
            if (!$error) {
                $stmt = $db->prepare("UPDATE users SET full_name=?, username=?, bio=?, website=?, avatar=? WHERE id=?");
                $stmt->execute([$fullName, $username, $bio, $website, $avatar, $user['id']]);
                
                $_SESSION['username'] = $username;
                $success = 'Profile updated successfully!';
                
                // Refresh user data
                $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user['id']]);
                $user = $stmt->fetch();
            }
        }
    }
}

$pageTitle = 'Edit Profile — NontonFilm';
$extraCSS = ['profile.css'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-container">
    <div class="edit-profile-page">
        <h2 class="edit-title">Edit Profile</h2>
        
        <?php if ($success): ?>
        <div class="alert-success"><?= e($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="auth-error" style="margin-bottom:16px;">
            <?= e($error) ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" class="edit-form">
            <!-- Avatar -->
            <div class="edit-avatar-section">
                <div class="edit-avatar">
                    <img src="<?= avatarUrl($user['avatar']) ?>" alt="" id="avatarPreview">
                </div>
                <div class="edit-avatar-info">
                    <span class="edit-avatar-name"><?= e($user['username']) ?></span>
                    <label class="edit-avatar-btn">
                        Change profile photo
                        <input type="file" name="avatar" accept="image/*" hidden onchange="previewAvatar(this)">
                    </label>
                </div>
            </div>
            
            <div class="edit-field">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?= e($user['full_name']) ?>" maxlength="100">
            </div>
            
            <div class="edit-field">
                <label>Username</label>
                <input type="text" name="username" value="<?= e($user['username']) ?>" required minlength="3" pattern="[\w.]+">
            </div>
            
            <div class="edit-field">
                <label>Bio</label>
                <textarea name="bio" rows="3" maxlength="150"><?= e($user['bio']) ?></textarea>
            </div>
            
            <div class="edit-field">
                <label>Website</label>
                <input type="url" name="website" value="<?= e($user['website']) ?>" placeholder="https://...">
            </div>
            
            <div class="edit-actions">
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
            document.getElementById('avatarPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
