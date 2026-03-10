<?php
/**
 * NontonFilm — Register
 */
if (isLoggedIn()) redirect('/');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($fullName) || empty($username) || empty($password)) {
        $error = 'Please fill in all fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } elseif (strlen($username) < 3 || !preg_match('/^[\w.]+$/', $username)) {
        $error = 'Username must be at least 3 characters (letters, numbers, dots, underscores)';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $db = getDB();
        
        // Check unique
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = 'Username or email already taken';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, full_name) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hash, $fullName]);
            
            // Auto login
            $_SESSION['user_id'] = $db->lastInsertId();
            $_SESSION['username'] = $username;
            redirect('/');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up — NontonFilm</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">
                <div class="logo-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                </div>
                <h1>NontonFilm</h1>
            </div>
            
            <p class="auth-subtitle">Sign up to watch and share videos with friends</p>
            
            <?php if ($error): ?>
                <div class="auth-error">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    <?= e($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <div class="input-group">
                    <input type="email" name="email" placeholder=" " required value="<?= e($_POST['email'] ?? '') ?>">
                    <label>Email address</label>
                    <div class="input-border"></div>
                </div>
                
                <div class="input-group">
                    <input type="text" name="full_name" placeholder=" " required value="<?= e($_POST['full_name'] ?? '') ?>">
                    <label>Full name</label>
                    <div class="input-border"></div>
                </div>
                
                <div class="input-group">
                    <input type="text" name="username" placeholder=" " required value="<?= e($_POST['username'] ?? '') ?>" pattern="[\w.]+" minlength="3">
                    <label>Username</label>
                    <div class="input-border"></div>
                </div>
                
                <div class="input-group">
                    <input type="password" name="password" placeholder=" " required minlength="6" id="passwordInput">
                    <label>Password</label>
                    <div class="input-border"></div>
                    <button type="button" class="toggle-password" onclick="togglePassword()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                
                <button type="submit" class="btn-primary btn-full">
                    <span>Sign Up</span>
                </button>
                
                <p class="auth-terms">
                    By signing up, you agree to our Terms, Privacy Policy, and Cookies Policy.
                </p>
            </form>
            
            <div class="auth-divider">
                <span>OR</span>
            </div>
            
            <div class="auth-footer">
                Already have an account? 
                <a href="<?= BASE_URL ?>/login">Log in</a>
            </div>
        </div>
        
        <div class="auth-decoration">
            <div class="floating-card card-1">
                <div class="card-play">▶</div>
                <div class="card-text">Trending Reels</div>
            </div>
            <div class="floating-card card-2">
                <div class="card-play">🎬</div>
                <div class="card-text">Upload Videos</div>
            </div>
            <div class="floating-card card-3">
                <div class="card-play">💬</div>
                <div class="card-text">Connect & Chat</div>
            </div>
        </div>
    </div>
    
    <script>
    function togglePassword() {
        const input = document.getElementById('passwordInput');
        input.type = input.type === 'password' ? 'text' : 'password';
    }
    </script>
</body>
</html>
