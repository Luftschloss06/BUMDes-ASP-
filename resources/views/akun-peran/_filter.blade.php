<form method="GET" action="{{ route('akun-peran.index') }}" id="form-filter" class="bg-surface-container-lowest p-4 rounded-xl shadow-sm flex flex-col lg:flex-row items-center justify-between gap-space-md">
    <!-- Search Bar -->
    <div class="w-full lg:max-w-md relative">
        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">search</span>
        <input id="search-input" name="q" value="{{ $filter['q'] ?? '' }}" type="text" placeholder="Cari nama pengguna, username, atau NIK..." class="w-full h-[44px] pl-10 pr-4 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none transition-colors" />
    </div>

    <!-- Filter Dropdowns & Export Buttons -->
    <div class="w-full lg:w-auto flex flex-wrap items-center gap-space-sm justify-end">
        <!-- Role Filter -->
        <div class="relative min-w-[170px] flex-1 sm:flex-initial">
            <select name="peran" data-autosubmit aria-label="Filter peran" class="w-full h-[44px] px-3.5 pr-8 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface appearance-none focus:outline-none cursor-pointer">
                <option value="">Semua Peran / Role</option>
                @foreach (\App\Models\Pengguna::PERAN as $kode => $label)
                    <option value="{{ $kode }}" @selected(($filter['peran'] ?? '') === $kode)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">expand_more</span>
        </div>

        <!-- Status Filter -->
        <div class="relative min-w-[140px] flex-1 sm:flex-initial">
            <select name="status" data-autosubmit aria-label="Filter status" class="w-full h-[44px] px-3.5 pr-8 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface appearance-none focus:outline-none cursor-pointer">
                <option value="">Semua Status</option>
                <option value="aktif" @selected(($filter['status'] ?? '') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(($filter['status'] ?? '') === 'nonaktif')>Nonaktif</option>
            </select>
            <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">expand_more</span>
        </div>

        <!-- Action: Export -->
        <a href="{{ route('akun-peran.ekspor', $filter) }}" class="h-[44px] px-4 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold flex items-center gap-1.5 transition-colors">
            <span class="material-symbols-outlined text-[18px]">download</span>
            <span>Ekspor Data</span>
        </a>

        <!-- Action: Print Audit -->
        <button type="button" onclick="window.print()" title="Cetak Berita Acara Hak Akses" class="h-[44px] px-4 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold flex items-center gap-1.5 transition-colors">
            <span class="material-symbols-outlined text-[18px]">print</span>
            <span class="hidden sm:inline">Cetak Otoritas</span>
        </button>
    </div>
</form>
