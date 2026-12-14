<header class="fixed top-0 left-[250px] max-lg:left-0 right-0 h-[72px] bg-surface/90 backdrop-blur-xl z-40 shadow-[0_1px_8px_rgba(0,0,0,0.04)] px-margin-desktop flex items-center justify-between gap-space-lg">
    <div class="flex items-center gap-space-md flex-1">
        <!-- Hamburger hanya tampil pada layar <1024px -->
        <button id="btn-toggle-sidebar" type="button" class="lg:hidden p-2 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" aria-label="Buka Navigasi">
            <span class="material-symbols-outlined text-[22px]">menu</span>
        </button>

        <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant">
            <span class="material-symbols-outlined text-[16px]">corporate_fare</span>
            <span>BUMDes Platform</span>
            <span class="text-outline-variant">/</span>
            <span class="font-body-semibold text-body-semibold text-primary">Panel Administrasi</span>
        </div>

        <div id="topbar-search-container" class="hidden md:flex items-center w-full max-w-md bg-surface-container-lowest rounded-lg px-space-md py-2 shadow-[0_1px_4px_rgba(0,0,0,0.03)]">
            <span class="material-symbols-outlined text-outline text-[18px] mr-space-sm">search</span>
            <input id="topbar-search-input" autocomplete="off" class="w-full bg-transparent font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none" placeholder="Cari di halaman ini..." type="text" value="{{ $filter['q'] ?? '' }}" />
        </div>
    </div>

    <div class="flex items-center gap-space-md">
        <div class="relative" id="notif-wrapper" data-index-url="{{ route('notifikasi.index') }}" data-read-url="{{ route('notifikasi.baca') }}">
            <button class="relative p-2 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" id="notif-toggle" type="button" title="Notifikasi Sistem" aria-expanded="false" aria-controls="notif-menu">
                <span class="material-symbols-outlined text-[20px]">notifications</span>
                <span id="notif-dot" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-error {{ ($notifikasiUnread ?? 0) > 0 ? '' : 'hidden' }}"></span>
            </button>

            <div class="hidden absolute right-0 top-full mt-2 w-[340px] max-w-[calc(100vw-2rem)] max-h-[420px] overflow-y-auto rounded-xl bg-surface-container-lowest shadow-xl ring-1 ring-black/5 z-50" id="notif-menu">
                <div class="px-4 py-3 border-b border-surface-container flex items-center justify-between gap-3 sticky top-0 bg-surface-container-lowest z-10">
                    <div class="flex flex-col">
                        <span class="font-body-semibold text-body-semibold text-on-surface">Notifikasi</span>
                        <span class="font-caption text-caption text-on-surface-variant" id="notif-count">{{ $notifikasiUnread ?? 0 }} belum dibaca</span>
                    </div>
                    <span class="material-symbols-outlined text-outline text-[18px]">notifications_active</span>
                </div>

                <div id="notif-list">
                    @include('partials.notifikasi-items', ['notifikasiItems' => $notifikasiItems ?? []])
                </div>

                <div class="px-4 py-2.5 border-t border-surface-container sticky bottom-0 bg-surface-container-lowest">
                    <button class="w-full h-9 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md font-semibold transition-colors" id="notif-mark-read" type="button">
                        Tandai semua dibaca
                    </button>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-space-sm pl-space-sm">
            <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
            </div>
            <div class="hidden sm:flex flex-col text-left">
                <span class="font-body-semibold text-body-semibold text-on-surface leading-tight">{{ auth()->user()->name }}</span>
                <span class="font-caption text-caption text-on-surface-variant leading-tight">{{ config('bumdes.roles.'.auth()->user()->role.'.label') }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex items-center gap-1 p-2 rounded-lg text-on-surface-variant hover:bg-error-container hover:text-on-error-container transition-colors" title="Keluar Aplikasi">
                <span class="material-symbols-outlined text-[20px]">logout</span>
            </button>
        </form>
    </div>
</header>
