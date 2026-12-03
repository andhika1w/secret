<script>
    document.addEventListener('DOMContentLoaded', function () {
        const root = document.documentElement;
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const openBtn = document.getElementById('sidebar-open');
        const desktopToggleBtn = document.getElementById('sidebar-desktop-toggle');

        function setMobileSidebarOpen(isOpen) {
            if (!sidebar || !backdrop) {
                return;
            }
            sidebar.classList.toggle('-translate-x-full', !isOpen);
            backdrop.classList.toggle('hidden', !isOpen);
            openBtn?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }

        function syncDesktopToggleAria() {
            const isClosed = root.classList.contains('sidebar-desktop-closed');
            desktopToggleBtn?.setAttribute('aria-expanded', isClosed ? 'false' : 'true');
        }

        function setDesktopSidebarClosed(isClosed) {
            root.classList.toggle('sidebar-desktop-closed', isClosed);
            localStorage.setItem('biro_sidebar_closed', isClosed ? '1' : '0');
            syncDesktopToggleAria();
        }

        syncDesktopToggleAria();

        openBtn?.addEventListener('click', function () {
            setMobileSidebarOpen(true);
        });

        desktopToggleBtn?.addEventListener('click', function () {
            const willClose = !root.classList.contains('sidebar-desktop-closed');
            setDesktopSidebarClosed(willClose);
        });

        backdrop?.addEventListener('click', function () {
            setMobileSidebarOpen(false);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setMobileSidebarOpen(false);
            }
        });
    });
</script>
