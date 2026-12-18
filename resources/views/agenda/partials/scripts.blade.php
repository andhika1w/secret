<script>
    document.addEventListener('DOMContentLoaded', function () {
        function openModal(modal) {
            if (!modal) {
                return;
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal(modal) {
            if (!modal) {
                return;
            }
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        const modalTambah = document.getElementById('modal-tambah-agenda');
        const inputTanggalBaru = document.getElementById('tanggal_baru');
        const btnHeaderTambah = document.getElementById('btn-buka-modal-tambah-agenda');

        if (btnHeaderTambah && modalTambah) {
            btnHeaderTambah.addEventListener('click', function () {
                const defaultDate = btnHeaderTambah.getAttribute('data-default-date');
                if (inputTanggalBaru && defaultDate) {
                    inputTanggalBaru.value = defaultDate;
                }
                openModal(modalTambah);
            });
        }

        document.querySelectorAll('[data-open-tambah-tanggal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const tgl = btn.getAttribute('data-open-tambah-tanggal');
                if (inputTanggalBaru && tgl) {
                    inputTanggalBaru.value = tgl;
                }
                openModal(modalTambah);
            });
        });

        document.querySelectorAll('[data-modal-target]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                const target = document.getElementById(trigger.getAttribute('data-modal-target'));
                openModal(target);
            });
        });

        document.querySelectorAll('[data-switch-to-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.closest('.agenda-modal'));
                const target = document.getElementById(btn.getAttribute('data-switch-to-modal'));
                openModal(target);
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeModal(btn.closest('.agenda-modal'));
            });
        });

        document.querySelectorAll('.agenda-modal').forEach(function (modal) {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal(modal);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('.agenda-modal.flex').forEach(function (modal) {
                    closeModal(modal);
                });
            }
        });

        document.querySelectorAll('.tag-picker').forEach(function (picker) {
            const search = picker.querySelector('.tag-search');
            const counter = picker.querySelector('.tag-counter');
            const checkboxes = picker.querySelectorAll('.tag-checkbox');
            const options = picker.querySelectorAll('.tag-option');

            function updateCounter() {
                if (!counter) {
                    return;
                }
                let count = 0;
                checkboxes.forEach(function (cb) {
                    if (cb.checked) {
                        count++;
                    }
                });
                counter.textContent = count + ' dipilih';
            }

            checkboxes.forEach(function (cb) {
                cb.addEventListener('change', updateCounter);
            });

            if (search) {
                search.addEventListener('input', function () {
                    const q = search.value.trim().toLowerCase();
                    options.forEach(function (opt) {
                        const text = opt.getAttribute('data-tag-label') || '';
                        opt.classList.toggle('hidden', q !== '' && !text.includes(q));
                    });
                });
            }
        });
    });
</script>
