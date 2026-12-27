<script>window.APP_BASE_PATH = "<?= BASE_PATH ?>";</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('/assets/js/app.js') ?>"></script>
<script>
    (function () {
        const toggleBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const closeBtn = document.getElementById('sidebarCloseBtn');
        const appMain = document.querySelector('.app-main');

        if (!sidebar) return;

        const isMobile = () => window.matchMedia('(max-width: 991.98px)').matches;

        function applyDesktopState(collapsed) {
            // Desktop : on pilote via .collapsed
            sidebar.classList.toggle('collapsed', collapsed);
            if (appMain) appMain.classList.toggle('sidebar-collapsed', collapsed);
            localStorage.setItem('sidebarCollapsed', collapsed ? '1' : '0');
        }

        function openSidebar() {
            sidebar.classList.add('open');
            if (isMobile()) {
                if (backdrop) backdrop.classList.add('show');
            } else {
                applyDesktopState(false);
            }
        }

        function closeSidebar() {
            sidebar.classList.remove('open');
            if (backdrop) backdrop.classList.remove('show');
            if (!isMobile()) {
                applyDesktopState(true);
            }
        }

        function toggleSidebar() {
            if (isMobile()) {
                const isOpen = sidebar.classList.contains('open');
                isOpen ? closeSidebar() : openSidebar();
            } else {
                const isCollapsed = sidebar.classList.contains('collapsed');
                isCollapsed ? openSidebar() : closeSidebar();
            }
        }

        // Restaurer l'état sur desktop au chargement
        if (!isMobile() && localStorage.getItem('sidebarCollapsed') === '1') {
            sidebar.classList.add('collapsed');
            if (appMain) appMain.classList.add('sidebar-collapsed');
        }

        if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (backdrop) backdrop.addEventListener('click', closeSidebar);

        // Si on redimensionne entre mobile et desktop, on nettoie
        window.addEventListener('resize', function () {
            if (isMobile()) {
                sidebar.classList.remove('collapsed');
                if (appMain) appMain.classList.remove('sidebar-collapsed');
                if (!sidebar.classList.contains('open') && backdrop) {
                    backdrop.classList.remove('show');
                }
            } else {
                sidebar.classList.remove('open');
                if (backdrop) backdrop.classList.remove('show');
                const collapsed = localStorage.getItem('sidebarCollapsed') === '1';
                sidebar.classList.toggle('collapsed', collapsed);
                if (appMain) appMain.classList.toggle('sidebar-collapsed', collapsed);
            }
        });
    })();
</script>
</body>
</html>