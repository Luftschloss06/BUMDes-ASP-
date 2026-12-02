@extends('layouts.app-akun')

@section('title', 'Dashboard Pengawasan Pemerintah Desa')

@section('content')
<div class="flex flex-col w-full">
    <!-- Top Governance Ribbon: Legal Authority & Supervision Identity -->
    <div class="relative overflow-hidden rounded-xl bg-surface-container-low p-space-lg mb-space-lg shadow-sm">
        <div class="absolute right-0 top-0 translate-x-12 -translate-y-8 w-64 h-64 rounded-full bg-secondary-container/20 blur-3xl pointer-events-none"></div>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-md relative z-10">
            <div class="flex flex-col gap-1">
                <div class="flex items-center flex-wrap gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-primary text-on-primary font-caption text-caption">
                        <span class="material-symbols-outlined text-[14px]">verified</span>
                        Sistem Pengawasan Resmi Pemdes
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-caption text-caption">
                        <span class="material-symbols-outlined text-[14px]">balance</span>
                        UU Desa No. 6/2014 &amp; PP No. 11/2021
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-caption text-caption">
                        <span class="material-symbols-outlined text-[14px]">visibility</span>
                        Mode Verifikasi &amp; Read-Only
                    </span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight mt-1">
                    Dashboard Pengawasan Pemerintah Desa
                </h1>
                <p class="font-body-md text-body-md text-on-surface-variant">
                    {{ $desaInfo }} • Entitas: <strong class="text-primary font-body-semibold">{{ $entitasNama }}</strong>
                </p>
            </div>

            <!-- Actor Profile & Sync Indicator -->
            <div class="flex items-center gap-space-md shrink-0 bg-surface-container-lowest p-space-sm rounded-lg shadow-sm">
                <div class="w-11 h-11 rounded-lg bg-primary-container text-on-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[24px]">account_balance</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="font-body-semibold text-body-semibold text-on-surface leading-snug">{{ $pengawasNama }}</span>
                        <span class="w-2 h-2 rounded-full bg-secondary-container shrink-0" title="Koneksi Sistem Akuntabel Aktif"></span>
                    </div>
                    <span class="font-caption text-caption text-on-surface-variant">Otoritas Pengawas Musdes • Realtime</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Supervisory Filter Toolbar -->
    <form method="GET" action="{{ route('dashboard-pemerintah-desa') }}" id="pemdes-filter-form" class="bg-surface-container-lowest rounded-xl p-space-md mb-space-lg shadow-sm flex flex-col md:flex-row items-stretch md:items-center justify-between gap-space-md">
        <div class="flex items-center flex-wrap gap-space-sm">
            <div class="flex items-center gap-2 bg-surface-container px-3 py-2 rounded-lg">
                <span class="material-symbols-outlined text-primary text-[18px]">calendar_today</span>
                <label class="font-caption text-caption text-on-surface-variant uppercase tracking-wider font-semibold" for="filter-period">Tahun Buku:</label>
                <select name="period" onchange="document.getElementById('pemdes-filter-form').submit()" class="bg-transparent font-title-md text-title-md text-on-surface outline-none cursor-pointer" id="filter-period">
                    @foreach($periodOptions as $periodKey => $periodLabel)
                        <option value="{{ $periodKey }}" {{ $selectedPeriod === $periodKey ? 'selected' : '' }}>{{ $periodLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 bg-surface-container px-3 py-2 rounded-lg">
                <span class="material-symbols-outlined text-primary text-[18px]">storefront</span>
                <label class="font-caption text-caption text-on-surface-variant uppercase tracking-wider font-semibold" for="filter-unit">Cakupan Unit:</label>
                <select name="unit" onchange="document.getElementById('pemdes-filter-form').submit()" class="bg-transparent font-title-md text-title-md text-on-surface outline-none cursor-pointer" id="filter-unit">
                    @foreach($unitOptions as $unitKey => $unitLabel)
                        <option value="{{ $unitKey }}" {{ $selectedUnit === $unitKey ? 'selected' : '' }}>{{ $unitLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Read-only Status Stamp -->
        <div class="flex items-center justify-end gap-2 text-on-surface-variant px-2">
            <span class="material-symbols-outlined text-secondary text-[18px]">fact_check</span>
            <span class="font-caption text-caption">{{ $statusKunciBuku }}</span>
        </div>
    </form>

    <!-- Key Financial Metrics (Grid of 4 analytical panels) -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-space-md mb-space-lg">
        <!-- Card 1: Total Pemasukan -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider">Total Omzet Pemasukan</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[18px]">payments</span>
                </div>
            </div>
            <div class="my-3">
                <div class="font-metric-lg text-metric-lg text-on-surface tracking-tight">Rp {{ number_format($metrics['pemasukan'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 mt-1">
                    <span class="inline-flex items-center text-secondary font-caption text-caption font-semibold">
                        <span class="material-symbols-outlined text-[16px]">trending_up</span> {{ $metrics['growth'] }}
                    </span>
                    <span class="font-caption text-caption text-on-surface-variant">vs bulan sebelumnya</span>
                </div>
            </div>
            <div class="pt-2 border-t-0 bg-surface-container-low/60 rounded px-2 py-1 flex items-center justify-between text-on-surface-variant font-caption text-caption">
                <span>Arus Kas Masuk Bruto</span>
                <span class="font-body-semibold text-primary">100% Realisasi</span>
            </div>
        </div>

        <!-- Card 2: Total Beban Operasional -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider">Total Beban Usaha BUMDes</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                </div>
            </div>
            <div class="my-3">
                <div class="font-metric-lg text-metric-lg text-on-surface tracking-tight">Rp {{ number_format($metrics['beban'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 mt-1">
                    <span class="inline-flex items-center text-secondary font-caption text-caption font-semibold">
                        <span class="material-symbols-outlined text-[16px]">check_circle</span> Rasio Sehat
                    </span>
                    <span class="font-caption text-caption text-on-surface-variant">{{ $metrics['rasio_beban'] }}</span>
                </div>
            </div>
            <div class="pt-2 bg-surface-container-low/60 rounded px-2 py-1 flex items-center justify-between text-on-surface-variant font-caption text-caption">
                <span>Efisiensi Anggaran</span>
                <span class="font-body-semibold text-secondary">{{ $metrics['efisiensi_pagu'] }}</span>
            </div>
        </div>

        <!-- Card 3: Surplus Laba Bersih BUMDes -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider">Laba Bersih BUMDes (Surplus)</span>
                <div class="w-8 h-8 rounded-lg bg-secondary-container/40 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[18px]">account_balance_wallet</span>
                </div>
            </div>
            <div class="my-3">
                <div class="font-metric-lg text-metric-lg text-primary tracking-tight">Rp {{ number_format($metrics['laba_bersih'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 mt-1">
                    <span class="inline-flex items-center text-secondary font-caption text-caption font-semibold">
                        <span class="material-symbols-outlined text-[16px]">arrow_upward</span> {{ $metrics['marjin'] }}
                    </span>
                    <span class="font-caption text-caption text-on-surface-variant">Surplus Operasional</span>
                </div>
            </div>
            <div class="pt-2 bg-surface-container-low/60 rounded px-2 py-1 flex items-center justify-between text-on-surface-variant font-caption text-caption">
                <span>Kerapian Bukti Kas</span>
                <span class="font-body-semibold text-primary">{{ $metrics['jumlah_transaksi'] }} Transaksi Sah</span>
            </div>
        </div>

        <!-- Card 4: HIGHLIGHT - Alokasi Dividen PADes -->
        <div class="bg-gradient-to-br from-tertiary-container to-primary text-on-primary rounded-xl p-space-lg shadow-md flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-4 -bottom-4 w-28 h-28 bg-tertiary-fixed-dim/10 rounded-full blur-xl pointer-events-none"></div>
            <div class="flex items-start justify-between relative z-10">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-tertiary-fixed text-[20px]" style="font-variation-settings: 'FILL' 1;">stars</span>
                    <span class="font-caption text-caption text-tertiary-fixed uppercase tracking-wider font-semibold">Proyeksi PADes (40%)</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-caption text-caption font-bold">Kas Desa</span>
            </div>
            <div class="my-3 relative z-10">
                <div class="font-metric-lg text-metric-lg text-tertiary-fixed tracking-tight">Rp {{ number_format($dividen['pades'], 0, ',', '.') }}</div>
                <p class="font-caption text-caption text-on-primary-container mt-1">
                    Kontribusi tunai langsung ke rekening Kas Desa (KASDES) Sukamaju
                </p>
            </div>
            <div class="pt-2 border-t-0 bg-primary/40 rounded px-2 py-1.5 flex items-center justify-between text-tertiary-fixed font-caption text-caption relative z-10">
                <span>Bahan Pertanggungjawaban:</span>
                <span class="font-body-semibold underline">Musdes T.A. 2024</span>
            </div>
        </div>
    </div>

    <!-- Accountability Transparency Banner -->
    <div class="bg-surface-container rounded-xl p-space-md mb-space-lg flex flex-col sm:flex-row items-start sm:items-center justify-between gap-space-md">
        <div class="flex items-start gap-space-sm">
            <div class="w-9 h-9 rounded-lg bg-surface-container-lowest flex items-center justify-center shrink-0 text-primary">
                <span class="material-symbols-outlined text-[20px]">format_image_left</span>
            </div>
            <div class="flex flex-col">
                <span class="font-title-md text-title-md text-on-surface">Prinsip Akuntabilitas &amp; Keterbukaan Musyawarah Desa</span>
                <p class="font-caption text-caption text-on-surface-variant">
                    Data ini ditransmisikan secara langsung tanpa rekayasa dari modul kasir, transaksi tagihan air PAM, dan unit usaha resmi. Pemerintah Desa berkedudukan sebagai pembina pengawas tanpa hak memodifikasi transaksi.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
            <span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
            <span class="font-caption text-caption text-secondary font-semibold">Integritas Data Terjamin</span>
        </div>
    </div>

    <!-- Analytical & Musdes Visualizations: 2 Columns Bento Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg mb-space-lg">
        <!-- Visual 1: Tren Finansial BUMDes (7 Cols) -->
        <div class="lg:col-span-7 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-space-md">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Tren Realisasi Keuangan Desa (Semester II)</h2>
                    <p class="font-caption text-caption text-on-surface-variant">Perbandingan Pendapatan, Belanja, dan Laba Bersih untuk Sidang Musdes</p>
                </div>
                <div class="flex items-center gap-3 font-caption text-caption">
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-primary"></span> Pendapatan</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-tertiary-fixed-dim"></span> Beban</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded-sm bg-secondary"></span> Surplus Bersih</span>
                </div>
            </div>

            <!-- Rich Visual SVG Chart -->
            <div class="w-full h-64 relative flex items-end">
                <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 540 220">
                    <!-- Grid lines -->
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="4 4" stroke-width="1" x1="0" x2="540" y1="40" y2="40"></line>
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="4 4" stroke-width="1" x1="0" x2="540" y1="90" y2="90"></line>
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="4 4" stroke-width="1" x1="0" x2="540" y1="140" y2="140"></line>
                    <line class="text-surface-container-highest" stroke="currentColor" stroke-width="1" x1="0" x2="540" y1="190" y2="190"></line>

                    <!-- Group May -->
                    <g transform="translate(30, 0)">
                        <rect class="fill-primary/80" height="105" rx="3" width="22" x="0" y="85"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="45" rx="3" width="22" x="25" y="145"></rect>
                        <rect class="fill-secondary" height="60" rx="3" width="22" x="50" y="130"></rect>
                        <text class="font-caption text-[11px] fill-on-surface-variant" text-anchor="middle" x="36" y="210">Mei</text>
                    </g>

                    <!-- Group Jun -->
                    <g transform="translate(135, 0)">
                        <rect class="fill-primary/80" height="120" rx="3" width="22" x="0" y="70"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="50" rx="3" width="22" x="25" y="140"></rect>
                        <rect class="fill-secondary" height="70" rx="3" width="22" x="50" y="120"></rect>
                        <text class="font-caption text-[11px] fill-on-surface-variant" text-anchor="middle" x="36" y="210">Jun</text>
                    </g>

                    <!-- Group Jul -->
                    <g transform="translate(240, 0)">
                        <rect class="fill-primary/80" height="130" rx="3" width="22" x="0" y="60"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="55" rx="3" width="22" x="25" y="135"></rect>
                        <rect class="fill-secondary" height="75" rx="3" width="22" x="50" y="115"></rect>
                        <text class="font-caption text-[11px] fill-on-surface-variant" text-anchor="middle" x="36" y="210">Jul</text>
                    </g>

                    <!-- Group Aug -->
                    <g transform="translate(345, 0)">
                        <rect class="fill-primary/80" height="140" rx="3" width="22" x="0" y="50"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="60" rx="3" width="22" x="25" y="130"></rect>
                        <rect class="fill-secondary" height="80" rx="3" width="22" x="50" y="110"></rect>
                        <text class="font-caption text-[11px] fill-on-surface-variant" text-anchor="middle" x="36" y="210">Agt</text>
                    </g>

                    <!-- Group Okt (Current) -->
                    <g transform="translate(450, 0)">
                        <rect class="fill-primary" height="155" rx="3" width="22" x="0" y="35"></rect>
                        <rect class="fill-tertiary-fixed-dim" height="65" rx="3" width="22" x="25" y="125"></rect>
                        <rect class="fill-secondary" height="90" rx="3" width="22" x="50" y="100"></rect>
                        <text class="font-caption text-[11px] fill-primary font-bold" text-anchor="middle" x="36" y="210">Okt</text>
                    </g>
                </svg>
            </div>

            <div class="mt-space-md pt-space-sm border-t-0 bg-surface-container-low rounded-lg p-space-sm flex flex-col sm:flex-row items-center justify-between text-on-surface-variant font-caption text-caption gap-2">
                <span class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-primary">insights</span>
                    Surplus bulanan konsisten di atas 60%, memberikan kontribusi stabil bagi kas APBDes.
                </span>
                <span class="font-body-semibold text-primary">Pertumbuhan Rata-rata: +11,4%/bln</span>
            </div>
        </div>

        <!-- Visual 2: Alokasi Dividen Musdes & Dana Cadangan (5 Cols) -->
        <div class="lg:col-span-5 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface">Skema Dividen &amp; Manfaat Desa</h2>
                    <span class="font-caption text-caption px-2 py-0.5 rounded bg-secondary-container text-on-secondary-container font-semibold">SK AD/ART No. 04</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mb-space-md">Pembagian Laba Bersih Rp {{ number_format($metrics['laba_bersih'], 0, ',', '.') }} untuk Kepentingan Masyarakat</p>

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
                            <span class="font-caption text-[11px] text-on-surface-variant">PADes Murni</span>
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

            <div class="mt-3 p-space-sm bg-surface-container-high/50 rounded-lg flex items-center gap-2">
                <span class="material-symbols-outlined text-secondary text-[20px]">groups</span>
                <p class="font-caption text-caption text-on-surface-variant leading-tight">
                    Alokasi 10% Dana Sosial dialokasikan untuk santunan anak yatim dan bantuan modal UMKM rentan di RT 01 - RT 06 Sukamaju.
                </p>
            </div>
        </div>
    </div>

    <!-- Performance Cards per Unit Usaha (4 Columns) -->
    <div class="flex flex-col mb-space-lg">
        <div class="flex items-center justify-between mb-space-md">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Evaluasi Performa 4 Unit Usaha BUMDes</h2>
                <p class="font-caption text-caption text-on-surface-variant">Kontribusi riil sektor usaha terhadap ketahanan ekonomi dan layanan dasar warga desa</p>
            </div>
            <span class="font-caption text-caption text-on-surface-variant bg-surface-container px-3 py-1 rounded-full">
                Data Tersinkronisasi Otomatis
            </span>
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

    <!-- Supervisory Quick Actions: Dedicated for Village Government (Strictly Read & Export Only) -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md pb-space-md border-b border-surface-container mb-space-md">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Akses Cepat Pengawasan Pemerintah Desa</h2>
                <p class="font-caption text-caption text-on-surface-variant">Dokumen resmi dan laporan audit berkala untuk materi musyawarah desa tahunan</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded bg-surface-container text-on-surface-variant font-caption text-caption">
                    Hak Akses Terverifikasi: Baca &amp; Ekspor Dokumen Sah
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
            <!-- Quick Action 1: Laporan Laba Rugi Resmi -->
            <a class="group p-space-md rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-start gap-space-md" href="{{ route('laporan-laba-rugi') }}">
                <div class="w-10 h-10 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[20px]">query_stats</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="font-title-md text-title-md text-on-surface group-hover:text-primary transition-colors flex items-center gap-1">
                        Buka Laporan Laba Rugi
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </span>
                    <p class="font-caption text-caption text-on-surface-variant mt-0.5 line-clamp-2">
                        Telaah rincian pendapatan operasional, pos beban belanja, serta kalkulasi marjin kotor per unit.
                    </p>
                </div>
            </a>

            <!-- Quick Action 2: Rekap Bulanan Transaksi -->
            <a class="group p-space-md rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-start gap-space-md" href="{{ route('transaksi-keuangan.index') }}">
                <div class="w-10 h-10 rounded-lg bg-secondary text-on-secondary flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="font-title-md text-title-md text-on-surface group-hover:text-primary transition-colors flex items-center gap-1">
                        Laporan Transaksi Rinci
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </span>
                    <p class="font-caption text-caption text-on-surface-variant mt-0.5 line-clamp-2">
                        Pantau arus kas per transaksi ({{ $metrics['jumlah_transaksi'] }} pencatatan) lengkap dengan nomor bukti kwitansi sah.
                    </p>
                </div>
            </a>

            <!-- Quick Action 3: Ekspor Berkas Sidang Musdes -->
            <div class="p-space-md rounded-xl bg-surface-container-low flex items-start gap-space-md">
                <div class="w-10 h-10 rounded-lg bg-tertiary-container text-on-tertiary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">download_for_offline</span>
                </div>
                <div class="flex flex-col min-w-0 w-full">
                    <span class="font-title-md text-title-md text-on-surface">Unduh Berkas Musdes</span>
                    <p class="font-caption text-caption text-on-surface-variant mt-0.5 mb-2">
                        Paket cetak bundel pertanggungjawaban APBDes untuk Kepala Desa &amp; BPD:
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

@push('scripts')
<script>
    document.getElementById('filter-period')?.addEventListener('change', function(e) {
        console.log('Periode pengawasan diubah:', e.target.value);
    });
    document.getElementById('filter-unit')?.addEventListener('change', function(e) {
        console.log('Unit usaha pengawasan diubah:', e.target.value);
    });
</script>
@endpush
