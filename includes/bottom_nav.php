<!-- Mobile Bottom Navigation -->
<nav class="bottom-nav" id="bottomNav">
    <a href="<?= BASE_URL ?>/" class="btm-item <?= in_array($currentRoute, ['', 'home']) ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"></path></svg>
        <span>Home</span>
    </a>
    <a href="<?= BASE_URL ?>/explore" class="btm-item <?= $currentRoute === 'explore' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        <span>Explore</span>
    </a>
    <a href="<?= BASE_URL ?>/reels" class="btm-item <?= $currentRoute === 'reels' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"></rect><path d="M10 8l6 4-6 4V8z"></path></svg>
        <span>Reels</span>
    </a>
    <a href="<?= BASE_URL ?>/upload" class="btm-item <?= $currentRoute === 'upload' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>
        <span>Create</span>
    </a>
    <?php if (isLoggedIn()): ?>
    <a href="<?= BASE_URL ?>/@<?= e($currentUser['username']) ?>" class="btm-item <?= (strpos($currentRoute, '@') === 0) ? 'active' : '' ?>">
        <img src="<?= avatarUrl($currentUser['avatar'] ?? null) ?>" alt="" class="btm-avatar">
        <span>Profile</span>
    </a>
    <?php else: ?>
    <a href="<?= BASE_URL ?>/login" class="btm-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
        <span>Login</span>
    </a>
    <?php endif; ?>
</nav>
