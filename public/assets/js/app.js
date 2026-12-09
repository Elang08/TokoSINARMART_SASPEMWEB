document.addEventListener('DOMContentLoaded', () => {
    // Tooltip Bootstrap
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        new bootstrap.Tooltip(el);
    });

    // Notifikasi hilang otomatis
    document.querySelectorAll('.alert-auto-dismiss').forEach((el) => {
        setTimeout(() => {
            el.classList.remove('show');
            setTimeout(() => el.remove(), 250);
        }, 6000);
    });

    // Pencarian tabel sederhana
    document.querySelectorAll('[data-table-search]').forEach((input) => {
        const target = document.querySelector(input.getAttribute('data-table-search'));
        if (!target) return;

        input.addEventListener('input', () => {
            const q = input.value.toLowerCase().trim();
            let visible = 0;

            target.querySelectorAll('tbody tr[data-row]').forEach((row) => {
                const cocok = row.textContent.toLowerCase().includes(q);
                row.style.display = cocok ? '' : 'none';
                if (cocok) visible++;
            });

            const empty = target.querySelector('[data-empty-filter]');
            if (empty) empty.style.display = visible === 0 ? '' : 'none';
        });
    });

    // Konfirmasi aksi penting
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Tombol cetak
    document.querySelectorAll('[data-print]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    // Tombol isi akun demo
    document.querySelectorAll('[data-demo-user]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const login = document.getElementById('login');
            const password = document.getElementById('password');

            if (login && password) {
                login.value = btn.getAttribute('data-demo-user');
                password.value = btn.getAttribute('data-demo-password');
                login.focus();
            }
        });
    });

    // Tampilkan nama file pada input upload (jika ada)
    document.querySelectorAll('input[type="file"][data-file-label]').forEach((input) => {
        input.addEventListener('change', () => {
            const label = document.querySelector(input.getAttribute('data-file-label'));
            if (label) label.textContent = input.files.length ? input.files[0].name : 'Belum ada file';
        });
    });
});
