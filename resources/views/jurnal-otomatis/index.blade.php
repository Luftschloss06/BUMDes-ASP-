@extends('layouts.app-akun')

@section('title', 'Monitoring Jurnal Otomatis')
@section('header_breadcrumb', 'Tata Kelola Keuangan')

@section('content')
@php
    $shortPeriodLabel = match ($activePeriod) {
        '2024-10' => 'Okt 2024',
        '2024-09' => 'Sep 2024',
        '2024-08' => 'Agu 2024',
        'Q3-2024' => 'Kuartal III 2024',
        default => 'Semua Periode',
    };
    $hasAdvancedFilters = ($accountCodeFilter !== '' || $dateFrom !== '' || $dateTo !== '');
@endphp

<div class="flex flex-col w-full">
    <!-- Top Operational Banner & Meta Section -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col min-w-0">
            <!-- Breadcrumb & Tag -->
            <div class="flex flex-wrap items-center gap-space-xs font-caption text-caption text-on-surface-variant mb-1.5">
                <span>Beranda</span>
                <span class="text-outline-variant">/</span>
                <span>Operasional &amp; Keuangan</span>
                <span class="text-outline-variant">/</span>
                <span>Laporan BUMDes</span>
                <span class="text-outline-variant">/</span>
                <span class="text-primary font-body-semibold">Jurnal Otomatis</span>
                <span class="ml-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                    <span class="material-symbols-outlined text-[14px]">bolt</span>
                    Mesin Jurnal Otomatis (SAK-ETAP)
                </span>
            </div>

            <!-- Title & Narrative -->
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight">Monitoring Jurnal Otomatis</h1>
                <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm">
                    Audit Read-Only
                </span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl mt-1">
                Rekapitulasi pencatatan pembukuan berpasangan (<em class="not-italic font-body-semibold text-on-surface">Double-Entry Ledger</em>) yang dibentuk otomatis oleh sistem. Menjamin integritas keseimbangan mutasi debit dan kredit secara <span class="text-primary font-body-semibold">real-time</span> sesuai standar akuntansi BUMDes.
            </p>
        </div>

        <!-- Quick Actions & Filters -->
        <form action="{{ route('jurnal-otomatis.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-space-sm shrink-0 self-start lg:self-center" id="topFilterForm" method="GET">
            @if ($activeStatus !== 'ALL')
                <input name="status" type="hidden" value="{{ $activeStatus }}"/>
            @endif
            @if ($searchQuery !== '')
                <input name="search" type="hidden" value="{{ $searchQuery }}"/>
            @endif

            <!-- Filter Periode -->
            <div class="flex items-center bg-surface-container-lowest rounded-lg px-3 py-2 shadow-sm">
                <span class="material-symbols-outlined text-[18px] text-outline mr-2">calendar_month</span>
                <select class="bg-transparent font-label-md text-label-md text-on-surface focus:outline-none cursor-pointer" name="period" onchange="this.form.submit()">
                    @foreach ($periods as $pKey => $pLabel)
                        <option value="{{ $pKey }}" {{ $activePeriod === $pKey ? 'selected' : '' }}>{{ $pLabel }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Unit Usaha -->
            <div class="flex items-center bg-surface-container-lowest rounded-lg px-3 py-2 shadow-sm">
                <span class="material-symbols-outlined text-[18px] text-outline mr-2">domain</span>
                <select class="bg-transparent font-label-md text-label-md text-on-surface focus:outline-none cursor-pointer max-w-[160px] truncate" name="unit" onchange="this.form.submit()">
                    @foreach ($units as $uKey => $uLabel)
                        <option value="{{ $uKey }}" {{ $activeUnit === $uKey ? 'selected' : '' }}>{{ $uLabel }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Refresh Button -->
            <a class="h-10 px-3.5 bg-surface-container-high hover:bg-surface-container-highest text-on-surface rounded-lg font-body-semibold text-body-semibold flex items-center gap-1.5 transition-colors shadow-sm" href="{{ route('jurnal-otomatis.index', request()->query()) }}" onclick="this.classList.add('animate-pulse')" title="Segarkan Log Sistem">
                <span class="material-symbols-outlined text-[18px]">sync</span>
                <span class="hidden xl:inline">Segarkan</span>
            </a>

            <!-- Export Dropdown / Trigger -->
            <div class="relative" id="exportDropdown">
                <button id="exportMenuButton" class="h-10 px-4 bg-primary text-on-primary hover:bg-primary-container rounded-lg font-body-semibold text-body-semibold flex items-center gap-2 shadow-sm transition-all active:scale-[0.98]" type="button" aria-haspopup="true" aria-expanded="false" onclick="toggleExportMenu(event)">
                    <span class="material-symbols-outlined text-[18px]">download</span>
                    <span>Ekspor Jurnal</span>
                    <span class="material-symbols-outlined text-[16px]">expand_more</span>
                </button>
                <div id="exportMenu" class="absolute right-0 mt-1 w-48 bg-surface-container-lowest rounded-lg shadow-xl hidden z-20 p-1">
                    <a class="w-full text-left px-3 py-2 rounded-md hover:bg-surface-container font-label-md text-label-md text-on-surface flex items-center gap-2" href="{{ route('jurnal-otomatis.export-xlsx', request()->query()) }}">
                        <span class="material-symbols-outlined text-[16px] text-secondary">table_view</span>
                        Unduh Excel (.xlsx)
                    </a>
                    <a class="w-full text-left px-3 py-2 rounded-md hover:bg-surface-container font-label-md text-label-md text-on-surface flex items-center gap-2" href="{{ route('jurnal-otomatis.print', request()->query()) }}" target="_blank">
                        <span class="material-symbols-outlined text-[16px] text-error">picture_as_pdf</span>
                        Cetak PDF Resmi
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- B. Ringkasan Neraca Saldo Jurnal (Metrics Header Grid) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-space-md mb-space-lg">
        <!-- Total Entri -->
        <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Total Jurnal Tercatat</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[18px]">auto_stories</span>
                </div>
            </div>
            <div class="mt-3">
                <div class="font-metric-lg text-metric-lg text-primary">{{ $totalJournals }} <span class="font-body-md text-body-md text-on-surface-variant font-normal">Entri</span></div>
                <div class="flex items-center gap-1.5 mt-1 font-caption text-caption text-secondary">
                    <span class="material-symbols-outlined text-[14px]">verified</span>
                    Otomasi sistem 100%
                </div>
            </div>
            <div class="absolute -right-6 -bottom-6 w-20 h-20 bg-secondary-container/20 rounded-full blur-xl group-hover:scale-125 transition-transform pointer-events-none"></div>
        </div>

        <!-- Mutasi Debit -->
        <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Total Mutasi Debit</span>
                <div class="w-8 h-8 rounded-lg bg-secondary-container flex items-center justify-center text-on-secondary-container">
                    <span class="material-symbols-outlined text-[18px]">arrow_downward</span>
                </div>
            </div>
            <div class="mt-3">
                <div class="font-metric-lg text-metric-lg text-primary tracking-tight">Rp {{ number_format($totalDebit, 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 mt-1 font-caption text-caption text-on-surface-variant">
                    Terakumulasi {{ $shortPeriodLabel }}
                </div>
            </div>
        </div>

        <!-- Mutasi Kredit -->
        <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Total Mutasi Kredit</span>
                <div class="w-8 h-8 rounded-lg bg-secondary-container flex items-center justify-center text-on-secondary-container">
                    <span class="material-symbols-outlined text-[18px]">arrow_upward</span>
                </div>
            </div>
            <div class="mt-3">
                <div class="font-metric-lg text-metric-lg text-primary tracking-tight">Rp {{ number_format($totalCredit, 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 mt-1 font-caption text-caption text-on-surface-variant">
                    Terakumulasi {{ $shortPeriodLabel }}
                </div>
            </div>
        </div>

        <!-- Keseimbangan Ledger (Status Utama) -->
        <div class="bg-primary text-on-primary rounded-xl p-5 shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-primary-container">Keseimbangan Ledger</span>
                <div class="w-8 h-8 rounded-lg bg-on-primary-fixed-variant/50 flex items-center justify-center text-secondary-container">
                    <span class="material-symbols-outlined text-[18px]">balance</span>
                </div>
            </div>
            <div class="mt-3">
                <div class="flex items-baseline gap-1.5">
                    <span class="font-metric-md text-metric-md font-bold text-white tracking-tight">{{ $isLedgerBalanced ? '100%' : 'Periksa' }}</span>
                    <span class="font-label-md text-label-md text-secondary-container font-semibold">{{ $isLedgerBalanced ? 'Seimbang' : 'Selisih' }}</span>
                </div>
                <div class="flex items-center gap-1.5 mt-1 font-caption text-caption text-on-primary-container">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary-container inline-block"></span>
                    Selisih Debit - Kredit = Rp {{ number_format($ledgerDifference, 0, ',', '.') }}
                </div>
            </div>
            <span class="material-symbols-outlined text-white/5 text-[80px] absolute -right-4 -bottom-6 select-none pointer-events-none">scale</span>
        </div>

        <!-- Jurnal Pembalik Aktif -->
        <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Jurnal Pembalik (Reversed)</span>
                <div class="w-8 h-8 rounded-lg bg-tertiary-fixed flex items-center justify-center text-on-tertiary-fixed">
                    <span class="material-symbols-outlined text-[18px]">history</span>
                </div>
            </div>
            <div class="mt-3">
                <div class="font-metric-lg text-metric-lg text-tertiary tracking-tight">{{ $reversedCount }} <span class="font-body-md text-body-md text-on-surface-variant font-normal">Entri</span></div>
                <div class="flex items-center gap-1.5 mt-1 font-caption text-caption text-on-tertiary-fixed-variant">
                    Pembatalan via Reversing Journal
                </div>
            </div>
        </div>
    </div>

    <!-- Operational Infographic Strip & Status Banner -->
    <div class="bg-surface-container rounded-xl p-4 mb-space-lg flex flex-col sm:flex-row items-center justify-between gap-space-md shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-primary flex items-center justify-center text-on-primary shrink-0 shadow-sm">
                <span class="material-symbols-outlined text-[20px]">verified_user</span>
            </div>
            <div>
                <div class="font-body-semibold text-body-semibold text-primary">Integritas Audit Otomatis Aktif</div>
                <div class="font-caption text-caption text-on-surface-variant">Setiap transaksi valid langsung mengikat dua sisi akun (Debit &amp; Kredit) secara mutlak tanpa celah intervensi manual.</div>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="px-3 py-1 rounded-full bg-surface-container-lowest text-secondary font-label-sm text-label-sm shadow-sm flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                Sinkronisasi: SAK-ETAP v2.4
            </span>
        </div>
    </div>

    <!-- C. Toolbar Pencarian & Filter -->
    <div class="bg-surface-container-lowest rounded-xl p-4 shadow-sm mb-space-md flex flex-col gap-3">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-space-md">
            <!-- Search Bar -->
            <form action="{{ route('jurnal-otomatis.index') }}" class="flex-1 relative flex items-center" id="jurnalSearchForm" method="GET">
                <input name="period" type="hidden" value="{{ $activePeriod }}"/>
                <input name="unit" type="hidden" value="{{ $activeUnit }}"/>
                @if ($activeStatus !== 'ALL')
                    <input name="status" type="hidden" value="{{ $activeStatus }}"/>
                @endif
                @if ($accountCodeFilter !== '')
                    <input name="account_code" type="hidden" value="{{ $accountCodeFilter }}"/>
                @endif
                @if ($dateFrom !== '')
                    <input name="date_from" type="hidden" value="{{ $dateFrom }}"/>
                @endif
                @if ($dateTo !== '')
                    <input name="date_to" type="hidden" value="{{ $dateTo }}"/>
                @endif

                <span class="material-symbols-outlined absolute left-3 text-outline text-[20px]">search</span>
                <input class="w-full h-11 pl-10 pr-4 bg-surface rounded-lg font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest transition-all" id="jurnalSearch" name="search" placeholder="Cari nomor jurnal (JRN-...), nomor transaksi sumber (TRX-...), atau uraian posting..." type="text" value="{{ $searchQuery }}"/>
            </form>

            <!-- Filter Group Tabs -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span class="font-caption text-caption text-on-surface-variant mr-1">Status:</span>
                <a class="h-8 px-3 rounded-md font-label-sm text-label-sm transition-all flex items-center {{ $activeStatus === 'ALL' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant' }}" href="{{ route('jurnal-otomatis.index', array_filter(['period' => $activePeriod, 'unit' => $activeUnit, 'search' => $searchQuery ?: null])) }}">
                    Semua Status ({{ $totalJournals }})
                </a>
                <a class="h-8 px-3 rounded-md font-label-sm text-label-sm transition-all flex items-center gap-1.5 {{ $activeStatus === 'BALANCED' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant' }}" href="{{ route('jurnal-otomatis.index', array_filter(['period' => $activePeriod, 'unit' => $activeUnit, 'status' => 'BALANCED', 'search' => $searchQuery ?: null])) }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $activeStatus === 'BALANCED' ? 'bg-secondary-container' : 'bg-secondary' }}"></span>
                    Seimbang ({{ $balancedCount }})
                </a>
                <a class="h-8 px-3 rounded-md font-label-sm text-label-sm transition-all flex items-center gap-1.5 {{ $activeStatus === 'REVERSED' ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container hover:bg-surface-container-high text-on-surface-variant' }}" href="{{ route('jurnal-otomatis.index', array_filter(['period' => $activePeriod, 'unit' => $activeUnit, 'status' => 'REVERSED', 'search' => $searchQuery ?: null])) }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $activeStatus === 'REVERSED' ? 'bg-tertiary-fixed' : 'bg-tertiary' }}"></span>
                    Dibalikkan / Void ({{ $reversedCount }})
                </a>

                <div class="h-5 w-px bg-surface-container-highest mx-1 hidden sm:block"></div>

                <!-- Quick Filter Tag -->
                <button class="h-8 px-2.5 rounded-md {{ $hasAdvancedFilters ? 'bg-secondary-container text-on-secondary-container font-semibold' : 'bg-surface-container text-on-surface-variant hover:text-primary' }} font-label-sm text-label-sm flex items-center gap-1 transition-colors" onclick="toggleAdvancedFilter(this)" type="button">
                    <span class="material-symbols-outlined text-[16px]">tune</span>
                    Filter Lanjutan
                </button>
            </div>
        </div>

        <!-- Expandable Filter Lanjutan Panel -->
        <form action="{{ route('jurnal-otomatis.index') }}" class="{{ $hasAdvancedFilters ? '' : 'hidden' }} pt-3 border-t border-surface-container grid grid-cols-1 sm:grid-cols-4 gap-3 items-end" id="advancedFilterPanel" method="GET">
            <input name="period" type="hidden" value="{{ $activePeriod }}"/>
            <input name="unit" type="hidden" value="{{ $activeUnit }}"/>
            @if ($activeStatus !== 'ALL')
                <input name="status" type="hidden" value="{{ $activeStatus }}"/>
            @endif
            @if ($searchQuery !== '')
                <input name="search" type="hidden" value="{{ $searchQuery }}"/>
            @endif

            <div>
                <label class="block font-caption text-caption text-on-surface-variant mb-1">Kode Akun COA</label>
                <input class="w-full h-9 px-3 rounded-lg bg-surface font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none" name="account_code" placeholder="Contoh: 1-101, 4-101" type="text" value="{{ $accountCodeFilter }}"/>
            </div>
            <div>
                <label class="block font-caption text-caption text-on-surface-variant mb-1">Dari Tanggal</label>
                <input class="w-full h-9 px-3 rounded-lg bg-surface font-body-md text-body-md text-on-surface focus:outline-none" name="date_from" type="date" value="{{ $dateFrom }}"/>
            </div>
            <div>
                <label class="block font-caption text-caption text-on-surface-variant mb-1">Sampai Tanggal</label>
                <input class="w-full h-9 px-3 rounded-lg bg-surface font-body-md text-body-md text-on-surface focus:outline-none" name="date_to" type="date" value="{{ $dateTo }}"/>
            </div>
            <div class="flex items-center gap-2">
                <button class="h-9 px-4 rounded-lg bg-primary text-on-primary font-label-sm text-label-sm hover:bg-primary-container transition-colors" type="submit">
                    Terapkan Filter
                </button>
                <a class="h-9 px-3 rounded-lg bg-surface-container text-on-surface-variant font-label-sm text-label-sm flex items-center hover:bg-surface-container-high transition-colors" href="{{ route('jurnal-otomatis.index') }}">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- D & E. Tabel Jurnal Otomatis Komprehensif & Deep Dive View -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-lg">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-highest text-on-surface font-title-md text-label-md uppercase tracking-wider h-11">
                        <th class="px-space-md w-12 text-center">#</th>
                        <th class="px-space-md py-2">Nomor Jurnal</th>
                        <th class="px-space-md py-2">Tanggal &amp; Waktu</th>
                        <th class="px-space-md py-2">No. Transaksi Sumber</th>
                        <th class="px-space-md py-2">Keterangan / Sumber Transaksi</th>
                        <th class="px-space-md py-2 text-right">Total Debit</th>
                        <th class="px-space-md py-2 text-right">Total Kredit</th>
                        <th class="px-space-md py-2 text-center">Status</th>
                        <th class="px-space-md py-2 text-center">Rincian</th>
                    </tr>
                </thead>
                <tbody class="font-body-md text-body-md divide-y-0">
                    @forelse ($journals as $index => $jurnal)
                        @php
                            $isReversed = $jurnal->status === 'REVERSED';
                            $isExpandedByDefault = ($journals->currentPage() === 1 && $index === 0);
                            $detailRowId = 'detail-row-' . $jurnal->id;
                            $iconId = 'chevron-icon-' . $jurnal->id;
                        @endphp

                        <!-- Main Journal Header Row -->
                        <tr class="jurnal-main-row hover:bg-surface/70 transition-colors {{ $isReversed ? 'bg-tertiary-fixed/15' : ($isExpandedByDefault ? 'bg-surface-container-low/40' : '') }}">
                            <td class="px-space-md py-3.5 text-center {{ $isReversed ? 'text-tertiary' : 'text-outline' }}">
                                <span class="material-symbols-outlined text-[18px] {{ $isReversed ? 'text-tertiary' : 'text-secondary' }}">
                                    {{ $isReversed ? 'undo' : 'check_circle' }}
                                </span>
                            </td>

                            <td class="px-space-md py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-body-semibold {{ $isReversed ? 'text-tertiary' : 'text-primary' }}">{{ $jurnal->journal_number }}</span>
                                    @if ($isReversed)
                                        <span class="px-1.5 py-0.5 rounded bg-tertiary-fixed font-caption text-caption text-on-tertiary-fixed font-semibold">Pembalik</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded bg-surface-container font-caption text-caption text-on-surface-variant">Auto</span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-space-md py-3.5 whitespace-nowrap">
                                <div class="font-body-semibold text-on-surface">{{ $jurnal->formatted_date }}</div>
                                <div class="font-caption text-caption text-on-surface-variant">{{ $jurnal->journal_time }} WIB</div>
                            </td>

                            <td class="px-space-md py-3.5 whitespace-nowrap">
                                <a class="inline-flex items-center gap-1 {{ $isReversed ? 'text-tertiary' : 'text-primary' }} hover:underline font-body-semibold group" href="#{{ $detailRowId }}" onclick="event.preventDefault(); toggleJournalDetail('{{ $detailRowId }}', '{{ $iconId }}', this.closest('tr'))" title="Lihat Rincian Transaksi Asal">
                                    <span>{{ $jurnal->source_transaction_number }}</span>
                                    <span class="material-symbols-outlined text-[14px] opacity-0 group-hover:opacity-100 transition-opacity">open_in_new</span>
                                </a>
                                <div class="font-caption text-caption text-on-surface-variant">{{ $jurnal->unit_usaha }}</div>
                            </td>

                            <td class="px-space-md py-3.5 max-w-xs">
                                <div class="truncate font-body-semibold {{ $isReversed ? 'text-tertiary' : 'text-on-surface' }}" title="{{ $jurnal->description }}">
                                    {{ $jurnal->description }}
                                </div>
                                <div class="font-caption text-caption text-on-surface-variant truncate">
                                    {{ $jurnal->sub_description ?? '-' }}
                                </div>
                            </td>

                            <td class="px-space-md py-3.5 text-right font-body-semibold {{ $isReversed ? 'text-tertiary' : 'text-on-surface' }} whitespace-nowrap">
                                Rp {{ number_format($jurnal->total_debit, 0, ',', '.') }}
                            </td>

                            <td class="px-space-md py-3.5 text-right font-body-semibold {{ $isReversed ? 'text-tertiary' : 'text-on-surface' }} whitespace-nowrap">
                                Rp {{ number_format($jurnal->total_credit, 0, ',', '.') }}
                            </td>

                            <td class="px-space-md py-3.5 text-center whitespace-nowrap">
                                @if ($isReversed)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-label-sm">
                                        <span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span>
                                        Dibalikkan / Void
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                                        Seimbang
                                    </span>
                                @endif
                            </td>

                            <td class="px-space-md py-3.5 text-center">
                                <button class="p-1.5 rounded-lg {{ $isExpandedByDefault ? 'bg-surface-container-highest' : 'bg-surface-container' }} hover:bg-primary hover:text-on-primary text-on-surface-variant transition-colors" onclick="toggleJournalDetail('{{ $detailRowId }}', '{{ $iconId }}', this)" title="Tampilkan / Sembunyikan Rincian Entri" type="button">
                                    <span class="material-symbols-outlined text-[18px]" id="{{ $iconId }}">
                                        {{ $isExpandedByDefault ? 'keyboard_arrow_up' : 'keyboard_arrow_down' }}
                                    </span>
                                </button>
                            </td>
                        </tr>

                        <!-- Expandable Row Akuntansi Berpasangan (Double-Entry Deep Dive) -->
                        <tr class="jurnal-detail-row bg-surface-container-low {{ $isExpandedByDefault ? '' : 'hidden' }}" id="{{ $detailRowId }}">
                            <td class="p-space-md" colspan="9">
                                <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
                                    <!-- Header inside sub-table -->
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 mb-3 bg-surface-container/50 px-3 py-2 rounded-lg">
                                        <div class="flex items-center gap-2">
                                            <span class="material-symbols-outlined text-primary text-[20px]">account_tree</span>
                                            <span class="font-title-md text-title-md text-primary">Detail Entri Pembukuan Berpasangan (Double-Entry Ledger)</span>
                                        </div>
                                        <div class="flex items-center gap-3 flex-wrap">
                                            <span class="font-label-sm text-label-sm text-on-surface-variant">Posting Engine: <strong class="text-on-surface">{{ $jurnal->posting_engine }}</strong></span>
                                            <span class="px-2 py-0.5 rounded bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                                                Selisih: Rp {{ number_format($jurnal->difference_amount, 0, ',', '.') }} ({{ $jurnal->is_balanced ? 'Valid' : 'Tidak Seimbang' }})
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Ledger Lines Table -->
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-left">
                                            <thead>
                                                <tr class="font-label-md text-label-md text-on-surface-variant bg-surface">
                                                    <th class="py-2 px-3 rounded-l-md">Kode Akun (COA)</th>
                                                    <th class="py-2 px-3">Nama Akun Standar SAK-ETAP</th>
                                                    <th class="py-2 px-3">Klasifikasi</th>
                                                    <th class="py-2 px-3 text-right">Debit (Rp)</th>
                                                    <th class="py-2 px-3 text-right rounded-r-md">Kredit (Rp)</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y-0 text-on-surface font-body-md text-body-md">
                                                @foreach ($jurnal->details as $line)
                                                    @php
                                                        $isCreditLine = $line->credit > 0 && $line->debit === 0;
                                                    @endphp
                                                    <tr class="hover:bg-surface-container/30">
                                                        <td class="py-2.5 px-3 font-body-semibold {{ $isCreditLine ? 'text-secondary pl-6' : 'text-primary' }} flex items-center gap-1.5">
                                                            <span class="w-2 h-2 rounded-sm {{ $isCreditLine ? 'bg-secondary' : 'bg-primary' }}"></span>
                                                            {{ $line->account_code }}
                                                        </td>
                                                        <td class="py-2.5 px-3 {{ $isCreditLine ? 'pl-6' : '' }}">
                                                            <span class="font-body-semibold">{{ $line->account_name }}</span>
                                                            @if ($line->account_sub_info)
                                                                <span class="block font-caption text-caption text-on-surface-variant">{{ $line->account_sub_info }}</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2.5 px-3 font-label-sm text-label-sm text-on-surface-variant">
                                                            {{ $line->classification }}
                                                        </td>
                                                        <td class="py-2.5 px-3 text-right {{ $line->debit > 0 ? 'font-body-semibold text-primary' : 'text-outline' }}">
                                                            {{ number_format($line->debit, 0, ',', '.') }}
                                                        </td>
                                                        <td class="py-2.5 px-3 text-right {{ $line->credit > 0 ? 'font-body-semibold text-secondary' : 'text-outline' }}">
                                                            {{ number_format($line->credit, 0, ',', '.') }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr class="bg-surface font-body-semibold text-body-semibold text-on-surface">
                                                    <td class="py-2.5 px-3 text-right uppercase font-label-md text-label-md text-on-surface-variant" colspan="3">Total Mutasi Saldo:</td>
                                                    <td class="py-2.5 px-3 text-right text-primary">Rp {{ number_format($jurnal->total_debit, 0, ',', '.') }}</td>
                                                    <td class="py-2.5 px-3 text-right text-secondary">Rp {{ number_format($jurnal->total_credit, 0, ',', '.') }}</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>

                                    <!-- Footer Audit Trace Info -->
                                    <div class="mt-3 pt-3 flex flex-wrap items-center justify-between gap-2 text-on-surface-variant font-caption text-caption bg-surface p-2.5 rounded-lg">
                                        <div class="flex items-center gap-2">
                                            <span class="material-symbols-outlined text-[16px] text-outline">info</span>
                                            <span>
                                                {{ $jurnal->audit_note ?? "Diposting otomatis oleh sistem pada saat transaksi {$jurnal->source_transaction_number} disimpan dan divalidasi kasir loket." }}
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-4">
                                            <span>Audit Hash: <code class="text-on-surface font-mono">{{ $jurnal->short_audit_hash }}</code></span>
                                            <span class="text-secondary font-label-sm text-label-sm flex items-center gap-1 font-semibold">
                                                <span class="material-symbols-outlined text-[14px]">lock</span>
                                                Imutabel (Terkunci)
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="py-10 px-space-md text-center text-on-surface-variant" colspan="9">
                                Tidak ditemukan entri jurnal otomatis yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Pagination & Statistics Footer -->
        <div class="p-space-md bg-surface flex flex-col sm:flex-row items-center justify-between gap-space-md">
            <div class="font-caption text-caption text-on-surface-variant flex items-center gap-2">
                <span>
                    Menampilkan <strong>{{ $journals->firstItem() ?? 0 }} - {{ $journals->lastItem() ?? 0 }}</strong> dari <strong>{{ $journals->total() }}</strong> entri jurnal otomatis
                </span>
                <span class="text-outline-variant">•</span>
                <span>Halaman {{ $journals->currentPage() }} dari {{ max(1, $journals->lastPage()) }}</span>
            </div>

            @if ($journals->lastPage() > 1)
                @php
                    $currentPage = $journals->currentPage();
                    $lastPage = $journals->lastPage();
                    $pagesToShow = collect([1, 2, 3, $currentPage - 1, $currentPage, $currentPage + 1, $lastPage])
                        ->filter(fn ($p) => $p >= 1 && $p <= $lastPage)
                        ->unique()
                        ->sort()
                        ->values();
                @endphp
                <div class="flex items-center gap-1">
                    @if ($journals->onFirstPage())
                        <button class="w-8 h-8 rounded-lg bg-surface-container text-outline hover:text-on-surface flex items-center justify-center disabled:opacity-40" disabled type="button">
                            <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                        </button>
                    @else
                        <a class="w-8 h-8 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface flex items-center justify-center" href="{{ $journals->previousPageUrl() }}">
                            <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                        </a>
                    @endif

                    @php $prevPage = null; @endphp
                    @foreach ($pagesToShow as $page)
                        @if ($prevPage !== null && $page - $prevPage > 1)
                            <span class="px-1 text-outline">...</span>
                        @endif

                        @if ($page === $currentPage)
                            <span class="w-8 h-8 rounded-lg bg-primary text-on-primary font-label-sm text-label-sm flex items-center justify-center font-semibold">{{ $page }}</span>
                        @else
                            <a class="w-8 h-8 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-sm text-label-sm flex items-center justify-center" href="{{ $journals->url($page) }}">{{ $page }}</a>
                        @endif

                        @php $prevPage = $page; @endphp
                    @endforeach

                    @if ($journals->hasMorePages())
                        <a class="w-8 h-8 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface flex items-center justify-center" href="{{ $journals->nextPageUrl() }}">
                            <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                        </a>
                    @else
                        <button class="w-8 h-8 rounded-lg bg-surface-container text-outline flex items-center justify-center disabled:opacity-40" disabled type="button">
                            <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- F. Kotak Kebijakan Kepatuhan Akuntansi BUMDes (Bottom Compliance Card) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-space-md mb-space-lg">
        <!-- Card Kebijakan 1: Anti-Manipulasi (No Manual Input) -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">lock_reset</span>
            </div>
            <div>
                <h2 class="font-title-md text-title-md text-primary">Integritas Jurnal Otomatis</h2>
                <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                    Pengguna dilarang menambahkan jurnal umum secara manual. Seluruh pembukuan dibentuk otomatis dari modul kas kasir &amp; pembayaran invoice untuk mencegah fraud atau pergeseran angka silang.
                </p>
            </div>
        </div>

        <!-- Card Kebijakan 2: Prinsip Immutability & Reversing Journal -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">history_edu</span>
            </div>
            <div>
                <h2 class="font-title-md text-title-md text-secondary">Prinsip Immutability (SAK-ETAP)</h2>
                <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                    Jurnal yang telah dibukukan tidak dapat diedit atau dihapus. Koreksi hanya dapat diproses melalui penerbitan <em class="not-italic font-body-semibold text-on-surface">Adjustment Journal</em> atau <em class="not-italic font-body-semibold text-on-surface">Reversing Journal</em> resmi berizin.
                </p>
            </div>
        </div>

        <!-- Card Kebijakan 3: Rekonsiliasi Otomatis & Audit Trail -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-tertiary-fixed text-on-tertiary-fixed flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">gavel</span>
            </div>
            <div>
                <h2 class="font-title-md text-title-md text-tertiary">Kepatuhan Musdes &amp; BPD</h2>
                <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                    Buku jurnal otomatis ini menjadi dasar validasi laporan Laba Rugi dan Neraca yang diserahkan dalam Musyawarah Desa (Musdes) dan audit Badan Permusyawaratan Desa (BPD).
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Tombol Filter Lanjutan: buka/tutup panel + tandai state aktif.
    const HAS_ADVANCED_FILTERS = @json($hasAdvancedFilters);
    window.toggleAdvancedFilter = function (button) {
        const panel = document.getElementById('advancedFilterPanel');
        if (!panel) return;
        const isOpen = panel.classList.toggle('hidden') === false;

        button.classList.remove('bg-primary', 'text-on-primary', 'bg-secondary-container', 'text-on-secondary-container', 'bg-surface-container', 'text-on-surface-variant');
        if (isOpen) {
            button.classList.add('bg-primary', 'text-on-primary');
        } else if (HAS_ADVANCED_FILTERS) {
            button.classList.add('bg-secondary-container', 'text-on-secondary-container');
        } else {
            button.classList.add('bg-surface-container', 'text-on-surface-variant');
        }
        button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    };

    function toggleJournalDetail(detailRowId, iconId, triggerEl) {
        const detailRow = document.getElementById(detailRowId);
        const iconEl = document.getElementById(iconId);
        if (!detailRow) return;

        const isHidden = detailRow.classList.toggle('hidden');
        if (iconEl) {
            iconEl.textContent = isHidden ? 'keyboard_arrow_down' : 'keyboard_arrow_up';
        }
    }

    // Dropdown Ekspor: klik untuk buka/tutup.
    // Sebelumnya hanya group-hover, sehingga menu hilang saat kursor pindah ke menu.
    window.toggleExportMenu = function (event) {
        if (event) event.stopPropagation();
        const menu = document.getElementById('exportMenu');
        const btn = document.getElementById('exportMenuButton');
        if (!menu) return;
        const willOpen = menu.classList.contains('hidden');
        menu.classList.toggle('hidden', !willOpen);
        if (btn) btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    };

    document.addEventListener('click', function (event) {
        const menu = document.getElementById('exportMenu');
        const wrapper = document.getElementById('exportDropdown');
        if (!menu || !wrapper || menu.classList.contains('hidden')) return;
        if (!wrapper.contains(event.target)) {
            menu.classList.add('hidden');
            const btn = document.getElementById('exportMenuButton');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        const menu = document.getElementById('exportMenu');
        const btn = document.getElementById('exportMenuButton');
        if (menu) menu.classList.add('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    });

    // Pencarian server-side terdebounce agar mencakup seluruh 145 entri jurnal
    (function () {
        const searchInput = document.getElementById('jurnalSearch');
        const searchForm = document.getElementById('jurnalSearchForm');
        let timer = null;

        if (searchInput && searchForm) {
            searchInput.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    searchForm.submit();
                }, 450);
            });
        }
    })();
</script>
@endpush
