<?php
/**
 * NontonFilm — Header
 */
$currentUser = currentUser();
$currentRoute = trim($_GET['route'] ?? '', '/');

// Get unread notifications count
$unreadNotifs = 0;
$unreadMessages = 0;
if (isLoggedIn()) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([currentUserId()]);
    $unreadNotifs = $stmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([currentUserId()]);
    $unreadMessages = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'NontonFilm' ?></title>
    <meta name="description" content="<?= $pageDescription ?? 'Watch, create and share amazing videos on NontonFilm' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <?php if (isset($extraCSS)): foreach((array)$extraCSS as $css): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= $css ?>">
    <?php endforeach; endif; ?>
</head>
<body>
    <div class="app-layout">
        <!-- Sidebar -->
        <?php include __DIR__ . '/sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="main-content">
