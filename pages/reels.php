<?php
/**
 * NontonFilm — Reels Page
 */
requireLogin();

$pageTitle = 'Reels — NontonFilm';
$extraCSS = ['reels.css'];
$extraJS = ['reels.js'];

$startId = $_GET['id'] ?? null;

include __DIR__ . '/../includes/header.php';
?>

<div class="reels-container" id="reelsContainer">
    <div class="reels-wrapper" id="reelsWrapper">
        <!-- Reels loaded via JS -->
    </div>
    
    <!-- Navigation arrows (desktop) -->
    <button class="reel-nav reel-nav-up" id="reelNavUp" style="display:none;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 15 12 9 6 15"></polyline></svg>
    </button>
    <button class="reel-nav reel-nav-down" id="reelNavDown">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
    </button>
</div>

<script>
    const REEL_START_ID = <?= $startId ? intval($startId) : 'null' ?>;
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
