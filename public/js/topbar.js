document.addEventListener('DOMContentLoaded', () => {
    initContextualSearch();
    initNotifications();
});

/**
 * Pencarian topbar mengikuti input pencarian yang ada di halaman aktif.
 * Bila halaman tidak punya pencarian, search bar disembunyikan.
 */
function initContextualSearch() {
    const input = document.getElementById('topbar-search-input');
    const container = document.getElementById('topbar-search-container');

    if (!input || !container) {
        return;
    }

    const selectors = [
        '#search-input',
        '#trx-search',
        '#searchInput',
        '#jurnalSearch',
        '#tableSearch',
        '#accountSearchInput',
        '#arrearsSearchInput',
        '#invoice-search',
        '#unitSearchInput',
    ];

    const target = selectors
        .map((selector) => document.querySelector(selector))
        .find((element) => element && element.offsetParent !== null);

    if (!target) {
        container.style.display = 'none';
        return;
    }

    container.style.display = '';
    input.value = target.value || '';
    input.placeholder = target.placeholder || 'Cari di halaman ini...';

    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') {
            return;
        }

        event.preventDefault();
        target.value = input.value;

        const form = target.closest('form');
        if (form && (form.getAttribute('method') || 'get').toLowerCase() === 'get') {
            form.requestSubmit();
            return;
        }

        // Pencarian sisi klien (Data Master, Unit Usaha, Tunggakan, dll).
        target.dispatchEvent(new Event('input', { bubbles: true }));
        target.dispatchEvent(new Event('keyup', { bubbles: true }));
        target.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

/**
 * Dropdown notifikasi: data diambil dari server, status baca disimpan di DB.
 */
function initNotifications() {
    const wrapper = document.getElementById('notif-wrapper');
    const toggle = document.getElementById('notif-toggle');
    const menu = document.getElementById('notif-menu');
    const dot = document.getElementById('notif-dot');
    const count = document.getElementById('notif-count');
    const list = document.getElementById('notif-list');
    const markButton = document.getElementById('notif-mark-read');

    if (!wrapper || !toggle || !menu) {
        return;
    }

    const indexUrl = wrapper.dataset.indexUrl;
    const readUrl = wrapper.dataset.readUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const setUnread = (unread) => {
        dot?.classList.toggle('hidden', unread === 0);
        if (count) {
            count.textContent = `${unread} belum dibaca`;
        }
        if (markButton) {
            markButton.disabled = unread === 0;
            markButton.classList.toggle('opacity-50', unread === 0);
            markButton.classList.toggle('cursor-not-allowed', unread === 0);
        }
    };

    const refresh = async (renderList) => {
        try {
            const response = await fetch(indexUrl, {
                headers: { 'Accept': 'application/json' },
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            setUnread(Number(data.unread) || 0);

            if (renderList && list && typeof data.html === 'string') {
                list.innerHTML = data.html;
            }
        } catch (error) {
            // Diamkan bila jaringan sedang bermasalah.
        }
    };

    toggle.addEventListener('click', async (event) => {
        event.stopPropagation();
        const willOpen = menu.classList.contains('hidden');

        menu.classList.toggle('hidden');
        toggle.setAttribute('aria-expanded', String(willOpen));

        if (willOpen) {
            await refresh(true);
        }
    });

    document.addEventListener('click', (event) => {
        if (!wrapper.contains(event.target)) {
            menu.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            menu.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        }
    });

    markButton?.addEventListener('click', async () => {
        try {
            const response = await fetch(readUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
            });

            if (response.ok) {
                setUnread(0);
            }
        } catch (error) {
            // Diamkan bila jaringan sedang bermasalah.
        }
    });

    setUnread(Number(count?.textContent?.match(/\d+/)?.[0] || 0));

    // Perbarui titik notifikasi tanpa harus memuat ulang halaman.
    window.setInterval(() => {
        refresh(!menu.classList.contains('hidden'));
    }, 30000);

    window.addEventListener('focus', () => refresh(false));
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            refresh(false);
        }
    });
}
