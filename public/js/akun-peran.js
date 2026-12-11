document.addEventListener('DOMContentLoaded', () => {
    // Tandai select filter yang sedang aktif agar berubah warna.
    // Select dianggap filter bila berada di form GET atau ditandai data-filter-select.
    const isFilterSelect = (el) => {
        if (!el.matches('select')) return false;
        if (el.hasAttribute('data-filter-select')) return true;
        // Hanya form GET eksplisit; form tanpa method bisa berupa form JS (mis. pembayaran).
        return (el.closest('form')?.getAttribute('method') || '').toLowerCase() === 'get';
    };

    const syncFilterSelectState = (el) => {
        if (!isFilterSelect(el)) return;
        const value = (el.value || '').trim().toLowerCase();
        const isActive = value !== '' && value !== 'all' && !value.startsWith('semua');
        el.classList.toggle('is-filter-active', isActive);
    };

    document.querySelectorAll('select').forEach(syncFilterSelectState);
    document.addEventListener('change', (event) => {
        if (event.target.matches('select')) syncFilterSelectState(event.target);
    });

    // Filter peran & status otomatis submit saat diubah
    document.querySelectorAll('[data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form?.submit());
    });

    // Global search di topbar diarahkan ke pencarian utama
    const topbarSearch = document.getElementById('topbar-search-input');
    const mainSearch = document.getElementById('search-input');
    if (topbarSearch && mainSearch) {
        topbarSearch.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                mainSearch.value = topbarSearch.value;
                mainSearch.form?.submit();
            }
        });
    }

    // Buka / Tutup Modal Tambah Pengguna
    const modalTambah = document.getElementById('modal-tambah-pengguna');
    document.querySelectorAll('[data-open-tambah]').forEach((btn) => {
        btn.addEventListener('click', () => modalTambah?.classList.remove('hidden'));
    });
    document.querySelectorAll('[data-close-tambah]').forEach((btn) => {
        btn.addEventListener('click', () => modalTambah?.classList.add('hidden'));
    });
    modalTambah?.addEventListener('click', (e) => {
        if (e.target === modalTambah) modalTambah.classList.add('hidden');
    });

    // Buka / Tutup Modal Edit Pengguna & Kelola Peran
    const modalEdit = document.getElementById('modal-edit-pengguna');
    const formEdit = document.getElementById('form-edit-pengguna');
    document.querySelectorAll('[data-open-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!modalEdit || !formEdit) return;
            formEdit.action = btn.dataset.action;
            document.getElementById('edit-nama').value = btn.dataset.nama || '';
            document.getElementById('edit-nik').value = btn.dataset.nik || '';
            document.getElementById('edit-username').value = btn.dataset.username || '';
            document.getElementById('edit-label-peran').value = btn.dataset.labelPeran || '';
            document.getElementById('edit-jabatan').value = btn.dataset.jabatan || '';

            const peran = btn.dataset.peran || 'pengelola';
            formEdit.querySelectorAll('input[name="peran"]').forEach((r) => {
                r.checked = r.value === peran;
            });

            const status = btn.dataset.status || 'aktif';
            formEdit.querySelectorAll('input[name="status"]').forEach((r) => {
                r.checked = r.value === status;
            });

            const titleEl = document.getElementById('modal-edit-title');
            if (titleEl) {
                titleEl.textContent = btn.dataset.mode === 'role'
                    ? 'Kelola Peran & Hak Otoritas'
                    : 'Edit Data & Otorisasi Pengguna';
            }

            modalEdit.classList.remove('hidden');
        });
    });
    document.querySelectorAll('[data-close-edit]').forEach((btn) => {
        btn.addEventListener('click', () => modalEdit?.classList.add('hidden'));
    });
    modalEdit?.addEventListener('click', (e) => {
        if (e.target === modalEdit) modalEdit.classList.add('hidden');
    });

    // Tutup modal dengan tombol Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            modalTambah?.classList.add('hidden');
            modalEdit?.classList.add('hidden');
            document.getElementById('sidebar-backdrop')?.classList.add('hidden');
            document.getElementById('app-sidebar')?.classList.add('max-lg:-translate-x-full');
        }
    });

    // Toggle sidebar responsif pada layar kecil (<1024px)
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    document.getElementById('btn-toggle-sidebar')?.addEventListener('click', () => {
        sidebar?.classList.toggle('max-lg:-translate-x-full');
        backdrop?.classList.toggle('hidden');
    });
    backdrop?.addEventListener('click', () => {
        sidebar?.classList.add('max-lg:-translate-x-full');
        backdrop?.classList.add('hidden');
    });
});
