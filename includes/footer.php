        </main><!-- /.main-content -->
    </div><!-- /.app-layout -->
    
    <!-- Bottom Navigation (Mobile) -->
    <?php include __DIR__ . '/bottom_nav.php'; ?>
    
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>
    
    <!-- Core JS -->
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    <?php if (isset($extraJS)): foreach((array)$extraJS as $js): ?>
        <script src="<?= BASE_URL ?>/assets/js/<?= $js ?>"></script>
    <?php endforeach; endif; ?>
    
    <script>
    // More menu toggle
    const moreBtn = document.getElementById('moreMenuBtn');
    const moreMenu = document.getElementById('moreMenu');
    if (moreBtn && moreMenu) {
        moreBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            moreMenu.classList.toggle('show');
        });
        document.addEventListener('click', () => moreMenu.classList.remove('show'));
    }
    </script>
</body>
</html>
