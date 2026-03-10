<?php
/**
 * NontonFilm — Sidebar Navigation (Desktop)
 */
$navItems = [
    ['route' => '', 'icon' => 'home', 'label' => 'Home', 'match' => ['', 'home']],
    ['route' => 'explore', 'icon' => 'explore', 'label' => 'Explore', 'match' => ['explore']],
    ['route' => 'reels', 'icon' => 'reels', 'label' => 'Reels', 'match' => ['reels']],
    ['route' => 'inbox', 'icon' => 'inbox', 'label' => 'Messages', 'match' => ['inbox'], 'badge' => $unreadMessages ?? 0],
    ['route' => 'notifications', 'icon' => 'heart', 'label' => 'Notifications', 'match' => ['notifications'], 'badge' => $unreadNotifs ?? 0],
    ['route' => 'upload', 'icon' => 'create', 'label' => 'Create', 'match' => ['upload']],
];

function isActiveNav($matches, $current) {
    return in_array($current, $matches);
}

function navIcon($name, $active = false) {
    $icons = [
        'home' => $active 
            ? '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M22 23h-6.001a1 1 0 01-1-1v-5.455a2.997 2.997 0 10-5.993 0V22a1 1 0 01-1 1H2a1 1 0 01-1-1V11.543a1.002 1.002 0 01.31-.724l10-9.543a1.001 1.001 0 011.38 0l10 9.543a1.002 1.002 0 01.31.724V22a1 1 0 01-1 1z"></path></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.005 16.545a2.997 2.997 0 012.997-2.997A2.997 2.997 0 0115 16.545V22h7V11.543L12 2 2 11.543V22h7.005v-5.455z"></path></svg>',
        'explore' => $active
            ? '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M13.173 13.164l1.491-3.829-3.83 1.49zM12.001.5a11.5 11.5 0 1011.5 11.5A11.513 11.513 0 0012.001.5zm5.35 7.443l-2.478 6.369a1 1 0 01-.57.569l-6.36 2.47a1 1 0 01-1.294-1.294l2.48-6.369a1 1 0 01.57-.569l6.359-2.47a1 1 0 011.294 1.294z"></path></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon></svg>',
        'reels' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"></rect><path d="M10 8l6 4-6 4V8z"></path></svg>',
        'inbox' => $active
            ? '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.003 1.131a10.487 10.487 0 00-10.87 10.57 10.194 10.194 0 003.412 7.771l.054 1.78a1.67 1.67 0 002.342 1.476l1.935-.872a11.108 11.108 0 003.127.416 10.487 10.487 0 0010.87-10.57 10.487 10.487 0 00-10.87-10.57z"></path></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"></path></svg>',
        'heart' => $active
            ? '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"></path></svg>',
        'create' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>',
        'search' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>',
    ];
    return $icons[$name] ?? '';
}
?>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-inner">
        <!-- Logo -->
        <a href="<?= BASE_URL ?>/" class="sidebar-logo">
            <div class="logo-icon-sm">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="5 3 19 12 5 21 5 3"></polygon>
                </svg>
            </div>
            <span class="logo-text">NontonFilm</span>
        </a>
        
        <!-- Navigation Items -->
        <div class="sidebar-nav">
            <?php foreach ($navItems as $item): 
                $active = isActiveNav($item['match'], $currentRoute);
            ?>
            <a href="<?= BASE_URL ?>/<?= $item['route'] ?>" class="nav-item <?= $active ? 'active' : '' ?>">
                <div class="nav-icon">
                    <?= navIcon($item['icon'], $active) ?>
                    <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
                        <span class="nav-badge"><?= $item['badge'] > 99 ? '99+' : $item['badge'] ?></span>
                    <?php endif; ?>
                </div>
                <span class="nav-label"><?= $item['label'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        
        <!-- User Profile -->
        <?php if (isLoggedIn()): ?>
        <div class="sidebar-bottom">
            <a href="<?= BASE_URL ?>/@<?= e($currentUser['username']) ?>" class="nav-item nav-profile <?= (strpos($currentRoute, '@') === 0) ? 'active' : '' ?>">
                <div class="nav-icon">
                    <img src="<?= avatarUrl($currentUser['avatar'] ?? null) ?>" alt="" class="nav-avatar">
                </div>
                <span class="nav-label">Profile</span>
            </a>
            
            <div class="nav-item nav-more" id="moreMenuBtn">
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </div>
                <span class="nav-label">More</span>
            </div>
            
            <!-- More Menu Popup -->
            <div class="more-menu" id="moreMenu">
                <a href="<?= BASE_URL ?>/settings" class="more-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"></path>
                    </svg>
                    Settings
                </a>
                <a href="<?= BASE_URL ?>/search" class="more-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    Search
                </a>
                <a href="<?= BASE_URL ?>/@<?= e($currentUser['username']) ?>" class="more-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 012-2h10a2 2 0 012 2z"></path>
                    </svg>
                    Saved
                </a>
                <div class="more-item" onclick="toggleTheme()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18" id="themeIcon">
                        <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
                    </svg>
                    <span id="themeLabel">Switch Theme</span>
                </div>
                <hr class="more-divider">
                <a href="<?= BASE_URL ?>/logout" class="more-item text-danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    Log Out
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</nav>
