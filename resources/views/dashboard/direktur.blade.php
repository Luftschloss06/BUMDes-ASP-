@extends('layouts.app-akun')

@section('title', 'Dashboard Direktur BUMDes')

@section('content')
<div class="flex flex-col w-full">
    <!-- Top Executive Notice / Read-Only Strip -->
    <div class="mb-space-lg bg-surface-container-low rounded-xl p-space-md shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-space-md">
        <div class="flex items-center gap-space-md min-w-0">
            <div class="w-11 h-11 rounded-xl bg-primary text-on-primary flex items-center justify-center shrink-0 shadow-sm">
                <span class="material-symbols-outlined text-[24px]">visibility</span>
            </div>
            <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-space-sm flex-wrap">
                    <span class="font-headline-sm text-headline-sm text-on-surface">Dashboard Eksekutif Direktur BUMDes</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                        <span class="material-symbols-outlined text-[14px]">lock</span>
                        Mode Peninjauan Strategis (Read-Only)
                    </span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mt-0.5 truncate">
                    BUMDes Tirta Mandiri Sejahtera • Direktur: {{ $direkturNama }} • NIK Perangkat: {{ $nikPerangkat }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-space-sm shrink-0 self-start md:self-auto">
            <div class="text-right hidden lg:block">
                <div class="font-caption text-caption text-on-surface-variant">Siklus Tutup Buku Reguler</div>
                <div class="font-body-semibold text-body-semibold text-primary">
                    {{ $tutupBukuTanggal }} <span class="font-label-sm text-label-sm text-tertiary-container">({{ $sisaHariTutupBuku }})</span>
                </div>
            </div>
            <div class="h-8 w-px bg-surface-variant hidden lg:block mx-1"></div>
            <button type="button" onclick="openComplianceModal()" class="flex items-center gap-1.5 px-space-md py-2 rounded-lg bg-surface-container-lowest text-primary hover:bg-surface-container transition-colors shadow-sm font-label-md text-label-md">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span>Kepatuhan Kemendesa</span>
            </button>
            <a href="{{ route('laporan-laba-rugi') }}" class="flex items-center gap-1.5 px-space-md py-2 rounded-lg bg-primary text-on-primary hover:bg-primary-container transition-colors shadow-sm font-label-md text-label-md">
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span>Ekspor Ikhtisar Direksi</span>
            </a>
        </div>
    </div>

    <!-- Filter & Strategic Scope Selector Bar -->
    <form method="GET" action="{{ route('dashboard-direktur-bumdes') }}" id="executive-filter-form" class="mb-space-lg bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-space-md">
        <input type="hidden" name="unit" id="filter-unit-input" value="{{ $selectedUnit }}">
        <input type="hidden" name="period" id="filter-period-input" value="{{ $selectedPeriod }}">

        <div class="flex flex-wrap items-center gap-space-sm">
            <span class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1 mr-1">
                <span class="material-symbols-outlined text-[18px]">filter_alt</span>
                Lingkup Unit:
            </span>
            @foreach($unitFilters as $unitKey => $unitLabel)
                <button
                    type="button"
                    onclick="applyUnitFilter('{{ $unitKey }}')"
                    class="filter-unit-btn px-3 py-1.5 rounded-lg font-label-sm text-label-sm transition-all {{ $selectedUnit === $unitKey ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container text-on-surface hover:bg-surface-variant' }}"
                    data-unit="{{ $unitKey }}"
                >
                    {{ $unitLabel }}
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-space-sm shrink-0 self-end lg:self-auto">
            <div class="flex items-center bg-surface-container rounded-lg p-1">
                @foreach($periodLabels as $periodKey => $periodText)
                    <button
                        type="button"
                        onclick="applyPeriodFilter('{{ $periodKey }}')"
                        class="px-2.5 py-1 rounded font-label-sm text-label-sm transition-colors {{ $selectedPeriod === $periodKey ? 'bg-surface-container-lowest text-primary shadow-sm font-body-semibold' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        {{ $periodText }}
                    </button>
                @endforeach
            </div>
            <div class="relative">
                <span class="material-symbols-outlined text-[18px] text-outline absolute left-2.5 top-2.5 pointer-events-none">calendar_today</span>
                <input name="date_range" class="pl-8 pr-3 py-1.5 text-label-sm font-label-sm rounded-lg bg-surface-container text-on-surface focus:outline-none cursor-pointer w-44" readonly type="text" value="{{ $dateRange }}"/>
            </div>
        </div>
    </form>

    <!-- Primary Executive KPI Bento Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-gutter-desktop mb-space-xl">
        <!-- KPI 1: Total Pemasukan -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
            <div class="absolute -right-3 -bottom-3 w-20 h-20 bg-secondary-container/40 rounded-full blur-xl group-hover:scale-125 transition-transform pointer-events-none"></div>
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-title-md text-title-md text-on-surface-variant">Pemasukan Konsolidasi</span>
                <div class="w-9 h-9 rounded-lg bg-secondary-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[20px]">trending_up</span>
                </div>
            </div>
            <div class="font-metric-lg text-metric-lg text-primary tracking-tight mb-space-xs">
                Rp {{ number_format($kpi['pemasukan'], 0, ',', '.') }}
            </div>
            <div class="flex items-center gap-space-xs font-caption text-caption">
                <span class="inline-flex items-center text-secondary font-body-semibold">
                    <span class="material-symbols-outlined text-[16px]">arrow_upward</span> {{ $kpi['growth_mom'] }}
                </span>
                <span class="text-on-surface-variant">vs bulan sebelumnya (MoM)</span>
            </div>
            <div class="mt-space-md pt-space-xs flex justify-between items-center text-caption font-caption text-outline">
                <span>Target Bulanan: Rp {{ number_format($kpi['target'], 0, ',', '.') }}</span>
                <span class="text-primary font-body-semibold">{{ number_format($kpi['target_achievement'], 1) }}%</span>
            </div>
            <div class="w-full h-1.5 bg-surface-container rounded-full mt-1.5 overflow-hidden">
                <div class="h-full bg-primary rounded-full" style="width: {{ $kpi['target_bar'] }}%;"></div>
            </div>
        </div>

        <!-- KPI 2: Total Pengeluaran -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
            <div class="absolute -right-3 -bottom-3 w-20 h-20 bg-tertiary-fixed/30 rounded-full blur-xl group-hover:scale-125 transition-transform pointer-events-none"></div>
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-title-md text-title-md text-on-surface-variant">Beban &amp; Pengeluaran</span>
                <div class="w-9 h-9 rounded-lg bg-tertiary-fixed text-tertiary-container flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">payments</span>
                </div>
            </div>
            <div class="font-metric-lg text-metric-lg text-tertiary-container tracking-tight mb-space-xs">
                Rp {{ number_format($kpi['beban'], 0, ',', '.') }}
            </div>
            <div class="flex items-center gap-space-xs font-caption text-caption">
                <span class="inline-flex items-center text-secondary font-body-semibold">
                    <span class="material-symbols-outlined text-[16px]">check_circle</span> Rasio Beban {{ $kpi['rasio_beban'] }}
                </span>
                <span class="text-on-surface-variant">dari omzet (Batas aman &lt;45%)</span>
            </div>
            <div class="mt-space-md pt-space-xs flex justify-between items-center text-caption font-caption text-outline">
                <span>Alokasi Operasional Terpakai</span>
                <span class="text-on-surface font-body-semibold">Rp {{ $kpi['beban_juta'] }}M / {{ $kpi['alokasi_juta'] }}M</span>
            </div>
            <div class="w-full h-1.5 bg-surface-container rounded-full mt-1.5 overflow-hidden">
                <div class="h-full bg-tertiary-fixed-dim rounded-full" style="width: {{ $kpi['opex_usage_percent'] }}%;"></div>
            </div>
        </div>

        <!-- KPI 3: Laba Bersih Konsolidasi -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
            <div class="absolute -right-3 -bottom-3 w-20 h-20 bg-primary-fixed/40 rounded-full blur-xl group-hover:scale-125 transition-transform pointer-events-none"></div>
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-title-md text-title-md text-on-surface-variant">Laba Bersih Konsolidasi</span>
                <div class="w-9 h-9 rounded-lg bg-primary-fixed text-on-primary-fixed-variant flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                </div>
            </div>
            <div class="font-metric-lg text-metric-lg text-primary tracking-tight mb-space-xs">
                Rp {{ number_format($kpi['laba_bersih'], 0, ',', '.') }}
            </div>
            <div class="flex items-center gap-space-xs font-caption text-caption">
                <span class="inline-flex items-center text-primary font-body-semibold">
                    <span class="material-symbols-outlined text-[16px]">show_chart</span> Net Margin {{ $kpi['net_margin'] }}
                </span>
                <span class="text-on-surface-variant">Kinerja Sangat Unggul</span>
            </div>
            <div class="mt-space-md pt-space-xs flex justify-between items-center text-caption font-caption text-outline">
                <span>Alokasi PADes (40% Regulasi)</span>
                <span class="text-primary font-body-semibold">Rp {{ number_format($kpi['alokasi_pades'], 0, ',', '.') }}</span>
            </div>
            <div class="w-full h-1.5 bg-surface-container rounded-full mt-1.5 overflow-hidden">
                <div class="h-full bg-primary rounded-full" style="width: {{ $kpi['net_margin_bar'] }}%;"></div>
            </div>
        </div>

        <!-- KPI 4: Indeks Kesehatan & Tata Kelola -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-title-md text-title-md text-on-surface-variant">Kesehatan BUMDes</span>
                <div class="w-9 h-9 rounded-lg bg-surface-container-high text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">health_and_safety</span>
                </div>
            </div>
            <div class="flex items-baseline gap-2 mb-space-xs">
                <span class="font-metric-lg text-metric-lg text-secondary">{{ $kpi['kesehatan_skor'] }}</span>
                <span class="font-label-sm text-label-sm px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-body-semibold">{{ $kpi['kesehatan_label'] }}</span>
            </div>
            <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant">
                <span>Standar Akuntabilitas Permendesa No. 3/2021</span>
            </div>
            <div class="mt-space-md pt-space-xs flex justify-between items-center text-caption font-caption text-outline">
                <span>Status Audit Triwulan III</span>
                <span class="text-secondary font-body-semibold">WTP (Tanpa Catatan)</span>
            </div>
            <div class="w-full h-1.5 bg-surface-container rounded-full mt-1.5 overflow-hidden">
                <div class="h-full bg-secondary rounded-full" style="width: {{ $kpi['kesehatan_bar'] }}%;"></div>
            </div>
        </div>
    </div>

    <!-- Deep Analytics Row: Trends & Sector Distribution -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop mb-space-xl">
        <!-- 6-Month Comparative Trend Chart -->
        <div class="lg:col-span-8 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm mb-space-md">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface">Tren Pendapatan, Beban &amp; Laba</h3>
                        <span class="font-caption text-caption px-2 py-0.5 rounded bg-surface-container text-on-surface-variant">Mei – Oktober 2024</span>
                    </div>
                    <p class="font-caption text-caption text-on-surface-variant">Visualisasi performa fiskal semester berjalan dalam jutaan Rupiah (Jt)</p>
                </div>
                <div class="flex items-center gap-space-md font-caption text-caption">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-primary"></span>
                        <span class="text-on-surface-variant">Pendapatan</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-tertiary-fixed-dim"></span>
                        <span class="text-on-surface-variant">Beban</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-secondary"></span>
                        <span class="text-on-surface-variant">Laba Bersih</span>
                    </div>
                </div>
            </div>

            <!-- Custom SVG Chart Canvas -->
            <div class="w-full h-64 relative flex items-end">
                <svg class="w-full h-full" fill="none" preserveAspectRatio="none" viewBox="0 0 680 240">
                    <!-- Horizontal Grid Lines -->
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="3 3" x1="40" x2="670" y1="20" y2="20"></line>
                    <text class="text-[10px] text-outline" fill="currentColor" x="10" y="24">50Jt</text>
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="3 3" x1="40" x2="670" y1="75" y2="75"></line>
                    <text class="text-[10px] text-outline" fill="currentColor" x="10" y="79">37.5Jt</text>
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="3 3" x1="40" x2="670" y1="130" y2="130"></line>
                    <text class="text-[10px] text-outline" fill="currentColor" x="10" y="134">25Jt</text>
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="3 3" x1="40" x2="670" y1="185" y2="185"></line>
                    <text class="text-[10px] text-outline" fill="currentColor" x="10" y="189">12.5Jt</text>
                    <line class="text-outline-variant" stroke="currentColor" x1="40" x2="670" y1="220" y2="220"></line>

                    <!-- MEI (38Jt, 14Jt, 24Jt) -->
                    <g transform="translate(65, 0)">
                        <rect class="fill-primary" height="154" opacity="0.9" rx="2" width="16" x="0" y="66"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="62" rx="2" width="16" x="18" y="158"></rect>
                        <rect class="fill-secondary" height="106" rx="2" width="16" x="36" y="114"></rect>
                        <text class="text-[11px] text-on-surface-variant font-label-sm" fill="currentColor" text-anchor="middle" x="26" y="235">Mei</text>
                    </g>

                    <!-- JUN (41Jt, 15Jt, 26Jt) -->
                    <g transform="translate(165, 0)">
                        <rect class="fill-primary" height="167" opacity="0.9" rx="2" width="16" x="0" y="53"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="66" rx="2" width="16" x="18" y="154"></rect>
                        <rect class="fill-secondary" height="114" rx="2" width="16" x="36" y="106"></rect>
                        <text class="text-[11px] text-on-surface-variant font-label-sm" fill="currentColor" text-anchor="middle" x="26" y="235">Jun</text>
                    </g>

                    <!-- JUL (40Jt, 14.5Jt, 25.5Jt) -->
                    <g transform="translate(265, 0)">
                        <rect class="fill-primary" height="162" opacity="0.9" rx="2" width="16" x="0" y="58"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="64" rx="2" width="16" x="18" y="156"></rect>
                        <rect class="fill-secondary" height="112" rx="2" width="16" x="36" y="108"></rect>
                        <text class="text-[11px] text-on-surface-variant font-label-sm" fill="currentColor" text-anchor="middle" x="26" y="235">Jul</text>
                    </g>

                    <!-- AGU (44Jt, 15.2Jt, 28.8Jt) -->
                    <g transform="translate(365, 0)">
                        <rect class="fill-primary" height="180" opacity="0.9" rx="2" width="16" x="0" y="40"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="67" rx="2" width="16" x="18" y="153"></rect>
                        <rect class="fill-secondary" height="127" rx="2" width="16" x="36" y="93"></rect>
                        <text class="text-[11px] text-on-surface-variant font-label-sm" fill="currentColor" text-anchor="middle" x="26" y="235">Agu</text>
                    </g>

                    <!-- SEP (43.2Jt, 15.8Jt, 27.4Jt) -->
                    <g transform="translate(465, 0)">
                        <rect class="fill-primary" height="176" opacity="0.9" rx="2" width="16" x="0" y="44"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="70" rx="2" width="16" x="18" y="150"></rect>
                        <rect class="fill-secondary" height="120" rx="2" width="16" x="36" y="100"></rect>
                        <text class="text-[11px] text-on-surface-variant font-label-sm" fill="currentColor" text-anchor="middle" x="26" y="235">Sep</text>
                    </g>

                    <!-- OKT (Berjalan: 48.65Jt, 16.32Jt, 32.33Jt) -->
                    <g transform="translate(565, 0)">
                        <rect class="fill-primary" height="199" rx="2" width="16" x="0" y="21"></rect>
                        <rect class="fill-tertiary-fixed" height="72" rx="2" width="16" x="18" y="148"></rect>
                        <rect class="fill-secondary" height="142" rx="2" width="16" x="36" y="78"></rect>
                        <circle class="fill-secondary-container" cx="8" cy="21" r="3"></circle>
                        <text class="text-[11px] text-primary font-body-semibold" fill="currentColor" text-anchor="middle" x="26" y="235">Okt*</text>
                    </g>
                </svg>
            </div>

            <div class="mt-space-md pt-space-sm border-t-0 flex flex-wrap items-center justify-between font-caption text-caption text-on-surface-variant">
                <span>*Catatan Direksi: Bulan Oktober mencatatkan performa tertinggi disokong lonjakan kunjungan Ekowisata &amp; efisiensi operasional PAM.</span>
                <span class="font-body-semibold text-primary">Rata-rata Margin Semester I-II: 63.8%</span>
            </div>
        </div>

        <!-- Sector Profit Contribution Donut & Analytics -->
        <div class="lg:col-span-4 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-space-sm">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Kontribusi Laba Unit</h3>
                    <span class="material-symbols-outlined text-outline text-[20px]" title="Distribusi laba bersih per unit usaha">pie_chart</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mb-space-md">Pangsa pembentukan laba bersih total Rp 32.330.000</p>

                <!-- Donut Visualization -->
                <div class="relative w-44 h-44 mx-auto my-2 flex items-center justify-center">
                    <svg class="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
                        <circle class="text-surface-container" cx="50" cy="50" fill="transparent" r="38" stroke="currentColor" stroke-width="14"></circle>
                        <circle class="text-primary" cx="50" cy="50" fill="transparent" r="38" stroke="currentColor" stroke-dasharray="159.7 238.76" stroke-dashoffset="0" stroke-width="14"></circle>
                        <circle class="text-secondary" cx="50" cy="50" fill="transparent" r="38" stroke="currentColor" stroke-dasharray="58.0 238.76" stroke-dashoffset="-159.7" stroke-width="14"></circle>
                        <circle class="text-secondary-fixed-dim" cx="50" cy="50" fill="transparent" r="38" stroke="currentColor" stroke-dasharray="19.5 238.76" stroke-dashoffset="-217.7" stroke-width="14"></circle>
                        <circle class="text-tertiary-fixed-dim" cx="50" cy="50" fill="transparent" r="38" stroke="currentColor" stroke-dasharray="1.5 238.76" stroke-dashoffset="-237.2" stroke-width="14"></circle>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="font-caption text-caption text-on-surface-variant">Penopang Utama</span>
                        <span class="font-metric-md text-metric-md text-primary leading-tight">66.9%</span>
                        <span class="font-label-sm text-label-sm text-secondary font-body-semibold">PAM Desa</span>
                    </div>
                </div>
            </div>

            <!-- Sector Breakdown List -->
            <div class="space-y-space-xs mt-space-sm">
                @foreach($donutSegments as $segment)
                    <div class="flex items-center justify-between p-2 rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full {{ $segment['dot_class'] }} shrink-0"></span>
                            <span class="font-label-md text-label-md text-on-surface truncate">{{ $segment['nama'] }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Rp {{ number_format($segment['nominal'], 0, ',', '.') }}</span>
                            <span class="font-caption text-caption text-outline ml-1">({{ $segment['persen'] }})</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Master Unit Performance Matrix (Executive Level) -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-xl">
        <div class="p-space-lg bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-space-md">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Matriks Performa Komparatif Seluruh Unit Usaha</h3>
                    <span class="font-caption text-caption px-2 py-0.5 rounded-full bg-primary-fixed text-on-primary-fixed font-body-semibold">5 Unit Terdata</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mt-0.5">Penetapan akuntabilitas finansial, beban operasional, dan kepatuhan audit per unit usaha.</p>
            </div>
            <div class="flex items-center gap-space-sm">
                <span class="font-caption text-caption text-on-surface-variant flex items-center gap-1 bg-surface-container-lowest px-3 py-1.5 rounded-lg shadow-sm">
                    <span class="material-symbols-outlined text-[16px] text-primary">info</span>
                    Data terenkripsi dan tersinkronisasi otomatis dengan Buku Besar Pengelola.
                </span>
            </div>
        </div>

        <!-- Table Container -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="tabel-matriks-unit">
                <thead>
                    <tr class="bg-surface-container font-label-md text-label-md text-on-surface uppercase tracking-wider">
                        <th class="py-3.5 px-space-lg">Unit Usaha &amp; Penanggung Jawab</th>
                        <th class="py-3.5 px-space-md text-right">Pendapatan Kotor</th>
                        <th class="py-3.5 px-space-md text-right">Beban Operasional</th>
                        <th class="py-3.5 px-space-md text-right">Laba Bersih</th>
                        <th class="py-3.5 px-space-md text-center">Rasio Profitabilitas</th>
                        <th class="py-3.5 px-space-md text-center">Status Audit Triwulan</th>
                        <th class="py-3.5 px-space-lg text-center">Tindakan Direksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-0 text-body-md font-body-md text-on-surface">
                    @foreach($unitMatrix as $unitRow)
                        <tr class="hover:bg-surface-container-low transition-colors searchable-executive-item {{ $unitRow['row_bg'] }}">
                            <td class="py-4 px-space-lg">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg {{ $unitRow['icon_bg'] }} flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">{{ $unitRow['icon'] }}</span>
                                    </div>
                                    <div>
                                        <div class="font-body-semibold text-body-semibold text-on-surface">{{ $unitRow['nama'] }}</div>
                                        <div class="font-caption text-caption text-on-surface-variant">{{ $unitRow['pj'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-space-md text-right {{ $unitRow['aktif'] ? 'font-body-semibold text-primary' : 'text-outline' }}">
                                Rp {{ number_format($unitRow['pendapatan'], 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-space-md text-right {{ $unitRow['aktif'] ? 'text-tertiary-container' : 'text-outline' }}">
                                Rp {{ number_format($unitRow['beban'], 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-space-md text-right {{ $unitRow['aktif'] ? 'font-body-semibold text-secondary' : 'text-outline' }}">
                                Rp {{ number_format($unitRow['laba'], 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-space-md text-center">
                                @if($unitRow['aktif'])
                                    <span class="inline-flex items-center gap-1 font-body-semibold {{ $unitRow['rasio_class'] }} font-label-sm text-label-sm px-2 py-0.5 rounded">
                                        {{ $unitRow['rasio_label'] }}
                                    </span>
                                @else
                                    <span class="font-caption text-caption text-outline">{{ $unitRow['rasio_label'] }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-space-md text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full {{ $unitRow['audit_class'] }} font-label-sm text-label-sm">
                                    <span class="material-symbols-outlined text-[14px]">{{ $unitRow['audit_icon'] }}</span> {{ $unitRow['audit_label'] }}
                                </span>
                            </td>
                            <td class="py-4 px-space-lg text-center">
                                @if($unitRow['aktif'])
                                    <a href="{{ route('laporan-laba-rugi', ['unit' => $unitRow['key']]) }}" class="px-3 py-1.5 rounded-lg bg-surface-container hover:bg-surface-variant text-primary font-label-sm text-label-sm transition-colors inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">pageview</span>
                                        Rincian Akun
                                    </a>
                                @else
                                    <button type="button" disabled class="px-3 py-1.5 rounded-lg bg-surface-container text-outline font-label-sm text-label-sm cursor-not-allowed">
                                        Tidak Ada Data
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Table Footer / Summary -->
        <div class="p-space-md bg-surface-container flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-md text-label-md">
            <div class="flex items-center gap-2 text-on-surface-variant">
                <span class="material-symbols-outlined text-[18px]">balance</span>
                <span>Total Konsolidasian: <strong class="text-on-surface">5 Unit Bisnis</strong> (4 Aktif Beroperasi, 1 Pra-Operasional)</span>
            </div>
            <div class="flex items-center gap-space-lg">
                <div class="text-right">
                    <span class="font-caption text-caption text-outline">Akumulasi Omzet:</span>
                    <span class="font-body-semibold text-body-semibold text-primary ml-1">Rp 48.650.000</span>
                </div>
                <div class="text-right">
                    <span class="font-caption text-caption text-outline">Total Laba Bersih:</span>
                    <span class="font-body-semibold text-body-semibold text-secondary ml-1">Rp 32.330.000</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Dual Column: Governance/Audit Monitoring & Significant Transactions Watchlist -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop mb-space-xl">
        <!-- Governance & Risk Oversight (Audit Log Feed) -->
        <div class="lg:col-span-6 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-space-sm">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-primary text-on-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">verified</span>
                        </div>
                        <div>
                            <h3 class="font-headline-sm text-headline-sm text-on-surface">Integritas &amp; Audit Log Harian</h3>
                            <p class="font-caption text-caption text-on-surface-variant">Pengawasan tata kelola entri akuntansi (SOP Pengelola Operasional)</p>
                        </div>
                    </div>
                    <span class="font-caption text-caption px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-body-semibold">
                        Status: Tertib
                    </span>
                </div>

                <!-- Activity Metric Counters -->
                <div class="grid grid-cols-3 gap-space-sm my-space-md">
                    <div class="p-space-sm rounded-lg bg-surface-container text-center">
                        <div class="font-metric-md text-metric-md text-primary">{{ $auditCounters['hari_ini'] }}</div>
                        <div class="font-caption text-caption text-on-surface-variant">Transaksi Hari Ini</div>
                    </div>
                    <div class="p-space-sm rounded-lg bg-surface-container text-center">
                        <div class="font-metric-md text-metric-md text-secondary">{{ $auditCounters['koreksi_valid'] }}</div>
                        <div class="font-caption text-caption text-on-surface-variant">Koreksi Valid</div>
                    </div>
                    <div class="p-space-sm rounded-lg bg-surface-container text-center">
                        <div class="font-metric-md text-metric-md text-tertiary-container">{{ $auditCounters['batal_audit'] }}</div>
                        <div class="font-caption text-caption text-on-surface-variant">Batal &amp; Catat Audit</div>
                    </div>
                </div>

                <!-- Recent Audit Log Entries List -->
                <div class="space-y-space-sm">
                    @foreach($auditLogs as $log)
                        <div class="p-3 rounded-lg bg-surface-container-low flex items-start gap-3 searchable-executive-item">
                            <div class="w-7 h-7 rounded-full {{ $log['icon_class'] }} flex items-center justify-center shrink-0 mt-0.5">
                                <span class="material-symbols-outlined text-[16px]">{{ $log['icon'] }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="font-body-semibold text-body-semibold text-on-surface truncate">{{ $log['judul'] }}</span>
                                    <span class="font-caption text-caption text-outline">{{ $log['waktu'] }}</span>
                                </div>
                                <p class="font-caption text-caption text-on-surface-variant">
                                    {{ $log['deskripsi'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-space-md pt-space-sm border-t-0 flex items-center justify-between">
                <span class="font-caption text-caption text-outline">Log tersimpan secara permanen &amp; tidak dapat dihapus (Immutable Audit Trail).</span>
                <a href="{{ route('audit-log.index') }}" class="font-label-md text-label-md text-primary font-body-semibold hover:underline flex items-center gap-1">
                    Buka Seluruh Audit Log (UC14)
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>
        </div>

        <!-- Significant Transactions Watchlist (> Rp 3.000.000) -->
        <div class="lg:col-span-6 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-space-sm">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-tertiary-fixed text-tertiary-container flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[18px]">policy</span>
                        </div>
                        <div>
                            <h3 class="font-headline-sm text-headline-sm text-on-surface">Peninjauan Transaksi Signifikan</h3>
                            <p class="font-caption text-caption text-on-surface-variant">Pencairan &amp; penerimaan dana nominal besar (&gt; Rp 3.000.000)</p>
                        </div>
                    </div>
                    <span class="font-caption text-caption px-2.5 py-1 rounded-full bg-surface-container text-on-surface-variant">
                        {{ $periodLabels[$selectedPeriod] ?? 'Oktober 2024' }}
                    </span>
                </div>

                <div class="space-y-space-sm mt-space-md">
                    @forelse($significantTransactions as $trx)
                        <div class="p-3.5 rounded-lg bg-surface-container-low flex items-center justify-between gap-space-md searchable-executive-item">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg {{ $trx['icon_class'] }} flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">{{ $trx['icon'] }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-body-semibold text-body-semibold text-on-surface truncate">{{ $trx['judul'] }}</div>
                                    <div class="font-caption text-caption text-on-surface-variant">{{ $trx['meta'] }}</div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-body-semibold text-body-semibold {{ $trx['nominal_class'] }}">{{ $trx['nominal_label'] }}</div>
                                <span class="font-label-sm text-label-sm {{ $trx['status_class'] }}">{{ $trx['status_label'] }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 rounded-lg bg-surface-container-low text-center font-caption text-caption text-outline">
                            Tidak ada transaksi di atas Rp 3.000.000 pada lingkup unit terpilih.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-space-md pt-space-sm border-t-0 flex items-center justify-between">
                <span class="font-caption text-caption text-on-surface-variant">Menampilkan {{ count($significantTransactions) }} transaksi bernilai di atas ambang batas pengawasan.</span>
                <a href="{{ route('transaksi-keuangan.index') }}" class="font-label-md text-label-md text-primary font-body-semibold hover:underline flex items-center gap-1">
                    Pantau Transaksi Lengkap
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Executive Fast Access & Operational Governance Notice -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop mb-space-lg">
        <!-- Quick Access Hub for Director (Read-Only) -->
        <div class="lg:col-span-8 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
            <div class="flex items-center justify-between mb-space-md">
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Pusat Navigasi &amp; Penelusuran Direksi</h3>
                    <p class="font-caption text-caption text-on-surface-variant">Akses instan modul pengawasan, audit, serta perancangan kebijakan fiskal desa</p>
                </div>
                <span class="font-label-sm text-label-sm text-on-primary-fixed-variant bg-primary-fixed px-3 py-1 rounded-full font-body-semibold">
                    Hak Akses: Penelaah
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-space-md">
                <a class="p-space-md rounded-xl bg-surface-container hover:bg-surface-container-high transition-colors group flex flex-col justify-between h-36" href="{{ route('transaksi-keuangan.index') }}">
                    <div class="w-10 h-10 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center group-hover:scale-105 transition-transform shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">find_in_page</span>
                    </div>
                    <div>
                        <div class="font-body-semibold text-body-semibold text-on-surface leading-tight">Pantau Transaksi</div>
                        <div class="font-caption text-caption text-on-surface-variant mt-0.5">Penelusuran multi-filter read-only</div>
                    </div>
                </a>

                <a class="p-space-md rounded-xl bg-surface-container hover:bg-surface-container-high transition-colors group flex flex-col justify-between h-36" href="{{ route('laporan-laba-rugi') }}">
                    <div class="w-10 h-10 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center group-hover:scale-105 transition-transform shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">bar_chart</span>
                    </div>
                    <div>
                        <div class="font-body-semibold text-body-semibold text-on-surface leading-tight">Laba Rugi Komprehensif</div>
                        <div class="font-caption text-caption text-on-surface-variant mt-0.5">Laporan standar SAK ETAP/EP</div>
                    </div>
                </a>

                <a class="p-space-md rounded-xl bg-surface-container hover:bg-surface-container-high transition-colors group flex flex-col justify-between h-36" href="{{ route('audit-log.index') }}">
                    <div class="w-10 h-10 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center group-hover:scale-105 transition-transform shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">history_edu</span>
                    </div>
                    <div>
                        <div class="font-body-semibold text-body-semibold text-on-surface leading-tight">Audit Log UC14</div>
                        <div class="font-caption text-caption text-on-surface-variant mt-0.5">Jejak kronologis perbaikan data</div>
                    </div>
                </a>

                <a class="p-space-md rounded-xl bg-surface-container hover:bg-surface-container-high transition-colors group flex flex-col justify-between h-36" href="{{ route('laporan-laba-rugi') }}">
                    <div class="w-10 h-10 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center group-hover:scale-105 transition-transform shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">print</span>
                    </div>
                    <div>
                        <div class="font-body-semibold text-body-semibold text-on-surface leading-tight">Ekspor &amp; Musdes</div>
                        <div class="font-caption text-caption text-on-surface-variant mt-0.5">Berkas PDF/XLSX siap cetak</div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Governance Policy Callout Box -->
        <div class="lg:col-span-4 bg-primary-container text-on-primary rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 mb-space-sm">
                    <span class="material-symbols-outlined text-on-primary text-[24px]">gavel</span>
                    <h4 class="font-title-md text-title-md text-on-primary">SOP Tata Kelola Keuangan</h4>
                </div>
                <p class="font-caption text-caption text-on-primary-container leading-relaxed">
                    Sesuai AD/ART dan SOP Tata Kelola Desa Tirta Mandiri:
                </p>
                <ul class="font-caption text-caption text-on-primary-container space-y-2 mt-space-sm">
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[16px] text-secondary-container shrink-0 mt-0.5">check</span>
                        <span>Penambahan, revisi, dan pembatalan jurnal transaksi operasional adalah wewenang <strong>Pengelola Keuangan</strong>.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[16px] text-secondary-container shrink-0 mt-0.5">check</span>
                        <span>Direktur BUMDes memegang hak periksa dan pengawasan menyeluruh (Read-Only) guna menjaga independensi audit.</span>
                    </li>
                </ul>
            </div>

            <div class="mt-space-md pt-space-sm border-t border-primary/40 flex items-center justify-between text-on-primary-container font-caption text-caption">
                <span>Klarifikasi Akun? Hubungi Pengelola:</span>
                <a href="{{ route('dashboard-pengelola') }}" class="text-on-primary font-body-semibold hover:underline flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">contact_support</span>
                    Bpk. Hartono
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Status Kepatuhan Kemendesa -->
<div id="compliance-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
    <div class="bg-surface-container-lowest rounded-xl max-w-md w-full p-space-lg shadow-xl">
        <div class="flex items-center justify-between mb-3">
            <div class="flex items-center gap-2 text-primary font-headline-sm text-headline-sm">
                <span class="material-symbols-outlined">verified_user</span>
                <span>Kepatuhan Regulasi Kemendesa</span>
            </div>
            <button type="button" onclick="closeComplianceModal()" class="p-1 rounded-lg hover:bg-surface-container text-outline">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>
        <p class="font-body-md text-body-md text-on-surface-variant mb-4">
            Pelaporan keuangan BUMDes Tirta Mandiri Sejahtera telah memenuhi struktur baku <strong>Permendesa PDTT No. 3 Tahun 2021</strong> dan standar akuntansi <strong>SAK-ETAP</strong>.
        </p>
        <div class="bg-surface-container-low rounded-lg p-3 space-y-2 text-caption font-caption text-on-surface mb-4">
            <div class="flex justify-between"><span>Opini Audit Triwulan III:</span><strong class="text-secondary">Wajar Tanpa Pengecualian (WTP)</strong></div>
            <div class="flex justify-between"><span>Alokasi PADes Wajib (40%):</span><strong class="text-primary">Rp {{ number_format($kpi['alokasi_pades'], 0, ',', '.') }}</strong></div>
            <div class="flex justify-between"><span>Keseimbangan Buku Besar:</span><strong class="text-secondary">100% Terverifikasi</strong></div>
        </div>
        <div class="flex justify-end">
            <button type="button" onclick="closeComplianceModal()" class="px-4 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md hover:bg-primary-container">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function applyUnitFilter(unitKey) {
        document.getElementById('filter-unit-input').value = unitKey;
        document.getElementById('executive-filter-form').submit();
    }

    function applyPeriodFilter(periodKey) {
        document.getElementById('filter-period-input').value = periodKey;
        document.getElementById('executive-filter-form').submit();
    }

    function openComplianceModal() {
        const modal = document.getElementById('compliance-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeComplianceModal() {
        const modal = document.getElementById('compliance-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Pencarian cepat pada tabel matriks unit, audit log, dan transaksi signifikan
    document.getElementById('global-executive-search')?.addEventListener('input', function (e) {
        const keyword = e.target.value.toLowerCase();
        document.querySelectorAll('.searchable-executive-item').forEach(el => {
            el.style.display = el.textContent.toLowerCase().includes(keyword) ? '' : 'none';
        });
    });
</script>
@endpush
