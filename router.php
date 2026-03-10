<?php
/**
 * NontonFilm — Router
 */

$route = trim($_GET['route'] ?? '', '/');
$method = $_SERVER['REQUEST_METHOD'];

// Route mapping
$routes = [
    // Auth
    ''              => 'pages/home.php',
    'login'         => 'pages/auth/login.php',
    'register'      => 'pages/auth/register.php',
    'logout'        => 'pages/auth/logout.php',
    
    // Main pages
    'home'          => 'pages/home.php',
    'reels'         => 'pages/reels.php',
    'explore'       => 'pages/explore.php',
    'upload'        => 'pages/upload.php',
    'search'        => 'pages/search.php',
    'notifications' => 'pages/notifications.php',
    'inbox'         => 'pages/inbox.php',
    'stories'       => 'pages/stories.php',
    'upload-story'  => 'pages/upload_story.php',
    'settings'      => 'pages/settings.php',
    
    // Profile
    'edit-profile'  => 'pages/edit_profile.php',
    
    // API endpoints
    'api/like'         => 'api/like.php',
    'api/save'         => 'api/save.php',
    'api/repost'       => 'api/repost.php',
    'api/comment'      => 'api/comments.php',
    'api/follow'       => 'api/follow.php',
    'api/feed'         => 'api/feed.php',
    'api/upload'       => 'api/upload_handler.php',
    'api/profile'      => 'api/profile_api.php',
    'api/story'        => 'api/story_api.php',
    'api/chat'         => 'api/chat_api.php',
    'api/search'       => 'api/search_api.php',
    'api/notifications'=> 'api/notifications_api.php',
    'api/report'       => 'api/report.php',
    'api/block'        => 'api/block.php',
    'api/post-actions'  => 'api/post_actions.php',
    'api/suggested'    => 'api/suggested.php',
];

// Check exact route match
if (isset($routes[$route])) {
    require __DIR__ . '/' . $routes[$route];
    return;
}

// Check dynamic routes
// Profile: /@username
if (preg_match('/^@([\w.]+)$/', $route, $m)) {
    $_GET['username'] = $m[1];
    require __DIR__ . '/pages/profile.php';
    return;
}

// Watch video: /watch/{id}
if (preg_match('/^watch\/(\d+)$/', $route, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/pages/watch.php';
    return;
}

// Reels with ID: /reels/{id}
if (preg_match('/^reels\/(\d+)$/', $route, $m)) {
    $_GET['id'] = $m[1];
    require __DIR__ . '/pages/reels.php';
    return;
}

// Stories with user: /stories/{username}
if (preg_match('/^stories\/([\w.]+)$/', $route, $m)) {
    $_GET['username'] = $m[1];
    require __DIR__ . '/pages/stories.php';
    return;
}

// Followers/following: /@username/followers or /@username/following
if (preg_match('/^@([\w.]+)\/(followers|following)$/', $route, $m)) {
    $_GET['username'] = $m[1];
    $_GET['tab'] = $m[2];
    require __DIR__ . '/pages/followers.php';
    return;
}

// Chat conversation: /inbox/{id}
if (preg_match('/^inbox\/(\d+)$/', $route, $m)) {
    $_GET['conversation_id'] = $m[1];
    require __DIR__ . '/pages/inbox.php';
    return;
}

// Hashtag page: /tag/{tagname}
if (preg_match('/^tag\/([\w]+)$/', $route, $m)) {
    $_GET['tag'] = $m[1];
    require __DIR__ . '/pages/hashtag.php';
    return;
}

// 404
http_response_code(404);
require __DIR__ . '/pages/404.php';
