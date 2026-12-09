@extends('layouts.app-akun')

@section('title', 'Transaksi Keuangan — Desa Tirta App')

@section('content')
<div class="flex flex-col w-full">
    <!-- Flash Alert Messages -->
    @if(session('success'))
        <div class="mb-space-md rounded-xl bg-secondary-container text-on-secondary-fixed px-4 py-3 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[20px]">check_circle</span>
                <span class="font-body-semibold text-body-semibold">{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-on-surface-variant hover:text-on-surface">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="mb-space-md rounded-xl bg-error-container text-on-error-container px-4 py-3 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-error text-[20px]">error</span>
                <span class="font-body-semibold text-body-semibold">
                    {{ session('error') ?? $errors->first() }}
                </span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-on-error-container hover:opacity-75">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    <!-- Top Navigation & Header Row -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col min-w-0">
            <div class="flex items-center gap-space-sm mb-1.5 flex-wrap">
                <span class="font-caption text-caption text-on-surface-variant flex items-center gap-1">
                    <span class="material-symbols-outlined text-[15px] text-outline">home</span>
                    Beranda
                </span>
                <span class="text-outline-variant font-caption text-caption">/</span>
                <span class="font-caption text-caption text-on-surface-variant">Operasional</span>
                <span class="text-outline-variant font-caption text-caption">/</span>
                <span class="font-caption text-caption font-body-semibold text-primary">Transaksi Keuangan</span>
                <span class="ml-space-xs inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold tracking-wide">
                    <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                    UC-09 Transaksi
                </span>
            </div>
            <div class="flex items-baseline gap-space-md flex-wrap">
                <h1 class="font-display-lg text-display-lg text-on-surface tracking-tight">Transaksi Keuangan</h1>
                <span class="font-caption text-caption text-outline">Buku Kas Besar Unit Terpadu</span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1 max-w-3xl">
                Kelola dan pantau seluruh arus kas masuk, pengeluaran operasional, dan mutasi antar unit usaha BUMDes Tirta Mandiri Sejahtera secara real-time.
            </p>
        </div>

        <!-- Actions CTA Group -->
        <div class="flex items-center gap-space-sm shrink-0 self-start lg:self-center relative">
            <div class="relative inline-block" id="export-dropdown-wrapper">
                <button onclick="toggleExportMenu()"
                        class="inline-flex items-center justify-center gap-2 h-11 px-4 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold transition-all shadow-sm"
                        type="button">
                    <span class="material-symbols-outlined text-[19px]">file_download</span>
                    <span>Ekspor XLS / PDF</span>
                </button>
                <div id="export-menu" class="hidden absolute right-0 mt-2 w-48 rounded-xl bg-surface-container-lowest shadow-lg border border-outline-variant/40 py-1.5 z-30">
                    <a href="{{ route('transaksi-keuangan.export.xls') }}"
                       class="flex items-center gap-2 px-4 py-2 text-body-md text-on-surface hover:bg-surface-container-low transition-colors">
                        <span class="material-symbols-outlined text-[18px] text-primary">table_view</span>
                        <span>Unduh Excel (.CSV)</span>
                    </a>
                    <a href="{{ route('transaksi-keuangan.export.pdf') }}"
                       target="_blank"
                       class="flex items-center gap-2 px-4 py-2 text-body-md text-on-surface hover:bg-surface-container-low transition-colors">
                        <span class="material-symbols-outlined text-[18px] text-error">picture_as_pdf</span>
                        <span>Cetak Laporan PDF</span>
                    </a>
                </div>
            </div>

            @if(in_array(auth()->user()->role, ['pengelola', 'admin']))
            <a href="{{ route('transaksi-keuangan.create') }}"
               class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold transition-all shadow-md active:scale-[0.98]">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>+ Tambah Transaksi</span>
            </a>
            @endif
        </div>
    </div>

    <!-- Metric Summary Bento Cards (4 Cards Grid) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md mb-space-lg">
        <!-- Metric 1: Total Pemasukan -->
        <div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col justify-between group hover:shadow-md transition-shadow">
            <div class="absolute -right-6 -bottom-6 w-24 h-24 rounded-full bg-secondary-container/40 pointer-events-none"></div>
            <div class="flex items-start justify-between">
                <div class="flex flex-col">
                    <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider font-semibold">Total Pemasukan (Okt)</span>
                    <span class="font-metric-lg text-metric-lg text-on-surface font-bold mt-1 tracking-tight">
                        Rp {{ number_format($summary['total_pemasukan'], 0, ',', '.') }}
                    </span>
                </div>
                <div class="w-10 h-10 rounded-lg bg-secondary-container flex items-center justify-center text-primary shrink-0 shadow-sm">
                    <span class="material-symbols-outlined text-[22px]">arrow_downward_alt</span>
                </div>
            </div>
            <div class="flex items-center gap-2 mt-4 pt-2">
                <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-surface-container-high text-primary font-label-sm text-label-sm font-semibold">
                    <span class="material-symbols-outlined text-[14px]">trending_up</span>
                    +12.4%
                </span>
                <span class="font-caption text-caption text-on-surface-variant">vs bulan sebelumnya</span>
            </div>
        </div>

        <!-- Metric 2: Total Pengeluaran -->
        <div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col justify-between group hover:shadow-md transition-shadow">
            <div class="absolute -right-6 -bottom-6 w-24 h-24 rounded-full bg-tertiary-fixed/30 pointer-events-none"></div>
            <div class="flex items-start justify-between">
                <div class="flex flex-col">
                    <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider font-semibold">Total Pengeluaran (Okt)</span>
                    <span class="font-metric-lg text-metric-lg text-tertiary font-bold mt-1 tracking-tight">
                        Rp {{ number_format($summary['total_pengeluaran'], 0, ',', '.') }}
                    </span>
                </div>
                <div class="w-10 h-10 rounded-lg bg-tertiary-fixed flex items-center justify-center text-tertiary shrink-0 shadow-sm">
                    <span class="material-symbols-outlined text-[22px]">arrow_upward_alt</span>
                </div>
            </div>
            <div class="flex items-center gap-2 mt-4 pt-2">
                <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-surface-container-high text-tertiary font-label-sm text-label-sm font-semibold">
                    <span class="material-symbols-outlined text-[14px]">pie_chart</span>
                    {{ $summary['rasio_beban'] }}%
                </span>
                <span class="font-caption text-caption text-on-surface-variant">rasio beban atas kas masuk</span>
            </div>
        </div>

        <!-- Metric 3: Saldo Bersih Operasional -->
        <div class="relative overflow-hidden rounded-xl bg-primary text-on-primary p-space-md shadow-md flex flex-col justify-between group hover:bg-primary-container transition-colors">
            <div class="flex items-start justify-between">
                <div class="flex flex-col">
                    <span class="font-caption text-caption text-primary-fixed uppercase tracking-wider font-semibold">Saldo Bersih Berjalan</span>
                    <span class="font-metric-lg text-metric-lg text-on-primary font-bold mt-1 tracking-tight">
                        Rp {{ number_format($summary['saldo_bersih'], 0, ',', '.') }}
                    </span>
                </div>
                <div class="w-10 h-10 rounded-lg bg-surface-container-lowest/15 flex items-center justify-center text-primary-fixed shrink-0 backdrop-blur-sm">
                    <span class="material-symbols-outlined text-[22px]">account_balance_wallet</span>
                </div>
            </div>
            <div class="flex items-center gap-2 mt-4 pt-2 text-primary-fixed">
                <span class="inline-flex items-center gap-1 font-label-sm text-label-sm font-medium">
                    <span class="material-symbols-outlined text-[16px]">verified</span>
                    Surplus operasional aman
                </span>
            </div>
        </div>

        <!-- Metric 4: Volume & Audit Log Status -->
        <div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col justify-between group hover:shadow-md transition-shadow">
            <div class="flex items-start justify-between">
                <div class="flex flex-col">
                    <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider font-semibold">Volume Transaksi</span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="font-metric-lg text-metric-lg text-on-surface font-bold tracking-tight">{{ $summary['total_entri'] }}</span>
                        <span class="font-body-md text-body-md text-on-surface-variant">Entri</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-surface-container-high flex items-center justify-center text-on-surface-variant shrink-0">
                    <span class="material-symbols-outlined text-[22px]">receipt_long</span>
                </div>
            </div>
            <div class="flex items-center justify-between mt-4 pt-2">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-error"></span>
                    <span class="font-label-sm text-label-sm font-semibold text-error">{{ $summary['total_dibatalkan'] }} Dibatalkan</span>
                </div>
                <span class="font-caption text-caption text-outline">Audit Trail Aktif</span>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar Toolbar Panel -->
    <form action="{{ route('transaksi-keuangan.index') }}" method="GET" id="filter-form" class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm mb-space-md flex flex-col gap-space-sm">
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <div class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-space-sm">
            <!-- Search Bar with SLA Indicator -->
            <div class="relative flex-1 min-w-[280px]">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-outline">
                    <span class="material-symbols-outlined text-[20px]">search</span>
                </div>
                <input class="w-full h-11 pl-10 pr-24 rounded-lg bg-surface-container-low font-body-md text-body-md text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none transition-all shadow-inner"
                       id="trx-search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari nomor transaksi (TRX-...) atau keterangan transaksi..."
                       type="text"/>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[11px] font-semibold bg-surface-container text-on-surface-variant">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                        &lt;10s SLA
                    </span>
                </div>
            </div>

            <!-- Quick Action Filter Triggers -->
            <div class="flex items-center gap-space-xs overflow-x-auto pb-1 xl:pb-0">
                <select name="unit" onchange="this.form.submit()" class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface font-label-md text-label-md focus:outline-none cursor-pointer">
                    <option value="">Semua Unit Usaha</option>
                    @foreach($unitUsahas as $unit)
                        <option value="{{ $unit->kode_unit }}" {{ request('unit') === $unit->kode_unit ? 'selected' : '' }}>
                            {{ $unit->nama_unit }}
                        </option>
                    @endforeach
                </select>

                <select name="periode" onchange="this.form.submit()" class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface font-label-md text-label-md focus:outline-none cursor-pointer">
                    <option value="all" {{ request('periode', 'all') === 'all' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="month" {{ request('periode') === 'month' ? 'selected' : '' }}>Bulan Ini ({{ $latestMonthLabel }})</option>
                    <option value="today" {{ request('periode') === 'today' ? 'selected' : '' }}>Hari Ini</option>
                    <option value="7days" {{ request('periode') === '7days' ? 'selected' : '' }}>7 Hari Terakhir</option>
                </select>

                <select name="jenis_arus" onchange="this.form.submit()" class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface font-label-md text-label-md focus:outline-none cursor-pointer">
                    <option value="">Semua Jenis Arus</option>
                    <option value="in" {{ request('jenis_arus') === 'in' ? 'selected' : '' }}>Pemasukan (+)</option>
                    <option value="out" {{ request('jenis_arus') === 'out' ? 'selected' : '' }}>Pengeluaran (-)</option>
                </select>

                <select name="status" onchange="this.form.submit()" class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface font-label-md text-label-md focus:outline-none cursor-pointer">
                    <option value="">Semua Status</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Selesai / Terverifikasi</option>
                    <option value="voided" {{ request('status') === 'voided' ? 'selected' : '' }}>Dibatalkan (Voided)</option>
                </select>

                <button type="submit" class="h-11 w-11 shrink-0 rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface flex items-center justify-center transition-colors" title="Segarkan Data">
                    <span class="material-symbols-outlined text-[19px]">refresh</span>
                </button>

                <a href="{{ route('transaksi-keuangan.index') }}" class="h-11 px-3 shrink-0 rounded-lg text-on-surface-variant hover:text-error hover:bg-error-container/30 font-label-sm text-label-sm font-semibold transition-colors flex items-center gap-1" title="Reset Semua Filter">
                    <span class="material-symbols-outlined text-[17px]">filter_alt_off</span>
                    <span>Reset</span>
                </a>
            </div>
        </div>

        <!-- Active Filter Tags Row -->
        <div class="flex items-center gap-2 pt-1 flex-wrap">
            <span class="font-caption text-caption text-outline">Filter Aktif:</span>

            @if($selectedUnit)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                    <span>Unit: {{ $selectedUnit->nama_unit }}</span>
                    <a href="{{ route('transaksi-keuangan.index', request()->except(['unit', 'page'])) }}" class="hover:text-error flex items-center">
                        <span class="material-symbols-outlined text-[14px]">close</span>
                    </a>
                </span>
            @endif

            @if(request('periode') && request('periode') !== 'all')
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                    <span>Periode: {{ request('periode') === 'month' ? $latestMonthLabel : ucfirst(request('periode')) }}</span>
                    <a href="{{ route('transaksi-keuangan.index', request()->except(['periode', 'page'])) }}" class="hover:text-error flex items-center">
                        <span class="material-symbols-outlined text-[14px]">close</span>
                    </a>
                </span>
            @endif

            @if(request('jenis_arus'))
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                    <span>Arus: {{ request('jenis_arus') === 'in' ? 'Pemasukan (+)' : 'Pengeluaran (-)' }}</span>
                    <a href="{{ route('transaksi-keuangan.index', request()->except(['jenis_arus', 'page'])) }}" class="hover:text-error flex items-center">
                        <span class="material-symbols-outlined text-[14px]">close</span>
                    </a>
                </span>
            @endif

            @if(request('status'))
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                    <span>Status: {{ request('status') === 'success' ? 'Selesai' : 'Dibatalkan' }}</span>
                    <a href="{{ route('transaksi-keuangan.index', request()->except(['status', 'page'])) }}" class="hover:text-error flex items-center">
                        <span class="material-symbols-outlined text-[14px]">close</span>
                    </a>
                </span>
            @endif

            @if(!$selectedUnit && (!request('periode') || request('periode') === 'all') && !request('jenis_arus') && !request('status') && !request('search'))
                <span class="font-caption text-caption text-on-surface-variant italic">Tidak ada filter spesifik (Menampilkan seluruh buku kas)</span>
            @endif

            <span class="font-caption text-caption text-on-surface-variant ml-auto">
                Menampilkan {{ $transaksis->count() }} dari {{ $transaksis->total() }} entri
            </span>
        </div>
    </form>

    <!-- Primary Interactive Table Section -->
    <div class="rounded-xl bg-surface-container-lowest shadow-sm overflow-hidden flex flex-col mb-space-md">
        <div class="overflow-x-auto w-full">
            <table class="w-full text-left border-collapse min-w-[980px]">
                <thead>
                    <tr class="bg-surface-container-high/60 text-on-surface font-title-md text-[12px] tracking-wider uppercase">
                        <th class="py-3.5 pl-4 pr-2 font-semibold w-12 text-center">No</th>
                        <th class="py-3.5 px-3 font-semibold">ID &amp; Tanggal Transaksi</th>
                        <th class="py-3.5 px-3 font-semibold">Unit Usaha</th>
                        <th class="py-3.5 px-3 font-semibold">Jenis &amp; Kategori Akun</th>
                        <th class="py-3.5 px-4 font-semibold">Uraian / Keterangan</th>
                        <th class="py-3.5 px-3 font-semibold text-right">Nominal (Rp)</th>
                        <th class="py-3.5 px-3 font-semibold">Pencatat</th>
                        <th class="py-3.5 px-3 font-semibold text-center">Status</th>
                        <th class="py-3.5 pl-3 pr-4 font-semibold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-0 text-on-surface font-body-md text-body-md">
                    @forelse($transaksis as $index => $trx)
                        @php
                            $rowNumber = str_pad((string) ($transaksis->firstItem() + $index), 2, '0', STR_PAD_LEFT);
                            $isVoided = $trx->status === 'voided';
                            $isIncome = $trx->jenis_arus === 'in';
                            $rowBg = $isVoided
                                ? 'bg-error-container/10'
                                : ($index % 2 === 1 ? 'bg-surface-container-low/20' : '');
                        @endphp
                        <tr class="hover:bg-surface transition-colors {{ $rowBg }}">
                            <td class="py-4 pl-4 pr-2 text-center font-caption text-caption text-outline font-semibold">
                                {{ $rowNumber }}
                            </td>

                            <!-- ID & Tanggal Transaksi -->
                            <td class="py-4 px-3">
                                <div class="flex flex-col">
                                    <span class="font-body-semibold text-body-semibold {{ $isVoided ? 'text-error line-through' : ($index === 0 ? 'text-primary' : 'text-on-surface') }}">
                                        {{ $trx->nomor_transaksi }}
                                    </span>
                                    <span class="font-caption text-caption text-on-surface-variant flex items-center gap-1 mt-0.5">
                                        <span class="material-symbols-outlined text-[14px] text-outline">schedule</span>
                                        {{ $trx->tanggal_transaksi->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                </div>
                            </td>

                            <!-- Unit Usaha -->
                            <td class="py-4 px-3">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-surface-container-high font-body-semibold text-body-semibold text-on-surface text-[12px]">
                                    <span class="material-symbols-outlined text-[15px] {{ $trx->unitUsaha->warna_ikon ?? 'text-primary' }}">
                                        {{ $trx->unitUsaha->ikon ?? 'storefront' }}
                                    </span>
                                    {{ $trx->unitUsaha->nama_singkat ?? '-' }}
                                </span>
                            </td>

                            <!-- Jenis & Kategori Akun -->
                            <td class="py-4 px-3">
                                <div class="flex flex-col items-start gap-1">
                                    @if($isVoided)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-error-container text-error font-label-sm text-label-sm font-semibold">
                                            <span class="material-symbols-outlined text-[13px]">cancel</span>
                                            {{ $isIncome ? 'Pemasukan Dibatalkan' : 'Pengeluaran Dibatalkan' }}
                                        </span>
                                    @elseif($isIncome)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">
                                            <span class="material-symbols-outlined text-[13px]">south_west</span>
                                            Pemasukan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-tertiary-fixed text-tertiary font-label-sm text-label-sm font-semibold">
                                            <span class="material-symbols-outlined text-[13px]">north_east</span>
                                            Pengeluaran
                                        </span>
                                    @endif

                                    <span class="font-caption text-caption {{ $isVoided ? 'text-outline' : 'text-on-surface-variant' }} font-medium">
                                        {{ $trx->akunKeuangan->label_lengkap ?? '-' }}
                                    </span>
                                </div>
                            </td>

                            <!-- Uraian / Keterangan -->
                            <td class="py-4 px-4 max-w-xs">
                                @if($isVoided)
                                    <div class="flex flex-col">
                                        <p class="font-body-md text-body-md text-on-surface-variant line-through leading-snug">
                                            {{ $trx->uraian }}
                                        </p>
                                        @if($trx->alasan_pembatalan)
                                            <span class="font-caption text-caption text-error font-medium mt-0.5">
                                                *Alasan: {{ $trx->alasan_pembatalan }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <p class="font-body-md text-body-md text-on-surface leading-snug line-clamp-2">
                                        {{ $trx->uraian }}
                                    </p>
                                @endif
                            </td>

                            <!-- Nominal -->
                            <td class="py-4 px-3 text-right">
                                <span class="font-body-semibold text-body-semibold {{ $isVoided ? 'text-outline line-through' : ($isIncome ? 'text-primary' : 'text-tertiary') }} font-bold whitespace-nowrap">
                                    {{ $trx->nominal_formatted }}
                                </span>
                            </td>

                            <!-- Pencatat -->
                            <td class="py-4 px-3">
                                <div class="flex flex-col">
                                    <span class="font-body-semibold text-body-semibold text-on-surface leading-tight">{{ $trx->pencatat_nama }}</span>
                                    <span class="font-caption text-caption text-outline">{{ $trx->pencatat_jabatan }}</span>
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="py-4 px-3 text-center">
                                @if($isVoided)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-error-container text-error font-label-sm text-label-sm font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                                        Dibatalkan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                        Selesai
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-4 pl-3 pr-4 text-center">
                                <div class="inline-flex items-center justify-center gap-1">
                                    <a href="{{ route('transaksi-keuangan.show', $trx->nomor_transaksi) }}"
                                       class="w-8 h-8 rounded-lg flex items-center justify-center {{ $isVoided ? 'text-error hover:bg-error-container' : 'text-on-surface-variant hover:bg-surface-container-high hover:text-primary' }} transition-colors"
                                       title="Lihat Detail Transaksi">
                                        <span class="material-symbols-outlined text-[18px]">{{ $isVoided ? 'history' : 'visibility' }}</span>
                                    </a>
                                    @if(!$isVoided && in_array(auth()->user()->role, ['pengelola', 'admin']))
                                        <button onclick='openEditModal(@json($trx))'
                                                class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-high hover:text-primary transition-colors"
                                                title="Edit Transaksi (Pengelola BUMDes)"
                                                type="button">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </button>
                                        <button onclick='openVoidModal(@json($trx))'
                                                class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-error-container hover:text-error transition-colors"
                                                title="Batalkan Transaksi (Void)"
                                                type="button">
                                            <span class="material-symbols-outlined text-[18px]">block</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center">
                                <div class="flex flex-col items-center justify-center text-on-surface-variant">
                                    <span class="material-symbols-outlined text-[40px] text-outline mb-2">receipt_long</span>
                                    <p class="font-body-semibold text-body-semibold text-on-surface">Tidak ada data transaksi ditemukan</p>
                                    <p class="font-caption text-caption text-outline mt-1">Coba ubah kata kunci pencarian atau reset filter yang sedang aktif.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Bottom Controls / Pagination Bar -->
        <div class="p-space-md bg-surface-container-low/40 flex flex-col sm:flex-row items-center justify-between gap-space-sm">
            <div class="flex items-center gap-space-sm">
                <span class="font-caption text-caption text-on-surface-variant">Tampilkan:</span>
                <select onchange="changePerPage(this.value)" class="h-8 px-2 rounded bg-surface-container-lowest font-caption text-caption text-on-surface focus:outline-none cursor-pointer">
                    @foreach([5, 10, 25, 50] as $size)
                        <option value="{{ $size }}" {{ $perPage === $size ? 'selected' : '' }}>{{ $size }} baris</option>
                    @endforeach
                </select>
                <span class="font-caption text-caption text-outline">|</span>
                <span class="font-caption text-caption text-on-surface-variant font-medium">
                    Halaman {{ $transaksis->currentPage() }} dari {{ max($transaksis->lastPage(), 1) }} ({{ $transaksis->total() }} Total Data)
                </span>
            </div>

            <div class="flex items-center gap-1">
                {{-- First Page --}}
                @if($transaksis->onFirstPage())
                    <button class="w-8 h-8 rounded flex items-center justify-center text-outline bg-surface-container-high/40 cursor-not-allowed" disabled type="button">
                        <span class="material-symbols-outlined text-[18px]">keyboard_double_arrow_left</span>
                    </button>
                    <button class="w-8 h-8 rounded flex items-center justify-center text-outline bg-surface-container-high/40 cursor-not-allowed" disabled type="button">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </button>
                @else
                    <a href="{{ $transaksis->url(1) }}" class="w-8 h-8 rounded flex items-center justify-center bg-surface-container-lowest hover:bg-surface-container text-on-surface transition-colors">
                        <span class="material-symbols-outlined text-[18px]">keyboard_double_arrow_left</span>
                    </a>
                    <a href="{{ $transaksis->previousPageUrl() }}" class="w-8 h-8 rounded flex items-center justify-center bg-surface-container-lowest hover:bg-surface-container text-on-surface transition-colors">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </a>
                @endif

                {{-- Page Numbers --}}
                @for($page = 1; $page <= $transaksis->lastPage(); $page++)
                    @if($page == $transaksis->currentPage())
                        <span class="w-8 h-8 rounded flex items-center justify-center bg-primary text-on-primary font-body-semibold text-body-semibold text-[13px] shadow-sm">
                            {{ $page }}
                        </span>
                    @elseif($page <= 3 || $page == $transaksis->lastPage() || abs($page - $transaksis->currentPage()) <= 1)
                        <a href="{{ $transaksis->url($page) }}" class="w-8 h-8 rounded flex items-center justify-center bg-surface-container-lowest hover:bg-surface-container text-on-surface font-body-md text-body-md text-[13px] transition-colors">
                            {{ $page }}
                        </a>
                    @elseif($page == 4 && $transaksis->lastPage() > 4)
                        <span class="px-1 text-outline font-caption text-caption">...</span>
                    @endif
                @endfor

                {{-- Next & Last Page --}}
                @if($transaksis->hasMorePages())
                    <a href="{{ $transaksis->nextPageUrl() }}" class="w-8 h-8 rounded flex items-center justify-center bg-surface-container-lowest hover:bg-surface-container text-on-surface transition-colors">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </a>
                    <a href="{{ $transaksis->url($transaksis->lastPage()) }}" class="w-8 h-8 rounded flex items-center justify-center bg-surface-container-lowest hover:bg-surface-container text-on-surface transition-colors">
                        <span class="material-symbols-outlined text-[18px]">keyboard_double_arrow_right</span>
                    </a>
                @else
                    <button class="w-8 h-8 rounded flex items-center justify-center text-outline bg-surface-container-high/40 cursor-not-allowed" disabled type="button">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </button>
                    <button class="w-8 h-8 rounded flex items-center justify-center text-outline bg-surface-container-high/40 cursor-not-allowed" disabled type="button">
                        <span class="material-symbols-outlined text-[18px]">keyboard_double_arrow_right</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    <!-- Bottom Visual Info & Audit Policy Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-space-md">
        <!-- Audit Compliance & Role Access Policy -->
        <div class="lg:col-span-2 rounded-xl bg-surface-container-low p-space-md flex flex-col justify-between shadow-sm">
            <div>
                <div class="flex items-center gap-space-sm mb-space-sm">
                    <div class="w-8 h-8 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">security</span>
                    </div>
                    <div>
                        <h2 class="font-title-md text-title-md text-on-surface">Aturan Hak Akses &amp; Kepatuhan Audit (UC09 / UC10)</h2>
                        <p class="font-caption text-caption text-on-surface-variant">Protokol pencatatan keuangan desa sesuai Permendesa &amp; Standar Akuntansi ETAP</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-space-sm mt-3">
                    <div class="p-3 rounded-lg bg-surface-container-lowest">
                        <div class="flex items-center gap-1.5 text-primary mb-1">
                            <span class="material-symbols-outlined text-[17px]">manage_accounts</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface text-[13px]">Pengelola BUMDes (Bpk. Hartono)</span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
                            Memiliki wewenang penuh untuk mencatat transaksi kas baru, memperbarui entri yang belum diverifikasi, dan melakukan koreksi (void). Setiap pembatalan wajib menyertakan berita acara/catatan audit.
                        </p>
                    </div>
                    <div class="p-3 rounded-lg bg-surface-container-lowest">
                        <div class="flex items-center gap-1.5 text-secondary mb-1">
                            <span class="material-symbols-outlined text-[17px]">visibility</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface text-[13px]">Direktur BUMDes (Mode Read-Only)</span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
                            Memiliki akses penelusuran tak terbatas, penyaringan menyeluruh, ekspor laporan berkala, serta rekapitulasi audit trail tanpa hak mengubah nominal data yang tersimpan.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between pt-3 mt-3 text-on-surface-variant">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px] text-primary">fact_check</span>
                    <span class="font-caption text-caption">Semua transaksi yang dibatalkan tersimpan selamanya dalam log rekonsiliasi.</span>
                </div>
                <span class="font-caption text-caption text-outline font-semibold">Integritas 100% Terverifikasi</span>
            </div>
        </div>

        <!-- Quick Analytics Mini Widget -->
        <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-space-sm">
                    <span class="font-title-md text-title-md text-on-surface">Distribusi Kas per Unit</span>
                    <span class="font-caption text-caption text-outline">Bulan Berjalan</span>
                </div>

                <div class="space-y-3 mt-2">
                    @forelse($distribusiUnit as $item)
                        <div class="flex flex-col gap-1">
                            <div class="flex justify-between font-caption text-caption">
                                <span class="font-semibold text-on-surface">{{ $item['nama'] }}</span>
                                <span class="{{ $item['text'] }} font-bold">{{ $item['persen'] }}% ({{ $item['nominal'] }})</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden">
                                <div class="h-full {{ $item['bar'] }} rounded-full" style="width: {{ $item['persen'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 rounded-lg bg-surface-container-low text-center font-caption text-caption text-outline">
                            Belum ada pemasukan pada periode data terakhir.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="pt-3 mt-3 flex items-center justify-between">
                <span class="font-caption text-caption text-on-surface-variant">Siklus tutup buku:</span>
                <span class="font-caption text-caption font-semibold text-primary">{{ $tutupBukuLabel }}</span>
            </div>
        </div>
    </div>
</div>

<!-- Modal tambah transaksi -->
@if(in_array(auth()->user()->role, ['pengelola', 'admin']))
@include('transaksi-keuangan.partials.modal-create')
@endif
@endsection

@push('scripts')
<script>
    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    }

    function toggleExportMenu() {
        const menu = document.getElementById('export-menu');
        menu.classList.toggle('hidden');
    }

    document.addEventListener('click', function (e) {
        const wrapper = document.getElementById('export-dropdown-wrapper');
        const menu = document.getElementById('export-menu');
        if (wrapper && menu && !wrapper.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });

    function changePerPage(val) {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', val);
        url.searchParams.set('page', '1');
        window.location.href = url.toString();
    }

    function formatRupiah(angka) {
        return new Intl.NumberFormat('id-ID').format(angka);
    }

    function openDetailModal(trx) {
        document.getElementById('detail-nomor').textContent = trx.nomor_transaksi;
        document.getElementById('detail-tanggal').textContent = new Date(trx.tanggal_transaksi).toLocaleString('id-ID');
        document.getElementById('detail-unit').textContent = trx.unit_usaha ? trx.unit_usaha.nama_unit : '-';
        document.getElementById('detail-akun').textContent = trx.akun_keuangan ? `${trx.akun_keuangan.kode_akun} ${trx.akun_keuangan.nama_akun}` : '-';
        document.getElementById('detail-jenis').textContent = trx.jenis_arus === 'in' ? 'Pemasukan (+)' : 'Pengeluaran (-)';
        document.getElementById('detail-nominal').textContent = (trx.jenis_arus === 'in' ? '+ Rp ' : '- Rp ') + formatRupiah(trx.nominal);
        document.getElementById('detail-uraian').textContent = trx.uraian;
        document.getElementById('detail-pencatat').textContent = `${trx.pencatat_nama} (${trx.pencatat_jabatan})`;

        const statusBadge = document.getElementById('detail-status');
        const voidSection = document.getElementById('detail-void-info');

        if (trx.status === 'voided') {
            statusBadge.textContent = 'Dibatalkan (Voided)';
            statusBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full bg-error-container text-error font-label-sm font-semibold';
            voidSection.classList.remove('hidden');
            document.getElementById('detail-void-reason').textContent = trx.alasan_pembatalan || '-';
        } else {
            statusBadge.textContent = 'Selesai / Terverifikasi';
            statusBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm font-semibold';
            voidSection.classList.add('hidden');
        }

        const logList = document.getElementById('detail-audit-logs');
        logList.innerHTML = '';
        if (trx.audit_logs && trx.audit_logs.length > 0) {
            trx.audit_logs.forEach(log => {
                const li = document.createElement('li');
                li.className = 'p-2.5 rounded-lg bg-surface-container-low text-caption';
                li.innerHTML = `<div class="flex justify-between font-semibold text-on-surface">
                    <span>[${log.aksi}] ${log.aktor_nama} (${log.aktor_peran})</span>
                    <span class="text-outline">${new Date(log.created_at).toLocaleString('id-ID')}</span>
                </div>
                <p class="text-on-surface-variant mt-1">${log.catatan || ''}</p>`;
                logList.appendChild(li);
            });
        } else {
            logList.innerHTML = '<li class="text-caption text-outline">Tidak ada riwayat tambahan.</li>';
        }

        openModal('modal-detail');
    }

    function openEditModal(trx) {
        const form = document.getElementById('form-edit-transaksi');
        form.action = `/transaksi-keuangan/${trx.id}`;
        document.getElementById('edit-nomor-badge').textContent = trx.nomor_transaksi;
        document.getElementById('edit-unit').value = trx.unit_usaha_id;
        document.getElementById('edit-akun').value = trx.akun_keuangan_id;
        document.getElementById('edit-jenis').value = trx.jenis_arus;
        document.getElementById('edit-nominal').value = parseInt(trx.nominal, 10);
        document.getElementById('edit-uraian').value = trx.uraian;
        openModal('modal-edit');
    }

    function openVoidModal(trx) {
        const form = document.getElementById('form-void-transaksi');
        form.action = `/transaksi-keuangan/${trx.id}/void`;
        document.getElementById('void-nomor').textContent = trx.nomor_transaksi;
        document.getElementById('void-uraian').textContent = trx.uraian;
        document.getElementById('void-nominal').textContent = (trx.jenis_arus === 'in' ? '+ Rp ' : '- Rp ') + formatRupiah(trx.nominal);
        openModal('modal-void');
    }

    // SLA Search Input Debounce
    const searchInput = document.getElementById('trx-search');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                if (e.target.value.length >= 3 || e.target.value.length === 0) {
                    document.getElementById('filter-form').submit();
                }
            }, 500);
        });
    }
</script>
@endpush
