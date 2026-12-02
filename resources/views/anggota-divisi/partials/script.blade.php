<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('toggle-tambah-anggota');
        const closeBtn = document.getElementById('close-tambah-anggota');
        const panel = document.getElementById('panel-tambah-anggota');

        function setTambahPanel(open) {
            if (!panel) {
                return;
            }
            panel.classList.toggle('hidden', !open);
            toggleBtn?.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        toggleBtn?.addEventListener('click', function () {
            setTambahPanel(panel?.classList.contains('hidden') ?? true);
        });

        closeBtn?.addEventListener('click', function () {
            setTambahPanel(false);
        });

        function openModal(modal) {
            if (!modal) {
                return;
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function closeModal(modal) {
            if (!modal) {
                return;
            }
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-modal-target]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                const targetId = trigger.getAttribute('data-modal-target');
                if (targetId) {
                    openModal(document.getElementById(targetId));
                }
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.closest('.modal-overlay'));
            });
        });

        document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
            overlay.addEventListener('click', function (event) {
                if (event.target === overlay) {
                    closeModal(overlay);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('.modal-overlay.flex').forEach(function (openOverlay) {
                    closeModal(openOverlay);
                });
            }
        });
    });
</script>
