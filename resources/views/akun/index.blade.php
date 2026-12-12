@extends('layouts.app-akun')

@section('title', 'Daftar Akun Keuangan (Chart of Accounts)')
@section('header_breadcrumb', 'Tata Kelola Keuangan')

@section('content')
@php
    $activePct = $totalAccounts > 0 ? round(($activeAccounts / $totalAccounts) * 100, 2) : 0;
    $inactivePct = $totalAccounts > 0 ? round(($inactiveAccounts / $totalAccounts) * 100, 2) : 0;
    $tabs = [
        'ALL' => ['label' => 'Semua Akun', 'count' => $categoryCounts['ALL']],
        '1' => ['label' => '1-000 Aset', 'count' => $categoryCounts['1']],
        '2' => ['label' => '2-000 Kewajiban', 'count' => $categoryCounts['2']],
        '3' => ['label' => '3-000 Ekuitas', 'count' => $categoryCounts['3']],
        '4' => ['label' => '4-000 Pendapatan', 'count' => $categoryCounts['4']],
        '5' => ['label' => '5-000 Beban', 'count' => $categoryCounts['5']],
    ];
@endphp

<div class="flex flex-col w-full space-y-gutter-desktop">
    <!-- Top Operational Context & Breadcrumb Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2 font-caption text-caption text-on-surface-variant">
                <span>Beranda</span>
                <span class="text-outline-variant">/</span>
                <span>Konfigurasi BUMDes</span>
                <span class="text-outline-variant">/</span>
                <span>Tata Kelola Akuntansi</span>
                <span class="text-outline-variant">/</span>
                <span class="text-primary font-body-semibold">Daftar Akun</span>
            </div>
            <div class="flex items-baseline gap-space-sm mt-1 flex-wrap">
                <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Daftar Akun Keuangan (Chart of Accounts)</h1>
                <span class="font-caption text-caption px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container uppercase font-label-sm">SAK-ETAP Ready</span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Kelola bagan akun standar BUMDes sesuai ketentuan SAK-ETAP dan regulasi Kemendesa untuk otomatisasi pembukuan jurnal dan konsolidasi unit usaha Tirta Mandiri Sejahtera.
            </p>
        </div>

        <!-- Top Action Buttons -->
        <div class="flex items-center gap-space-sm shrink-0">
            <a class="h-11 px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-semibold text-body-semibold shadow-sm hover:bg-surface-container-high transition-all flex items-center gap-2" href="{{ route('daftar-akun.export') }}" onclick="showToast('Mengekspor bagan akun SAK-ETAP (.xlsx) untuk Tirta Mandiri...')">
                <span class="material-symbols-outlined text-[19px] text-secondary">download</span>
                <span>Ekspor Daftar Akun (.xlsx)</span>
            </a>
            @if(auth()->user()->role !== 'admin')
            <button class="h-11 px-5 rounded-lg bg-primary text-on-primary font-body-semibold text-body-semibold shadow-md hover:bg-primary/90 active:scale-95 transition-all flex items-center gap-2" onclick="openAddAccountModal()" type="button">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>Tambah Akun Baru</span>
            </button>
            @endif
        </div>
    </div>

    <!-- Validation Error Banner (if server-side validation fails) -->
    @if ($errors->any())
        <div class="rounded-xl bg-error-container text-on-error-container p-space-md flex items-start justify-between gap-space-md shadow-sm">
            <div class="flex items-start gap-space-sm">
                <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5">error</span>
                <div>
                    <p class="font-body-semibold text-body-semibold">Gagal menyimpan perubahan akun:</p>
                    <ul class="list-disc list-inside text-caption font-caption mt-1 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <!-- Compliance Banner & Tenant Isolation Indicator -->
    <div class="rounded-xl bg-surface-container-low p-space-md flex flex-col md:flex-row md:items-center justify-between gap-space-md shadow-sm">
        <div class="flex items-start gap-space-sm">
            <div class="w-10 h-10 rounded-lg bg-primary-container text-inverse-primary flex items-center justify-center shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-[22px]">policy</span>
            </div>
            <div class="flex flex-col">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-title-md text-title-md text-primary">Kebijakan Data Permanen &amp; Terpisah per BUMDes</span>
                    <span class="text-caption font-caption px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm">SAK Kemendesa v2.4</span>
                </div>
                <p class="font-body-md text-body-md text-on-surface-variant text-xs mt-0.5">
                    Akun dengan riwayat mutasi jurnal otomatis terkunci dari penghapusan permanen guna menjamin jejak audit keuangan. Akun ini hanya dapat dialihkan status menjadi nonaktif.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0 bg-surface-container-lowest px-space-md py-2 rounded-lg">
            <span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
            <span class="font-caption text-caption text-on-surface-variant">BUMDes ID: <strong class="text-on-surface font-body-semibold">{{ $bumdesCode }}</strong></span>
        </div>
    </div>

    <!-- Metric Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter">
        <!-- Card 1: Total Accounts -->
        <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Total Bagan Akun</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[18px]">account_balance_wallet</span>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-primary">{{ str_pad((string) $totalAccounts, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="font-caption text-caption text-on-surface-variant">Bagan Terdaftar</span>
            </div>
            <div class="mt-2 w-full bg-surface-container rounded-full h-1.5 overflow-hidden">
                <div class="bg-primary h-full rounded-full" style="width: 100%"></div>
            </div>
        </div>

        <!-- Card 2: Active Accounts -->
        <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Akun Aktif</span>
                <div class="w-8 h-8 rounded-lg bg-secondary-container/50 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[18px]">link</span>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-secondary">{{ str_pad((string) $activeAccounts, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="font-caption text-caption text-secondary font-label-md">Terhubung Jurnal</span>
            </div>
            <div class="mt-2 w-full bg-surface-container rounded-full h-1.5 overflow-hidden">
                <div class="bg-secondary h-full rounded-full" style="width: {{ $activePct }}%"></div>
            </div>
        </div>

        <!-- Card 3: Inactive Accounts -->
        <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Akun Nonaktif</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container-highest flex items-center justify-center text-outline">
                    <span class="material-symbols-outlined text-[18px]">archive</span>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-on-surface-variant">{{ str_pad((string) $inactiveAccounts, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="font-caption text-caption text-outline">Arsip Riwayat</span>
            </div>
            <div class="mt-2 w-full bg-surface-container rounded-full h-1.5 overflow-hidden">
                <div class="bg-outline h-full rounded-full" style="width: {{ $inactivePct }}%"></div>
            </div>
        </div>

        <!-- Card 4: Kemendesa Standard Compliance -->
        <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Kepatuhan Kemendesa</span>
                <div class="w-8 h-8 rounded-lg bg-secondary-container flex items-center justify-center text-on-secondary-container">
                    <span class="material-symbols-outlined text-[18px]">verified</span>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-on-surface">{{ $compliancePercentage }}%</span>
                <span class="font-caption text-caption text-secondary font-label-md">Terverifikasi Patuh</span>
            </div>
            <div class="mt-2 w-full bg-surface-container rounded-full h-1.5 overflow-hidden">
                <div class="bg-secondary h-full rounded-full" style="width: {{ $compliancePercentage }}%"></div>
            </div>
        </div>
    </div>

    <!-- Interactive Data Management Area -->
    <div class="rounded-xl bg-surface-container-lowest shadow-sm flex flex-col overflow-hidden">
        <!-- Category Filter Tabs -->
        <div class="px-space-md pt-space-md flex flex-wrap gap-2 overflow-x-auto">
            @foreach ($tabs as $catKey => $tabInfo)
                @php
                    $isCurrentTab = $activeCategory === (string) $catKey;
                @endphp
                <a class="category-tab h-10 px-4 rounded-lg font-body-semibold text-body-semibold transition-all flex items-center gap-2 {{ $isCurrentTab ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container' }}" href="{{ route('daftar-akun.index', array_filter(['category' => $catKey === 'ALL' ? null : $catKey, 'status' => $activeStatus === 'SEMUA' ? null : $activeStatus, 'search' => $searchQuery ?: null])) }}">
                    <span>{{ $tabInfo['label'] }}</span>
                    <span class="px-2 py-0.5 rounded-full text-caption font-caption {{ $isCurrentTab ? 'bg-surface-container-lowest/20 text-on-primary' : 'bg-surface-container-highest text-on-surface' }}">{{ $tabInfo['count'] }}</span>
                </a>
            @endforeach
        </div>

        <!-- Filter & Utility Subheader -->
        <form action="{{ route('daftar-akun.index') }}" class="p-space-md flex flex-col md:flex-row md:items-center justify-between gap-space-md bg-surface-container-low/40 mt-3" id="filterForm" method="GET">
            @if ($activeCategory !== 'ALL')
                <input name="category" type="hidden" value="{{ $activeCategory }}"/>
            @endif
            @if ($activeStatus !== 'SEMUA')
                <input name="status" type="hidden" value="{{ $activeStatus }}"/>
            @endif

            <div class="relative flex-1 max-w-lg">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">search</span>
                <input class="w-full h-11 pl-10 pr-4 bg-surface-container-lowest rounded-lg font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none shadow-sm" id="accountSearchInput" name="search" placeholder="Cari nama akun atau kode akun (misal: 1-101, Kas, Piutang)..." type="text" value="{{ $searchQuery }}"/>
            </div>

            <div class="flex items-center gap-space-sm">
                <div class="flex items-center bg-surface-container-lowest rounded-lg p-1 shadow-sm">
                    @foreach (['SEMUA' => 'Semua', 'AKTIF' => 'Aktif', 'NONAKTIF' => 'Nonaktif'] as $stKey => $stLabel)
                        @php $isStActive = $activeStatus === $stKey; @endphp
                        <a class="status-btn px-3 py-1.5 rounded font-label-sm text-label-sm transition-colors {{ $isStActive ? 'bg-primary text-on-primary' : 'text-on-surface-variant hover:text-on-surface' }}" href="{{ route('daftar-akun.index', array_filter(['category' => $activeCategory === 'ALL' ? null : $activeCategory, 'status' => $stKey === 'SEMUA' ? null : $stKey, 'search' => $searchQuery ?: null])) }}">
                            {{ $stLabel }}
                        </a>
                    @endforeach
                </div>

                <a class="h-11 px-3 rounded-lg bg-surface-container text-on-surface-variant font-label-sm text-label-sm hover:bg-surface-container-high transition-colors flex items-center gap-1.5" href="{{ route('daftar-akun.index') }}" title="Reset Filter">
                    <span class="material-symbols-outlined text-[18px]">restart_alt</span>
                    <span class="hidden sm:inline">Reset</span>
                </a>
            </div>
        </form>

        <!-- Table Container -->
        <div class="w-full overflow-x-auto">
            <table class="w-full text-left border-collapse" id="coaTable">
                <thead>
                    <tr class="bg-surface-container text-on-surface font-title-md text-caption uppercase tracking-wider h-11">
                        <th class="py-3 px-space-md">Kode Akun</th>
                        <th class="py-3 px-space-md">Nama Akun</th>
                        <th class="py-3 px-space-md">Kategori Akun</th>
                        <th class="py-3 px-space-md">Saldo Normal</th>
                        <th class="py-3 px-space-md">Penggunaan Jurnal</th>
                        <th class="py-3 px-space-md text-center">Status</th>
                        <th class="py-3 px-space-md text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container text-body-md font-body-md" id="coaTableBody">
                    @forelse ($accounts as $akun)
                        @php
                            $isInactive = $akun->status === 'NONAKTIF';
                            $isDebit = $akun->normal_balance === 'DEBIT';
                        @endphp
                        <tr class="coa-row hover:bg-surface-container-low transition-colors {{ $isInactive ? 'bg-surface-container-low/20' : '' }}" data-cat="{{ $akun->category }}" data-code="{{ $akun->code }}" data-status="{{ $akun->status }}">
                            <td class="py-3.5 px-space-md whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded font-mono font-semibold text-label-md {{ $isInactive ? 'bg-surface-container-high text-outline' : 'bg-surface-container-highest text-primary' }}">
                                    {{ $akun->code }}
                                </span>
                            </td>
                            <td class="py-3.5 px-space-md">
                                <div class="flex flex-col">
                                    <span class="font-body-semibold text-body-semibold {{ $isInactive ? 'text-outline line-through' : 'text-on-surface' }}">
                                        {{ $akun->name }}
                                    </span>
                                    <span class="text-caption font-caption {{ $isInactive ? 'text-outline' : 'text-on-surface-variant' }}">
                                        {{ $akun->description ?? '-' }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3.5 px-space-md whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-caption font-caption {{ $akun->category_badge_classes }}">
                                    {{ $akun->sub_category }}
                                </span>
                            </td>
                            <td class="py-3.5 px-space-md whitespace-nowrap">
                                <span class="font-body-semibold text-body-semibold {{ $isInactive ? 'text-outline' : ($isDebit ? 'text-primary' : 'text-tertiary') }}">
                                    {{ $isDebit ? 'Debit' : 'Kredit' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-space-md whitespace-nowrap">
                                <div class="flex items-center gap-1.5 {{ $isInactive ? 'text-outline' : 'text-on-surface-variant' }}">
                                    <span class="material-symbols-outlined text-[16px] {{ $isInactive ? '' : 'text-secondary' }}">
                                        {{ $isInactive ? 'history' : 'receipt_long' }}
                                    </span>
                                    <span class="font-label-md text-label-md">
                                        {{ $akun->journal_usage_count }} {{ $isInactive ? 'Transaksi Arsip' : 'Transaksi' }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3.5 px-space-md whitespace-nowrap text-center">
                                @if ($isInactive)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-caption font-caption bg-surface-container-highest text-outline font-label-md">Nonaktif</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-caption font-caption bg-secondary-container text-on-secondary-container font-label-md">Aktif</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-space-md whitespace-nowrap text-right">
                                @if(auth()->user()->role === 'admin')
                                    <span class="font-caption text-caption text-outline">Baca saja</span>
                                @else
                                <div class="flex items-center justify-end gap-1">
                                    <button
                                        class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-high transition-colors"
                                        data-id="{{ $akun->id }}"
                                        data-code="{{ $akun->code }}"
                                        data-name="{{ $akun->name }}"
                                        data-category="{{ $akun->category }}"
                                        data-balance="{{ $akun->normal_balance }}"
                                        data-status="{{ $akun->status }}"
                                        data-desc="{{ $akun->description ?? '' }}"
                                        data-locked="{{ $akun->is_system_locked ? '1' : '0' }}"
                                        data-update-url="{{ route('daftar-akun.update', $akun) }}"
                                        onclick="editAccountFromBtn(this)"
                                        title="Edit Akun"
                                        type="button">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>

                                    @if ($akun->is_system_locked)
                                        <div class="p-1.5 text-outline cursor-not-allowed" title="Terkunci Sistem (Akun Standar Inti)">
                                            <span class="material-symbols-outlined text-[18px]">lock</span>
                                        </div>
                                    @else
                                        <form action="{{ route('daftar-akun.toggle-status', $akun) }}" class="inline" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-high transition-colors" title="{{ $isInactive ? 'Aktifkan Kembali' : 'Nonaktifkan Akun' }}" type="submit">
                                                <span class="material-symbols-outlined text-[18px]">{{ $isInactive ? 'toggle_off' : 'toggle_on' }}</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="py-10 px-space-md text-center text-on-surface-variant" colspan="7">
                                Tidak ada bagan akun yang sesuai dengan filter pencarian saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Pagination Footer -->
        <div class="px-space-md py-3.5 bg-surface-container-low/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-caption font-caption text-on-surface-variant">
            <div>
                Menampilkan <strong class="text-on-surface font-body-semibold" id="visibleRowCount">{{ $accounts->count() }}</strong> dari <strong class="text-on-surface font-body-semibold">{{ $accounts->total() }}</strong> bagan akun terdaftar
            </div>
            <div class="flex items-center gap-1">
                @if ($accounts->onFirstPage())
                    <button class="w-8 h-8 rounded flex items-center justify-center text-outline opacity-50 cursor-not-allowed" disabled type="button">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </button>
                @else
                    <a class="w-8 h-8 rounded flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors" href="{{ $accounts->previousPageUrl() }}">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </a>
                @endif

                @foreach ($accounts->getUrlRange(1, $accounts->lastPage()) as $page => $url)
                    @if ($page == $accounts->currentPage())
                        <span class="px-3 py-1 rounded bg-primary text-on-primary font-label-sm font-semibold">{{ $page }}</span>
                    @else
                        <a class="px-3 py-1 rounded hover:bg-surface-container-high text-on-surface transition-colors" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($accounts->hasMorePages())
                    <a class="w-8 h-8 rounded flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors" href="{{ $accounts->nextPageUrl() }}">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </a>
                @else
                    <button class="w-8 h-8 rounded flex items-center justify-center text-outline opacity-50 cursor-not-allowed" disabled type="button">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Educational System Reference Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter">
        <div class="rounded-xl bg-surface-container-low p-space-md flex flex-col gap-2">
            <div class="flex items-center gap-2 text-primary font-title-md">
                <span class="material-symbols-outlined text-[20px]">account_tree</span>
                <span>Struktur Penomoran Akun</span>
            </div>
            <p class="font-body-md text-caption text-on-surface-variant">
                Standarisasi prefix memudahkan rekonsiliasi bulanan: <strong>1-XXX</strong> (Aset), <strong>2-XXX</strong> (Kewajiban), <strong>3-XXX</strong> (Modal/Ekuitas), <strong>4-XXX</strong> (Pendapatan Unit), dan <strong>5-XXX</strong> (Beban Operasional).
            </p>
        </div>
        <div class="rounded-xl bg-surface-container-low p-space-md flex flex-col gap-2">
            <div class="flex items-center gap-2 text-secondary font-title-md">
                <span class="material-symbols-outlined text-[20px]">sync_alt</span>
                <span>Jurnal Penutup Otomatis</span>
            </div>
            <p class="font-body-md text-caption text-on-surface-variant">
                Akun nominal kelompok 4 dan 5 akan ditutup ke Ikhtisar Laba Rugi (3-200) pada akhir periode pembukuan tahun anggaran berjalan desa.
            </p>
        </div>
        <div class="rounded-xl bg-surface-container-low p-space-md flex flex-col gap-2">
            <div class="flex items-center gap-2 text-tertiary font-title-md">
                <span class="material-symbols-outlined text-[20px]">verified_user</span>
                <span>Validitas SAK-ETAP</span>
            </div>
            <p class="font-body-md text-caption text-on-surface-variant">
                Setiap akun baru diverifikasi formatnya terhadap pedoman tata kelola keuangan BUMDes Peraturan Pemerintah No. 11 Tahun 2021.
            </p>
        </div>
    </div>
</div>

<!-- Modal Form: Tambah / Edit Akun Baru -->
<div class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-primary/40 backdrop-blur-sm" id="accountModal">
    <div class="w-full max-w-xl rounded-xl bg-surface-container-lowest shadow-2xl overflow-hidden flex flex-col">
        <!-- Modal Header -->
        <div class="px-space-lg py-4 bg-surface-container flex items-center justify-between">
            <div class="flex items-center gap-space-sm">
                <div class="w-8 h-8 rounded-lg bg-primary text-on-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]" id="modalIcon">playlist_add</span>
                </div>
                <div class="flex flex-col">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface" id="modalTitle">Tambah Akun Baru</h2>
                    <span class="font-caption text-caption text-on-surface-variant">Bagan Akun Keuangan BUMDes</span>
                </div>
            </div>
            <button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-highest transition-colors" onclick="closeAccountModal()" type="button">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <!-- Modal Form Body -->
        <form action="{{ route('daftar-akun.store') }}" class="p-space-lg space-y-4" id="accountForm" method="POST">
            @csrf
            <input disabled id="formMethodField" name="_method" type="hidden" value="PUT"/>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-1 flex flex-col">
                    <label class="font-label-md text-label-md text-on-surface mb-1" for="accountCategorySelect">Kategori Akun <span class="text-error">*</span></label>
                    <select class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:bg-surface-container-lowest" id="accountCategorySelect" name="category" onchange="updateCodePrefix()" required>
                        <option value="1">1 - Aset</option>
                        <option value="2">2 - Kewajiban</option>
                        <option value="3">3 - Ekuitas</option>
                        <option value="4">4 - Pendapatan</option>
                        <option value="5">5 - Beban</option>
                    </select>
                </div>
                <div class="sm:col-span-2 flex flex-col">
                    <label class="font-label-md text-label-md text-on-surface mb-1" for="accountCodeInput">Kode Akun <span class="text-error">*</span></label>
                    <div class="flex items-center">
                        <span class="h-11 px-3 rounded-l-lg bg-surface-container-high text-primary font-mono font-semibold flex items-center justify-center" id="codePrefix">1-</span>
                        <input class="w-full h-11 px-3 rounded-r-lg bg-surface-container-low font-mono font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest" id="accountCodeInput" maxlength="3" name="sub_code" pattern="[0-9]{3}" placeholder="103" required type="text"/>
                    </div>
                    <span class="font-caption text-caption text-outline mt-1">Gunakan 3 digit penomoran sub-akun</span>
                </div>
            </div>

            <div class="flex flex-col">
                <label class="font-label-md text-label-md text-on-surface mb-1" for="accountNameInput">Nama Akun <span class="text-error">*</span></label>
                <input class="w-full h-11 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest" id="accountNameInput" name="name" placeholder="Contoh: Piutang Retribusi Dusun 04" required type="text"/>
            </div>

            <!-- Saldo Normal Radio -->
            <div class="flex flex-col">
                <label class="font-label-md text-label-md text-on-surface mb-1.5">Saldo Normal <span class="text-error">*</span></label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center gap-2 p-3 rounded-lg bg-surface-container-low cursor-pointer hover:bg-surface-container transition-colors">
                        <input checked class="accent-primary w-4 h-4 cursor-pointer" id="balanceDebit" name="normal_balance" type="radio" value="DEBIT"/>
                        <div class="flex flex-col">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Debit</span>
                            <span class="font-caption text-caption text-outline">Bertambah di sisi Debit</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2 p-3 rounded-lg bg-surface-container-low cursor-pointer hover:bg-surface-container transition-colors">
                        <input class="accent-primary w-4 h-4 cursor-pointer" id="balanceKredit" name="normal_balance" type="radio" value="KREDIT"/>
                        <div class="flex flex-col">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Kredit</span>
                            <span class="font-caption text-caption text-outline">Bertambah di sisi Kredit</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Status Akun Radio -->
            <div class="flex flex-col" id="statusRadioGroup">
                <label class="font-label-md text-label-md text-on-surface mb-1.5">Status Awal</label>
                <div class="flex items-center gap-4 flex-wrap">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input checked class="accent-secondary w-4 h-4 cursor-pointer" id="statusAktif" name="status" type="radio" value="AKTIF"/>
                        <span class="font-body-md text-body-md text-on-surface">Aktif (Dapat digunakan transaksi)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input class="accent-secondary w-4 h-4 cursor-pointer" id="statusNonaktif" name="status" type="radio" value="NONAKTIF"/>
                        <span class="font-body-md text-body-md text-on-surface">Nonaktif (Arsip)</span>
                    </label>
                </div>
            </div>

            <div class="flex flex-col">
                <label class="font-label-md text-label-md text-on-surface mb-1" for="accountDescInput">Catatan / Deskripsi Akun</label>
                <textarea class="w-full p-3 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest resize-none" id="accountDescInput" name="description" placeholder="Uraikan fungsi rekening atau spesifikasi pencatatannya..." rows="2"></textarea>
            </div>

            <!-- Modal Action Buttons -->
            <div class="pt-3 flex items-center justify-end gap-space-sm">
                <button class="h-11 px-5 rounded-lg bg-surface-container-high text-on-surface font-body-semibold text-body-semibold hover:bg-surface-container-highest transition-colors" onclick="closeAccountModal()" type="button">
                    Batal
                </button>
                <button class="h-11 px-6 rounded-lg bg-primary text-on-primary font-body-semibold text-body-semibold shadow-md hover:bg-primary/90 transition-all flex items-center gap-2" type="submit">
                    <span class="material-symbols-outlined text-[18px]">check</span>
                    <span id="submitBtnText">Simpan Akun Baru</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Simple Toast Notification Container -->
<div class="fixed bottom-6 right-6 z-50 hidden transform transition-all duration-300" id="toastNotification">
    <div class="px-4 py-3 rounded-lg bg-primary text-on-primary shadow-xl flex items-center gap-2">
        <span class="material-symbols-outlined text-[20px] text-secondary-container">check_circle</span>
        <span class="font-body-semibold text-body-semibold" id="toastMessage">Operasi akun berhasil dilakukan.</span>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const storeUrl = @json(route('daftar-akun.store'));

    function showToast(message) {
        const toast = document.getElementById('toastNotification');
        const toastText = document.getElementById('toastMessage');
        toastText.textContent = message;
        toast.classList.remove('hidden');
        setTimeout(() => {
            toast.classList.add('hidden');
        }, 3500);
    }

    function updateCodePrefix() {
        const cat = document.getElementById('accountCategorySelect').value;
        document.getElementById('codePrefix').textContent = cat + '-';
        if (cat === '1' || cat === '5') {
            document.getElementById('balanceDebit').checked = true;
        } else {
            document.getElementById('balanceKredit').checked = true;
        }
    }

    function openAddAccountModal() {
        const form = document.getElementById('accountForm');
        form.action = storeUrl;
        document.getElementById('formMethodField').disabled = true;

        document.getElementById('modalTitle').textContent = 'Tambah Akun Baru';
        document.getElementById('modalIcon').textContent = 'playlist_add';
        document.getElementById('submitBtnText').textContent = 'Simpan Akun Baru';

        form.reset();
        document.getElementById('accountCodeInput').readOnly = false;
        document.getElementById('accountCodeInput').classList.remove('opacity-60', 'cursor-not-allowed');
        document.getElementById('accountCategorySelect').disabled = false;
        document.getElementById('statusAktif').checked = true;
        document.getElementById('statusNonaktif').disabled = false;

        updateCodePrefix();
        document.getElementById('accountModal').classList.remove('hidden');
    }

    function editAccountFromBtn(btn) {
        const code = btn.dataset.code;
        const name = btn.dataset.name;
        const category = btn.dataset.category;
        const balance = btn.dataset.balance;
        const status = btn.dataset.status;
        const desc = btn.dataset.desc;
        const isLocked = btn.dataset.locked === '1';
        const updateUrl = btn.dataset.updateUrl;

        const form = document.getElementById('accountForm');
        form.action = updateUrl;
        document.getElementById('formMethodField').disabled = false;

        document.getElementById('modalTitle').textContent = 'Edit Akun: ' + code;
        document.getElementById('modalIcon').textContent = 'edit';
        document.getElementById('submitBtnText').textContent = 'Perbarui Akun';

        document.getElementById('accountCategorySelect').value = category;
        document.getElementById('codePrefix').textContent = category + '-';

        const parts = code.split('-');
        const codeInput = document.getElementById('accountCodeInput');
        codeInput.value = parts[1] || '';
        codeInput.readOnly = isLocked;
        if (isLocked) {
            codeInput.classList.add('opacity-60', 'cursor-not-allowed');
        } else {
            codeInput.classList.remove('opacity-60', 'cursor-not-allowed');
        }
        document.getElementById('accountCategorySelect').disabled = isLocked;

        document.getElementById('accountNameInput').value = name;
        document.getElementById('accountDescInput').value = desc;

        if (balance === 'DEBIT') {
            document.getElementById('balanceDebit').checked = true;
        } else {
            document.getElementById('balanceKredit').checked = true;
        }

        if (status === 'NONAKTIF') {
            document.getElementById('statusNonaktif').checked = true;
        } else {
            document.getElementById('statusAktif').checked = true;
        }
        document.getElementById('statusNonaktif').disabled = isLocked;

        document.getElementById('accountModal').classList.remove('hidden');
    }

    function closeAccountModal() {
        document.getElementById('accountModal').classList.add('hidden');
    }

    // Debounce pencarian server-side agar mendukung pencarian across 48 akun sekaligus
    (function () {
        const searchInput = document.getElementById('accountSearchInput');
        const filterForm = document.getElementById('filterForm');
        let timer = null;

        if (searchInput && filterForm) {
            searchInput.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    filterForm.submit();
                }, 450);
            });
        }

        @if (session('toast_message'))
            showToast(@json(session('toast_message')));
        @endif
    })();
</script>
@endpush
