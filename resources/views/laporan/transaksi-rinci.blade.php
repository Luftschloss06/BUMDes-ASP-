@extends('layouts.app-akun')

@section('title', 'Laporan Transaksi Rinci')

@section('content')
<div class="flex flex-col w-full">
    <!-- Top Context & Action Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col gap-space-xs">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="flex items-center gap-space-xs text-on-surface-variant font-caption text-caption mb-1">
                <a class="hover:text-primary transition-colors" href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}">Beranda</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a class="hover:text-primary transition-colors" href="{{ route('laporan-laba-rugi') }}">Laporan Keuangan</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-primary font-semibold">Laporan Transaksi Rinci</span>
            </nav>

            <div class="flex flex-wrap items-center gap-space-sm">
                <span class="font-display-lg text-display-lg text-primary tracking-tight">Laporan Transaksi Rinci</span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold tracking-wide">
                    <span class="material-symbols-outlined text-[16px]">verified</span>
                    SAK-ETAP Kemendesa v2.4 (Buku Pembantu Pendukung Laba Rugi)
                </span>
            </div>

            <div class="flex items-center gap-2 text-on-surface-variant font-body-md text-body-md mt-0.5">
                <span class="font-semibold text-primary">{{ $profileName }}</span>
                <span class="w-1.5 h-1.5 rounded-full bg-outline-variant"></span>
                <span>{{ $profileLocation }}</span>
                <span class="w-1.5 h-1.5 rounded-full bg-outline-variant"></span>
                <span class="text-caption text-secondary">Periode Terpilih: {{ $activePeriod['periode_text'] }}</span>
                <span class="text-caption text-on-surface-variant">Data terbaru: {{ $dataUpdatedAt }}</span>
            </div>

            <p class="font-body-md text-body-md text-on-surface-variant max-w-4xl mt-1">
                Rincian catatan mutasi transaksi debit dan kredit per unit usaha sebagai lampiran sah pembuktian Laporan Laba Rugi pada Musyawarah Desa (Musdes).
            </p>
        </div>

        <!-- Read-Only Action Buttons -->
        <div class="flex items-center gap-space-sm shrink-0 self-start lg:self-center no-print">
            <button class="h-11 px-space-md rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold flex items-center gap-2 transition-all shadow-sm" onclick="window.print()" type="button">
                <span class="material-symbols-outlined text-[20px] text-primary">picture_as_pdf</span>
                <span>Cetak Berita Acara</span>
            </button>
            <a href="{{ route('laporan-transaksi-rinci.ekspor', request()->query()) }}" class="h-11 px-space-md rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold flex items-center gap-2 transition-all shadow-sm active:scale-95">
                <span class="material-symbols-outlined text-[20px]">table_view</span>
                <span>Ekspor CSV (Excel)</span>
            </a>
        </div>
    </div>

    <!-- Reconciliation Alert Banner -->
    <div class="bg-surface-container-low rounded-xl p-space-md mb-space-lg shadow-sm flex items-start gap-space-md">
        <div class="w-10 h-10 rounded-lg bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]">policy</span>
        </div>
        <div class="flex-1 flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm">
            <div class="flex flex-col">
                <span class="font-title-md text-title-md text-primary font-semibold flex items-center gap-2">
                    Integritas Pembukuan &amp; Rekonsiliasi SAK-ETAP
                    <span class="w-2 h-2 rounded-full bg-secondary animate-ping"></span>
                </span>
                <p class="font-body-md text-body-md text-on-surface-variant mt-0.5">
                    Nilai pemasukan dan pengeluaran dihitung langsung dari transaksi pada periode terpilih. Transaksi dengan status <em>Dibatalkan (Void)</em> tetap diaudit dan direkam namun dikecualikan dari kalkulasi subtotal.
                </p>
            </div>
            <div class="flex items-center gap-2 bg-surface-container-lowest px-3 py-1.5 rounded-lg shrink-0">
                <span class="material-symbols-outlined text-secondary text-[18px]">lock</span>
                <span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Read-Only Mode: Pengelola</span>
            </div>
        </div>
    </div>

    <!-- KPI Metric Summary Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md mb-space-lg">
        <!-- Metric 1: Total Pemasukan Valid -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider font-semibold">Total Pemasukan Valid</span>
                <div class="w-8 h-8 rounded-lg bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">south_west</span>
                </div>
            </div>
            <div>
                <div class="font-metric-lg text-metric-lg text-primary font-bold tracking-tight">Rp {{ number_format($kpi['pemasukan_valid'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 text-secondary font-caption text-caption mt-1">
                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                    <span>Dihitung dari transaksi periode terpilih</span>
                </div>
            </div>
        </div>

        <!-- Metric 2: Total Pengeluaran Beban -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider font-semibold">Total Beban &amp; Biaya</span>
                <div class="w-8 h-8 rounded-lg bg-tertiary-fixed text-on-tertiary-fixed flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">north_east</span>
                </div>
            </div>
            <div>
                <div class="font-metric-lg text-metric-lg text-tertiary-container font-bold tracking-tight">Rp {{ number_format($kpi['pengeluaran_beban'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 text-tertiary font-caption text-caption mt-1">
                    <span class="material-symbols-outlined text-[16px]">sync_alt</span>
                    <span>Beban Operasional, Listrik &amp; Material</span>
                </div>
            </div>
        </div>

        <!-- Metric 3: Surplus Laba Bersih -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider font-semibold">Surplus Laba Bersih</span>
                <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-caption text-caption font-semibold">{{ $kpi['margin_persen'] }}</span>
            </div>
            <div>
                <div class="font-metric-lg text-metric-lg text-secondary font-bold tracking-tight">Rp {{ number_format($kpi['surplus_bersih'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 text-on-surface-variant font-caption text-caption mt-1">
                    <span class="material-symbols-outlined text-[16px] text-secondary">trending_up</span>
                    <span>Selisih pemasukan dan pengeluaran valid</span>
                </div>
            </div>
        </div>

        <!-- Metric 4: Volume Transaksi & Audit -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider font-semibold">Integritas Entri Data</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container-high text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">fact_check</span>
                </div>
            </div>
            <div>
                <div class="flex items-baseline gap-2">
                    <span class="font-metric-lg text-metric-lg text-primary font-bold">{{ $kpi['entri_valid'] }}</span>
                    <span class="font-body-md text-body-md text-secondary font-medium">Valid</span>
                    <span class="text-outline">/</span>
                    <span class="font-metric-md text-metric-md text-error font-bold">{{ $kpi['entri_void'] }}</span>
                    <span class="font-body-md text-body-md text-error font-medium">Dibatalkan</span>
                </div>
                <div class="flex items-center gap-1.5 text-on-surface-variant font-caption text-caption mt-1">
                    <span class="material-symbols-outlined text-[16px]">history_edu</span>
                    <span>Status transaksi tercatat</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Interactive Filter Workspace -->
    <form method="GET" action="{{ route('laporan-transaksi-rinci') }}" class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm mb-space-lg no-print">
        @if($searchQuery !== '')
            <input type="hidden" name="q" value="{{ $searchQuery }}"/>
        @endif
        <input type="hidden" name="period_mode" id="period_mode_input" value="{{ $periodMode }}"/>

        <!-- Period Navigation Chips -->
        <div class="flex flex-wrap items-center justify-between gap-space-sm pb-space-md">
            <div class="flex items-center gap-1 bg-surface-container p-1 rounded-lg">
                @foreach($periodTabs as $key => $tab)
                    <button
                        type="submit"
                        onclick="document.getElementById('period_mode_input').value='{{ $key }}'"
                        class="px-4 py-1.5 rounded font-label-md text-label-md transition-colors {{ $periodMode === $key ? 'bg-primary text-on-primary font-semibold shadow-xs' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-2 text-caption font-caption text-on-surface-variant">
                <span class="material-symbols-outlined text-[18px] text-secondary">calendar_month</span>
                <span>Rentang Aktif: <strong>{{ $activePeriod['range'] }}</strong></span>
            </div>
        </div>

        <!-- Filter Fields Form -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-space-md pt-space-sm items-end">
            <!-- Filter 1: Unit Usaha -->
            <div class="md:col-span-4 flex flex-col gap-1.5">
                <label class="font-label-md text-label-md text-on-surface font-semibold flex items-center gap-1.5" for="filter-unit">
                    <span class="material-symbols-outlined text-[16px] text-primary">store</span>
                    Unit Usaha BUMDes
                </label>
                <div class="relative">
                    <select name="unit" class="w-full h-11 pl-3.5 pr-10 bg-surface-container-lowest text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary shadow-xs appearance-none cursor-pointer" id="filter-unit">
                        @foreach($unitOptions as $unitKey => $unitLabel)
                            <option value="{{ $unitKey }}" {{ $selectedUnit === $unitKey ? 'selected' : '' }}>{{ $unitLabel }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[20px]">arrow_drop_down</span>
                </div>
            </div>

            <!-- Filter 2: Jenis Transaksi -->
            <div class="md:col-span-3 flex flex-col gap-1.5">
                <label class="font-label-md text-label-md text-on-surface font-semibold flex items-center gap-1.5" for="filter-jenis">
                    <span class="material-symbols-outlined text-[16px] text-primary">swap_horiz</span>
                    Arus Mutasi Kas
                </label>
                <div class="relative">
                    <select name="jenis" class="w-full h-11 pl-3.5 pr-10 bg-surface-container-lowest text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary shadow-xs appearance-none cursor-pointer" id="filter-jenis">
                        @foreach($jenisOptions as $jenisKey => $jenisLabel)
                            <option value="{{ $jenisKey }}" {{ $selectedJenis === $jenisKey ? 'selected' : '' }}>{{ $jenisLabel }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[20px]">arrow_drop_down</span>
                </div>
            </div>

            <!-- Filter 3: Kategori COA -->
            <div class="md:col-span-3 flex flex-col gap-1.5">
                <label class="font-label-md text-label-md text-on-surface font-semibold flex items-center gap-1.5" for="filter-coa">
                    <span class="material-symbols-outlined text-[16px] text-primary">account_tree</span>
                    Kategori Akun (COA)
                </label>
                <div class="relative">
                    <select name="coa" class="w-full h-11 pl-3.5 pr-10 bg-surface-container-lowest text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary shadow-xs appearance-none cursor-pointer" id="filter-coa">
                        @foreach($coaOptions as $coaKey => $coaLabel)
                            <option value="{{ $coaKey }}" {{ $selectedCoa === $coaKey ? 'selected' : '' }}>{{ $coaLabel }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[20px]">arrow_drop_down</span>
                </div>
            </div>

            @if($periodMode === 'khusus')
                <div class="md:col-span-4 flex items-center gap-2 bg-surface-container-low p-2 rounded-lg">
                    <label class="font-caption text-caption text-on-surface-variant" for="start-date">Dari</label>
                    <input id="start-date" type="date" name="start_date" value="{{ request('start_date', $activePeriod['start_date'] ?? '') }}" class="h-9 min-w-0 flex-1 rounded bg-surface-container-lowest px-2 text-caption text-on-surface">
                    <label class="font-caption text-caption text-on-surface-variant" for="end-date">Sampai</label>
                    <input id="end-date" type="date" name="end_date" value="{{ request('end_date', $activePeriod['end_date'] ?? '') }}" class="h-9 min-w-0 flex-1 rounded bg-surface-container-lowest px-2 text-caption text-on-surface">
                </div>
            @endif

            <!-- Filter Buttons -->
            <div class="md:col-span-2 flex items-center gap-2">
                <button class="h-11 flex-1 px-3 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold flex items-center justify-center gap-1.5 transition-colors shadow-xs" type="submit">
                    <span class="material-symbols-outlined text-[18px]">filter_alt</span>
                    <span>Terapkan</span>
                </button>
                <a href="{{ route('laporan-transaksi-rinci') }}" class="h-11 w-11 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface-variant flex items-center justify-center transition-colors" title="Reset Filter">
                    <span class="material-symbols-outlined text-[20px]">restart_alt</span>
                </a>
            </div>
        </div>
    </form>

    <!-- Detailed Transactions Master Table -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-lg">
        <!-- Table Header Controls Bar -->
        <div class="px-space-md py-space-sm bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm">
            <div class="flex items-center gap-space-sm">
                <span class="font-title-md text-title-md text-primary font-bold">Daftar Jurnal Mutasi Harian</span>
                <span class="px-2.5 py-0.5 rounded-full bg-surface-container-high text-on-surface font-caption text-caption font-semibold">
                    Menampilkan {{ count($transactions) }} entri dari {{ $totalRecordsDisplay }} total
                </span>
            </div>
            <div class="flex items-center gap-space-sm font-caption text-caption text-on-surface-variant">
                <span class="inline-block w-2.5 h-2.5 rounded-full bg-secondary"></span> Transaksi Sah
                <span class="inline-block w-2.5 h-2.5 rounded-full bg-error ml-2"></span> Dibatalkan (Dikecualikan)
            </div>
        </div>

        <!-- Responsive Table Container -->
        <div class="overflow-x-auto">
            <table class="w-full text-left font-body-md text-body-md border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface font-label-md text-label-md font-semibold tracking-wider uppercase">
                        <th class="py-3.5 px-3 text-center w-12" scope="col">No</th>
                        <th class="py-3.5 px-4 whitespace-nowrap" scope="col">Tanggal &amp; Jam</th>
                        <th class="py-3.5 px-4 whitespace-nowrap" scope="col">No. Transaksi</th>
                        <th class="py-3.5 px-4 whitespace-nowrap" scope="col">Unit Usaha</th>
                        <th class="py-3.5 px-4 whitespace-nowrap" scope="col">Kategori Akun (COA)</th>
                        <th class="py-3.5 px-4 min-w-[260px]" scope="col">Keterangan / Uraian Rinci</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap" scope="col">Pemasukan (Rp)</th>
                        <th class="py-3.5 px-4 text-right whitespace-nowrap" scope="col">Pengeluaran (Rp)</th>
                        <th class="py-3.5 px-4 whitespace-nowrap" scope="col">Pencatat</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap" scope="col">Status Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y-0 text-on-surface">
                    @forelse($transactions as $idx => $trx)
                        @if($trx['is_void'])
                            <!-- VOID / Cancelled Transaction -->
                            <tr class="bg-error-container/20 hover:bg-error-container/30 transition-colors opacity-90">
                                <td class="py-4 px-3 text-center font-caption text-caption text-error font-medium">{{ (($currentPage - 1) * $perPage) + $idx + 1 }}</td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-body-semibold text-body-semibold text-error line-through">{{ $trx['tanggal'] }}</div>
                                    <div class="font-caption text-caption text-on-surface-variant">{{ $trx['jam'] }}</div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="font-body-semibold text-body-semibold text-error line-through font-mono">{{ $trx['no_transaksi'] }}</span>
                                    <div class="font-caption text-caption text-error font-semibold">{{ $trx['bukti'] }}</div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md {{ $trx['unit_badge_class'] }} font-label-sm text-label-sm">
                                        <span class="material-symbols-outlined text-[14px]">{{ $trx['unit_icon'] }}</span>
                                        {{ $trx['unit_nama'] }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-body-semibold text-body-semibold text-error line-through">{{ $trx['coa_kode'] }} {{ $trx['coa_nama'] }}</div>
                                    <div class="font-caption text-caption text-on-surface-variant">{{ $trx['coa_sub'] }}</div>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="text-error flex items-start gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] shrink-0 mt-0.5">cancel</span>
                                        <span class="line-through text-on-surface-variant">{{ $trx['keterangan'] }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    @if($trx['arus'] === 'in')
                                        <span class="font-mono text-error line-through font-semibold">{{ number_format($trx['pemasukan'], 0, ',', '.') }}*</span>
                                    @else
                                        <span class="font-mono text-outline line-through">-</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    @if($trx['arus'] === 'out')
                                        <span class="font-mono text-error line-through font-semibold">{{ number_format($trx['pengeluaran'], 0, ',', '.') }}*</span>
                                    @else
                                        <span class="font-mono text-outline line-through">-</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-on-surface-variant">person</span>
                                        <span class="font-body-md text-body-md font-medium">{{ $trx['pencatat'] }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm font-bold">
                                        <span class="material-symbols-outlined text-[14px]">block</span>
                                        {{ $trx['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @else
                            <!-- Valid Transaction Row -->
                            <tr class="hover:bg-surface-container-low/60 transition-colors">
                                <td class="py-4 px-3 text-center font-caption text-caption text-on-surface-variant font-medium">{{ (($currentPage - 1) * $perPage) + $idx + 1 }}</td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-body-semibold text-body-semibold text-on-surface">{{ $trx['tanggal'] }}</div>
                                    <div class="font-caption text-caption text-on-surface-variant">{{ $trx['jam'] }}</div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="font-body-semibold text-body-semibold text-primary font-mono">{{ $trx['no_transaksi'] }}</span>
                                    <div class="font-caption text-caption {{ $trx['arus'] === 'in' ? 'text-secondary' : 'text-tertiary' }}">{{ $trx['bukti'] }}</div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md {{ $trx['unit_badge_class'] }} font-label-sm text-label-sm font-semibold">
                                        <span class="material-symbols-outlined text-[14px]">{{ $trx['unit_icon'] }}</span>
                                        {{ $trx['unit_nama'] }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-body-semibold text-body-semibold text-on-surface">{{ $trx['coa_kode'] }} {{ $trx['coa_nama'] }}</div>
                                    <div class="font-caption text-caption text-on-surface-variant">{{ $trx['coa_sub'] }}</div>
                                </td>
                                <td class="py-4 px-4">
                                    <p class="font-body-md text-body-md text-on-surface leading-snug">{{ $trx['keterangan'] }}</p>
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    @if($trx['pemasukan'])
                                        <span class="font-body-semibold text-body-semibold text-primary font-mono">{{ number_format($trx['pemasukan'], 0, ',', '.') }}</span>
                                    @else
                                        <span class="font-mono text-outline">-</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    @if($trx['pengeluaran'])
                                        <span class="font-body-semibold text-body-semibold text-tertiary-container font-mono">{{ number_format($trx['pengeluaran'], 0, ',', '.') }}</span>
                                    @else
                                        <span class="font-mono text-outline">-</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[16px] text-on-surface-variant">person</span>
                                        <span class="font-body-md text-body-md font-medium">{{ $trx['pencatat'] }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">
                                        <span class="material-symbols-outlined text-[14px]">check</span>
                                        {{ $trx['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="10" class="py-8 px-4 text-center text-on-surface-variant">
                                Tidak ada entri transaksi yang sesuai dengan filter pencarian saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                <!-- Multi-tier Footer Totals & Cumulative Reconciliation -->
                <tfoot>
                    <!-- Page Subtotal -->
                    <tr class="bg-surface-container-high/70 text-on-surface font-semibold">
                        <td class="py-3 px-4 text-right font-title-md text-title-md" colspan="6">
                            Subtotal Entri Valid (Halaman Ini):
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap font-mono text-primary font-bold">
                            Rp {{ number_format($subtotalPemasukan, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap font-mono text-tertiary-container font-bold">
                            Rp {{ number_format($subtotalPengeluaran, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-left font-caption text-caption text-on-surface-variant" colspan="2">
                            *Entri Void dikecualikan dari subtotal
                        </td>
                    </tr>

                    <!-- Official Cumulative Total Across Selected Period -->
                    <tr class="bg-primary text-on-primary">
                        <td class="py-4 px-4 text-right" colspan="6">
                            <div class="font-title-md text-title-md font-bold uppercase tracking-wider text-primary-fixed">
                                Akumulasi Total Berjalan Periode {{ $activePeriod['periode_text'] }} ({{ $kpi['entri_valid'] }} Transaksi Sah)
                            </div>
                            <div class="font-caption text-caption text-primary-fixed-dim">
                                Ringkasan dihitung dari transaksi terpilih
                            </div>
                        </td>
                        <td class="py-4 px-4 text-right whitespace-nowrap">
                            <div class="font-caption text-caption text-primary-fixed-dim uppercase">Total Pemasukan</div>
                            <div class="font-metric-md text-metric-md font-bold text-primary-fixed">
                                Rp {{ number_format($kpi['pemasukan_valid'], 0, ',', '.') }}
                            </div>
                        </td>
                        <td class="py-4 px-4 text-right whitespace-nowrap">
                            <div class="font-caption text-caption text-primary-fixed-dim uppercase">Total Pengeluaran</div>
                            <div class="font-metric-md text-metric-md font-bold text-tertiary-fixed">
                                Rp {{ number_format($kpi['pengeluaran_beban'], 0, ',', '.') }}
                            </div>
                        </td>
                        <td class="py-4 px-4 text-center bg-primary-container" colspan="2">
                            <div class="font-caption text-caption text-primary-fixed uppercase tracking-wider">Saldo Bersih (Surplus)</div>
                            <div class="font-title-md text-title-md font-bold text-on-primary">
                                Rp {{ number_format($kpi['surplus_bersih'], 0, ',', '.') }}
                            </div>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Pagination & Audit Trace Status -->
        <div class="px-space-md py-space-sm bg-surface-container-lowest flex flex-col sm:flex-row items-center justify-between gap-space-sm no-print">
            <div class="font-caption text-caption text-on-surface-variant">
                Menampilkan <strong>{{ $totalRecordsDisplay ? (($currentPage - 1) * $perPage + 1) : 0 }} - {{ min($currentPage * $perPage, $totalRecordsDisplay) }}</strong> dari <strong>{{ $totalRecordsDisplay }}</strong> entri jurnal transaksi (Termasuk {{ $kpi['entri_void'] }} transaksi void audit)
            </div>
            <div class="flex items-center gap-1.5">
                <a href="{{ request()->fullUrlWithQuery(['page' => max(1, $currentPage - 1)]) }}" class="px-3 py-1.5 rounded-lg bg-surface-container text-on-surface-variant font-label-sm text-label-sm {{ $currentPage <= 1 ? 'opacity-50 pointer-events-none' : 'hover:bg-surface-container-high text-on-surface' }}">
                    Sebelumnya
                </a>
                @for($p = 1; $p <= $totalPages; $p++)
                    <a href="{{ request()->fullUrlWithQuery(['page' => $p]) }}" class="w-8 h-8 rounded-lg {{ $currentPage === $p ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container hover:bg-surface-container-high text-on-surface' }} font-label-sm text-label-sm flex items-center justify-center transition-colors">
                        {{ $p }}
                    </a>
                @endfor
                <a href="{{ request()->fullUrlWithQuery(['page' => min($totalPages, $currentPage + 1)]) }}" class="px-3 py-1.5 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-label-sm text-label-sm font-semibold transition-colors {{ $currentPage >= $totalPages ? 'opacity-50 pointer-events-none' : '' }}">
                    Berikutnya
                </a>
            </div>
        </div>
    </div>

    <!-- Musdes Governance, Legal Compliance & Audit Sign-Off Box -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-md">
        <!-- Visual Representation of Units Contribution -->
        <div class="lg:col-span-4 bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-space-sm">
                    <span class="font-title-md text-title-md text-primary font-bold">Proporsi Arus Kas Unit</span>
                    <span class="material-symbols-outlined text-[20px] text-secondary">pie_chart</span>
                </div>
                <p class="font-body-md text-body-md text-on-surface-variant mb-space-md">
                    Distribusi kontribusi kas bruto per unit usaha pada buku transaksi {{ $activePeriod['periode_text'] }}:
                </p>

                <!-- Inline SVG Visualization -->
                <div class="flex items-center gap-space-md">
                    @php($chartOffset = 0)
                    <svg class="w-24 h-24 shrink-0 transform -rotate-90" viewBox="0 0 36 36" aria-label="Proporsi pemasukan per unit usaha">
                        <path class="text-surface-container" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-width="4"></path>
                        @foreach($proporsiUnit as $item)
                            <path class="{{ $item['dot'] }}" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-dasharray="{{ $item['persen'] }}, 100" stroke-dashoffset="-{{ $chartOffset }}" stroke-width="4"></path>
                            @php($chartOffset += $item['persen'])
                        @endforeach
                    </svg>
                    <div class="flex flex-col gap-1 text-caption font-caption">
                        @forelse($proporsiUnit as $item)
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full {{ $item['dot'] }}"></span>
                                <span class="text-on-surface">{{ $item['nama'] }} ({{ $item['persen'] }}%)</span>
                            </div>
                        @empty
                            <span class="text-on-surface-variant">Belum ada pemasukan valid.</span>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="mt-space-md pt-space-sm bg-surface-container-low p-space-sm rounded-lg flex items-center justify-between text-caption font-caption">
                <span class="text-on-surface-variant font-medium">Buku Kas Pembantu</span>
                <span class="text-primary font-bold">Sinkronisasi Penuh</span>
            </div>
        </div>

        <!-- Official 3-Party Audit Sign-off (Pengelola, Direktur, Pemdes) -->
        <div class="lg:col-span-8 bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm mb-space-md">
                <div>
                    <span class="font-title-md text-title-md text-primary font-bold block">Lembar Verifikasi Lampiran Musyawarah Desa (Musdes)</span>
                    <span class="font-caption text-caption text-on-surface-variant">Dokumen sah sesuai Permendesa PDTT No. 3/2021 tentang Tata Kelola Pelaporan BUMDes</span>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-high text-primary font-label-sm text-label-sm font-semibold">
                    <span class="material-symbols-outlined text-[16px]">verified_user</span>
                    Tanda Tangan Digital Terotorisasi
                </span>
            </div>

            <!-- 3 Signature Columns -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-md pt-2">
                @foreach($verifikator as $pihak)
                    <div class="bg-surface-container-low p-space-md rounded-xl flex flex-col justify-between text-center relative overflow-hidden">
                        <div class="font-caption text-caption text-on-surface-variant uppercase tracking-wider font-semibold mb-2">
                            {{ $pihak['peran'] }}
                        </div>
                        <div class="py-4 flex flex-col items-center justify-center">
                            <span class="material-symbols-outlined {{ $pihak['icon_class'] }} text-[36px]">{{ $pihak['icon'] }}</span>
                            <span class="font-caption text-caption {{ $pihak['hash_class'] }} mt-1 font-mono">{{ $pihak['hash'] }}</span>
                        </div>
                        <div>
                            <div class="font-body-semibold text-body-semibold text-primary">{{ $pihak['nama'] }}</div>
                            <div class="font-caption text-caption text-on-surface-variant">{{ $pihak['jabatan'] }}</div>
                            <div class="font-label-sm text-label-sm text-secondary font-medium mt-1">{{ $pihak['waktu'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
