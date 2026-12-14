@extends('layouts.app-akun')

@section('title', 'Dashboard Pengawasan Pemerintah Desa')

@section('content')
<div class="flex flex-col w-full">
    <!-- Header -->
    <div class="mb-space-lg bg-surface-container-low rounded-xl p-space-md shadow-sm flex items-center gap-space-md">
        <div class="w-11 h-11 rounded-xl bg-primary text-on-primary flex items-center justify-center shrink-0 shadow-sm">
            <span class="material-symbols-outlined text-[24px]">account_balance</span>
        </div>
        <div class="flex flex-col min-w-0">
            <h1 class="font-headline-sm text-headline-sm text-on-surface">Dashboard Pengawasan Pemerintah Desa</h1>
            <p class="font-body-md text-body-md text-on-surface-variant">
                {{ $desaInfo }} • Entitas: <strong class="text-primary font-body-semibold">{{ $entitasNama }}</strong>
            </p>
        </div>
    </div>

    <!-- Filter Periode & Unit -->
    <form method="GET" action="{{ route('dashboard-pemerintah-desa') }}" id="pemdes-filter-form" class="bg-surface-container-lowest rounded-xl p-space-md mb-space-lg shadow-sm flex flex-col md:flex-row items-stretch md:items-center justify-between gap-space-md">
        <div class="flex items-center flex-wrap gap-space-sm">
            <div class="flex items-center gap-2 bg-surface-container px-3 py-2 rounded-lg">
                <span class="material-symbols-outlined text-primary text-[18px]">calendar_today</span>
                <label class="font-caption text-caption text-on-surface-variant font-semibold" for="filter-period">Periode:</label>
                <select name="period" onchange="document.getElementById('pemdes-filter-form').submit()" class="bg-transparent font-title-md text-title-md text-on-surface outline-none cursor-pointer" id="filter-period">
                    @foreach($periodOptions as $periodKey => $periodLabel)
                        <option value="{{ $periodKey }}" {{ $selectedPeriod === $periodKey ? 'selected' : '' }}>{{ $periodLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 bg-surface-container px-3 py-2 rounded-lg">
                <span class="material-symbols-outlined text-primary text-[18px]">storefront</span>
                <label class="font-caption text-caption text-on-surface-variant font-semibold" for="filter-unit">Unit:</label>
                <select name="unit" onchange="document.getElementById('pemdes-filter-form').submit()" class="bg-transparent font-title-md text-title-md text-on-surface outline-none cursor-pointer" id="filter-unit">
                    @foreach($unitOptions as $unitKey => $unitLabel)
                        <option value="{{ $unitKey }}" {{ $selectedUnit === $unitKey ? 'selected' : '' }}>{{ $unitLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Status Data -->
        <div class="flex items-center justify-end gap-2 text-on-surface-variant px-2">
            <span class="material-symbols-outlined text-secondary text-[18px]">fact_check</span>
            <span class="font-caption text-caption">{{ $statusKunciBuku }}</span>
        </div>
    </form>

    <!-- Ringkasan Keuangan -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-space-md mb-space-lg">
        <!-- Card 1: Pemasukan -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Pemasukan</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[18px]">payments</span>
                </div>
            </div>
            <div class="my-3">
                <div class="font-metric-lg text-metric-lg text-on-surface tracking-tight">Rp {{ number_format($metrics['pemasukan'], 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- Card 2: Beban Usaha -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Beban Usaha</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                </div>
            </div>
            <div class="my-3">
                <div class="font-metric-lg text-metric-lg text-on-surface tracking-tight">Rp {{ number_format($metrics['beban'], 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- Card 3: Laba Bersih -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Laba Bersih</span>
                <div class="w-8 h-8 rounded-lg bg-secondary-container/40 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[18px]">account_balance_wallet</span>
                </div>
            </div>
            <div class="my-3">
                <div class="font-metric-lg text-metric-lg text-primary tracking-tight">Rp {{ number_format($metrics['laba_bersih'], 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- Card 4: Alokasi PADes -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Alokasi PADes</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-[18px]">account_balance</span>
                </div>
            </div>
            <div class="my-3">
                <div class="font-metric-lg text-metric-lg text-on-surface tracking-tight">Rp {{ number_format($dividen['pades'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    <!-- Tren & Alokasi Laba -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg mb-space-lg">
        <!-- Visual 1: Tren Keuangan (7 Cols) -->
        <div class="lg:col-span-7 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-space-md">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Tren Keuangan</h2>
                    <p class="font-caption text-caption text-on-surface-variant">Pendapatan, beban, dan laba bersih per bulan</p>
                </div>
                <div class="flex items-center gap-3 font-caption text-caption">
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-primary"></span> Pendapatan</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-tertiary-fixed-dim"></span> Beban</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-secondary"></span> Surplus Bersih</span>
                </div>
            </div>

            <!-- Dynamic SVG Chart -->
            <div class="w-full h-64 relative flex items-end">
                <div class="w-full h-full flex items-end justify-between gap-2 px-2">
                    @foreach($trend as $month)
                        <div class="flex-1 flex flex-col items-center gap-1.5">
                            <div class="w-full flex items-end justify-center gap-1 h-52">
                                <div class="w-1/3 bg-primary rounded-t" style="height: {{ max(1, $month['pemasukan_pct']) }}%" title="Pendapatan Rp {{ number_format($month['pemasukan'], 0, ',', '.') }}"></div>
                                <div class="w-1/3 bg-tertiary-fixed-dim rounded-t" style="height: {{ max(1, $month['beban_pct']) }}%" title="Beban Rp {{ number_format($month['beban'], 0, ',', '.') }}"></div>
                                <div class="w-1/3 bg-secondary rounded-t" style="height: {{ max(1, $month['laba_pct']) }}%" title="Laba Rp {{ number_format($month['laba'], 0, ',', '.') }}"></div>
                            </div>
                            <span class="font-caption text-caption {{ $month['active'] ? 'text-primary font-bold' : 'text-on-surface-variant' }}">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-space-md pt-space-sm flex items-center gap-1.5 text-on-surface-variant font-caption text-caption">
                <span class="material-symbols-outlined text-[16px] text-primary">insights</span>
                <span>{{ $periodRangeLabel }}</span>
            </div>
        </div>

        <!-- Visual 2: Alokasi Laba Bersih (5 Cols) -->
        <div class="lg:col-span-5 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Alokasi Laba Bersih</h2>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mb-space-md">Pembagian laba bersih Rp {{ number_format($metrics['laba_bersih'], 0, ',', '.') }}</p>

                <!-- Donut & Breakdown layout -->
                <div class="flex items-center justify-around gap-space-md my-2">
                    <!-- Donut SVG -->
                    <div class="relative w-36 h-36 shrink-0">
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 36 36">
                            <path class="text-surface-container-high" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-width="4"></path>
                            <path class="text-primary" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-dasharray="40, 100" stroke-width="4.5"></path>
                            <path class="text-secondary" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-dasharray="30, 100" stroke-dashoffset="-40" stroke-width="4.5"></path>
                            <path class="text-tertiary-fixed-dim" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-dasharray="20, 100" stroke-dashoffset="-70" stroke-width="4.5"></path>
                            <path class="text-outline" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="currentColor" stroke-dasharray="10, 100" stroke-dashoffset="-90" stroke-width="4.5"></path>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="font-headline-sm text-headline-sm text-primary leading-none">40%</span>
                            <span class="font-caption text-caption text-on-surface-variant">PADes</span>
                        </div>
                    </div>

                    <!-- Breakdown List -->
                    <div class="flex flex-col gap-2 w-full text-on-surface">
                        <div class="flex items-center justify-between text-body-md py-1 border-b border-surface-container">
                            <span class="flex items-center gap-1.5 font-caption text-caption">
                                <span class="w-2.5 h-2.5 rounded-full bg-primary shrink-0"></span> PADes (40%)
                            </span>
                            <span class="font-body-semibold text-caption text-primary">Rp {{ number_format($dividen['pades'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-body-md py-1 border-b border-surface-container">
                            <span class="flex items-center gap-1.5 font-caption text-caption">
                                <span class="w-2.5 h-2.5 rounded-full bg-secondary shrink-0"></span> Tambah Modal (30%)
                            </span>
                            <span class="font-body-semibold text-caption text-on-surface">Rp {{ number_format($dividen['modal'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-body-md py-1 border-b border-surface-container">
                            <span class="flex items-center gap-1.5 font-caption text-caption">
                                <span class="w-2.5 h-2.5 rounded-full bg-tertiary-fixed-dim shrink-0"></span> Dana Cadangan (20%)
                            </span>
                            <span class="font-body-semibold text-caption text-on-surface">Rp {{ number_format($dividen['cadangan'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-body-md py-1">
                            <span class="flex items-center gap-1.5 font-caption text-caption">
                                <span class="w-2.5 h-2.5 rounded-full bg-outline shrink-0"></span> Dana Sosial (10%)
                            </span>
                            <span class="font-body-semibold text-caption text-on-surface">Rp {{ number_format($dividen['sosial'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Performa Unit Usaha -->
    <div class="flex flex-col mb-space-lg">
        <div class="flex items-center justify-between mb-space-md">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Performa Unit Usaha</h2>
                <p class="font-caption text-caption text-on-surface-variant">Kontribusi tiap unit usaha pada periode terpilih</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-space-md">
            @foreach($unitCards as $unit)
                <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow {{ $selectedUnit === $unit['key'] ? 'ring-2 ring-primary' : '' }}">
                    <div>
                        <div class="flex items-start justify-between mb-2">
                            <span class="px-2.5 py-0.5 rounded-full {{ $unit['badge_class'] }} font-caption text-caption font-semibold">{{ $unit['badge'] }}</span>
                            <span class="material-symbols-outlined {{ $unit['icon_class'] }} text-[20px]">{{ $unit['icon'] }}</span>
                        </div>
                        <h3 class="font-title-md text-title-md text-on-surface mb-0.5">{{ $unit['nama'] }}</h3>
                        <p class="font-caption text-caption text-on-surface-variant mb-space-sm">{{ $unit['deskripsi'] }}</p>

                        <div class="bg-surface-container-low rounded-lg p-space-sm space-y-1 mb-space-sm">
                            <div class="flex justify-between font-caption text-caption">
                                <span class="text-on-surface-variant">{{ $unit['label_masuk'] }}</span>
                                <span class="font-body-semibold text-on-surface">Rp {{ number_format($unit['masuk'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between font-caption text-caption">
                                <span class="text-on-surface-variant">{{ $unit['label_beban'] }}</span>
                                <span class="font-body-semibold text-on-surface">Rp {{ number_format($unit['beban'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between font-caption text-caption pt-1 border-t border-surface-container text-primary font-semibold">
                                <span>Surplus Bersih:</span>
                                <span>Rp {{ number_format($unit['surplus'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-on-surface-variant font-caption text-caption pt-1">
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">{{ $unit['footer_icon'] }}</span> {{ $unit['footer_info'] }}</span>
                        <span class="font-body-semibold {{ $unit['footer_status_class'] }}">{{ $unit['footer_status'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Akses Cepat -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md pb-space-md mb-space-md">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Akses Cepat</h2>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
            <!-- Quick Action 1: Laporan Laba Rugi -->
            <a class="group p-space-md rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-start gap-space-md" href="{{ route('laporan-laba-rugi') }}">
                <div class="w-10 h-10 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[20px]">query_stats</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="font-title-md text-title-md text-on-surface group-hover:text-primary transition-colors flex items-center gap-1">
                        Laporan Laba Rugi
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </span>
                    <p class="font-caption text-caption text-on-surface-variant mt-0.5 line-clamp-2">
                        Rincian pendapatan, beban, dan laba per unit.
                    </p>
                </div>
            </a>

            <!-- Quick Action 2: Transaksi -->
            <a class="group p-space-md rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-start gap-space-md" href="{{ route('transaksi-keuangan.index', array_filter(['unit' => $selectedUnit !== 'all' ? $selectedUnit : null])) }}">
                <div class="w-10 h-10 rounded-lg bg-secondary text-on-secondary flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="font-title-md text-title-md text-on-surface group-hover:text-primary transition-colors flex items-center gap-1">
                        Transaksi Keuangan
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </span>
                    <p class="font-caption text-caption text-on-surface-variant mt-0.5 line-clamp-2">
                        {{ $metrics['jumlah_transaksi'] }} transaksi sah pada periode dan unit terpilih.
                    </p>
                </div>
            </a>

            <!-- Quick Action 3: Unduh Berkas Musdes -->
            <div class="p-space-md rounded-xl bg-surface-container-low flex items-start gap-space-md">
                <div class="w-10 h-10 rounded-lg bg-tertiary-container text-on-tertiary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">download_for_offline</span>
                </div>
                <div class="flex flex-col min-w-0 w-full">
                    <span class="font-title-md text-title-md text-on-surface">Unduh Berkas Musdes</span>
                    <p class="font-caption text-caption text-on-surface-variant mt-0.5 mb-2">
                        Bundel pertanggungjawaban APBDes:
                    </p>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('pemdes.unduh-musdes', ['format' => 'pdf', 'period' => $selectedPeriod, 'unit' => $selectedUnit]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-primary text-on-primary font-caption text-caption font-body-semibold hover:bg-primary/90 transition-colors">
                            <span class="material-symbols-outlined text-[14px]">picture_as_pdf</span> PDF Resmi
                        </a>
                        <a href="{{ route('pemdes.unduh-musdes', ['format' => 'xlsx', 'period' => $selectedPeriod, 'unit' => $selectedUnit]) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-container-lowest text-on-surface font-caption text-caption font-body-semibold hover:bg-surface-container-high transition-colors">
                            <span class="material-symbols-outlined text-[14px]">table_view</span> Excel (.xlsx)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
