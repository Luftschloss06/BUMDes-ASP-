<div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-inverse-surface/40 backdrop-blur-xs hidden lg:hidden"></div>

<aside id="app-sidebar" class="fixed left-0 top-0 h-screen w-[250px] bg-primary-container text-on-primary flex flex-col justify-between z-50 shadow-[0_1px_8px_rgba(0,0,0,0.04)] transition-transform duration-200 max-lg:-translate-x-full">
    <div class="flex flex-col h-full">
        <!-- Brand Header -->
        <div class="h-[72px] px-space-lg flex items-center gap-space-sm bg-primary/20">
            <div class="w-9 h-9 rounded-lg bg-surface-container-lowest flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-primary text-[22px]">water_drop</span>
            </div>
            <div class="flex flex-col">
                <span class="font-title-md text-title-md text-on-primary tracking-tight leading-none">Desa Tirta App</span>
                <span class="font-caption text-caption text-on-primary-container mt-1">BUMDes Terpadu</span>
            </div>
        </div>

        <!-- Section Label -->
        <div class="px-space-md py-space-sm">
            <div class="px-space-sm py-1 font-caption text-caption text-on-primary-container uppercase tracking-wider">
                Navigasi Utama
            </div>
        </div>

        <!-- Main Navigation -->
        <nav class="flex-1 px-space-sm space-y-1 overflow-y-auto">
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('dashboard.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}">
                <span class="material-symbols-outlined text-[20px]">grid_view</span>
                <span>Dashboard Utama</span>
            </a>
            @if(auth()->user()->role === 'admin')
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('bumdes.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('bumdes.create') }}">
                <span class="material-symbols-outlined text-[20px]">app_registration</span>
                <span>Registrasi BUMDes</span>
            </a>
            @endif
            @if(auth()->user()->role === 'pengelola')
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('profil-bumdes.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('profil-bumdes.index') }}">
                <span class="material-symbols-outlined text-[20px]">domain</span>
                <span>Profil BUMDes</span>
            </a>
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('unit-usaha.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('unit-usaha.index') }}">
                <span class="material-symbols-outlined text-[20px]">storefront</span>
                <span>Unit Usaha BUMDes</span>
            </a>
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('data-master.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('data-master.index') }}">
                <span class="material-symbols-outlined text-[20px]">dataset</span>
                <span>Data Master</span>
            </a>
            <a href="{{ route('template-layanan') }}" class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('template-layanan*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}">
                <span class="material-symbols-outlined text-[20px]">tune</span>
                <span>Template Layanan</span>
            </a>
            <a href="{{ route('pelanggan-layanan.index') }}" class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('pelanggan-layanan.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}">
                <span class="material-symbols-outlined text-[20px]">group</span>
                <span>Pelanggan Layanan</span>
            </a>
            <a href="{{ route('catat-meter-tagihan') }}" class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('catat-meter-tagihan*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}">
                <span class="material-symbols-outlined text-[20px]">speed</span>
                <span>Catat Meter &amp; Tagihan</span>
            </a>
            <a href="{{ route('daftar-tagihan') }}" class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('daftar-tagihan*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}">
                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                <span>Daftar Tagihan</span>
            </a>
            <a href="{{ route('catat-pembayaran-tagihan') }}" class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('catat-pembayaran-tagihan*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}">
                <span class="material-symbols-outlined text-[20px]">point_of_sale</span>
                <span>Catat Pembayaran</span>
            </a>
            <a href="{{ route('daftar-tunggakan') }}" class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('daftar-tunggakan*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}">
                <span class="material-symbols-outlined text-[20px]">report</span>
                <span>Daftar Tunggakan</span>
            </a>
            @else
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors" href="#">
                <span class="material-symbols-outlined text-[20px]">storefront</span>
                <span>Unit Usaha BUMDes</span>
            </a>
            @endif
            @if(auth()->user()->role === 'direktur')
            <a href="{{ route('daftar-tunggakan') }}" class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('daftar-tunggakan*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}">
                <span class="material-symbols-outlined text-[20px]">report</span>
                <span>Daftar Tunggakan</span>
            </a>
            @endif
            @if(in_array(auth()->user()->role, ['pengelola', 'admin', 'direktur', 'pemdes']))
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('transaksi-keuangan.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('transaksi-keuangan.index') }}">
                <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                <span>Transaksi Keuangan</span>
            </a>
            @endif
            @if(in_array(auth()->user()->role, ['pengelola', 'admin', 'direktur']))
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('jurnal-otomatis.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}" href="{{ route('jurnal-otomatis.index') }}">
                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                <span>Jurnal Otomatis</span>
             </a>
             <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('daftar-akun.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}" href="{{ route('daftar-akun.index') }}">
                 <span class="material-symbols-outlined text-[20px]">account_tree</span>
                 <span>Daftar Akun Desa</span>
            </a>
            @endif

            <div class="pt-space-md pb-1 px-space-sm">
                <div class="font-caption text-caption text-on-primary-container uppercase tracking-wider">Tata Kelola</div>
            </div>

            @if(auth()->user()->role === 'admin')
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg transition-colors {{ request()->routeIs('akun-peran.*') ? 'bg-primary text-on-primary font-body-semibold shadow-[0_1px_4px_rgba(0,0,0,0.08)]' : 'font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary' }}"
               href="{{ route('akun-peran.index') }}">
                <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
                <span>Pengaturan Akun &amp; Peran</span>
            </a>
            @endif
            @if(in_array(auth()->user()->role, ['pengelola', 'admin', 'direktur', 'pemdes']))
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('audit-log.*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('audit-log.index') }}">
                <span class="material-symbols-outlined text-[20px]">history_edu</span>
                <span>Audit Log</span>
            </a>
            @endif
            @if(in_array(auth()->user()->role, ['pengelola', 'admin', 'direktur', 'pemdes']))
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('laporan-laba-rugi*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('laporan-laba-rugi') }}">
                <span class="material-symbols-outlined text-[20px]">query_stats</span>
                <span>Laporan Laba Rugi</span>
            </a>
            @endif
            @if(in_array(auth()->user()->role, ['pengelola', 'direktur']))
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('laporan-transaksi-rinci*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('laporan-transaksi-rinci') }}">
                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                <span>Laporan Transaksi Rinci</span>
            </a>
            @endif
            @if(in_array(auth()->user()->role, ['pengelola', 'direktur', 'pemdes']))
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors {{ request()->routeIs('ekspor-laporan*') ? 'bg-primary text-on-primary font-body-semibold' : '' }}"
               href="{{ route('ekspor-laporan') }}">
                <span class="material-symbols-outlined text-[20px]">file_download</span>
                <span>Ekspor Laporan</span>
            </a>
            @endif
            @if(auth()->user()->role === 'pemdes')
            <a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-lg font-body-md text-body-md text-on-primary-container hover:bg-primary/40 hover:text-on-primary transition-colors"
               href="{{ route('pemdes.unduh-musdes', ['format' => 'xlsx']) }}">
                <span class="material-symbols-outlined text-[20px]">download_for_offline</span>
                <span>Ekspor Musdes</span>
            </a>
            @endif
        </nav>

        <!-- Server Status Footer -->
        <div class="p-space-md bg-primary/30">
            <div class="bg-primary/40 rounded-lg p-space-sm flex items-center justify-between">
                <div class="flex items-center gap-space-sm">
                    <span class="w-2.5 h-2.5 rounded-full bg-secondary-container animate-pulse"></span>
                    <div class="flex flex-col">
                        <span class="font-label-sm text-label-sm text-on-primary">Server Online</span>
                        <span class="font-caption text-caption text-on-primary-container">Desa Tirta Tenancy</span>
                    </div>
                </div>
                <span class="material-symbols-outlined text-on-primary-container text-[18px]">verified_user</span>
            </div>
        </div>
    </div>
</aside>
