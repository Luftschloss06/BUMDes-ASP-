@extends('layouts.app-akun')

@section('title', 'Dashboard Pengelola')

@section('content')
<div class="flex flex-col w-full space-y-gutter-desktop">
    <!-- TOP WELCOME BANNER WITH METRICS STRIP -->
    <div class="relative overflow-hidden rounded-xl bg-primary-container text-on-primary p-space-lg shadow-sm">
        <!-- Subtle Ambient Graphic Underlay -->
        <div class="absolute -right-16 -top-20 w-80 h-80 rounded-full bg-primary/40 blur-3xl pointer-events-none"></div>
        <div class="absolute right-40 -bottom-20 w-64 h-64 rounded-full bg-secondary-container/10 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
            <!-- Title & Greeting Info -->
            <div class="flex flex-col space-y-1.5 max-w-2xl">
                <div class="flex items-center gap-space-sm flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-container/20 text-secondary-fixed text-caption font-caption tracking-wider uppercase">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary-container animate-pulse"></span>
                        Mode Manajerial Operasional
                    </span>
                    <span class="text-caption font-caption text-on-primary-container">|</span>
                    <span class="text-caption font-caption text-on-primary-container flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px]">calendar_today</span>
                        {{ $tanggalHeader }}
                    </span>
                </div>
                <h1 class="text-headline-lg font-headline-lg text-on-primary tracking-tight">
                    Selamat Datang Kembali, {{ auth()->user()->name ?? 'Bpk. Hartono' }}!
                </h1>
                <p class="text-body-md font-body-md text-on-primary-container">
                    Ringkasan eksekusi kas harian dan kesehatan finansial konsolidasi BUMDes Tirta Mandiri Sejahtera. Seluruh buku jurnal siap verifikasi.
                </p>
            </div>

            <!-- Sync Status Pill & Operational Unit Count Badges -->
            <div class="flex flex-wrap lg:flex-col items-start lg:items-end gap-2.5 shrink-0">
                <div class="flex items-center gap-2 bg-primary/60 px-3.5 py-1.5 rounded-lg border-0 shadow-sm">
                    <span class="material-symbols-outlined text-secondary-fixed text-[18px]">verified_user</span>
                    <div class="flex flex-col text-left">
                        <span class="text-label-sm font-label-sm text-on-primary">100% Sinkron SAK-ETAP</span>
                        <span class="text-caption font-caption text-on-primary-container leading-none">Latensi &lt; 0.8s • Cloud Terenkripsi</span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-lowest/15 text-on-primary text-caption font-caption">
                        <span class="w-2 h-2 rounded-full bg-[#3D8057]"></span>
                        {{ $unitAktifCount }} Unit Beroperasi
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-lowest/10 text-on-primary-container text-caption font-caption">
                        <span class="w-2 h-2 rounded-full bg-[#C79B58]"></span>
                        {{ $unitTangguhCount }} Penangguhan
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- ACTION & CONTROL ROW: QUICK ACCESS TOOLBAR + LIVE FILTERS -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-space-md items-center">
        <!-- Action Toolbar (Left 7 cols on XL) -->
        <div class="xl:col-span-7 flex flex-wrap items-center gap-2">
            <!-- Primary Action -->
            <a href="{{ route('transaksi-keuangan.create') }}" class="inline-flex items-center gap-2 px-space-md h-11 rounded-lg bg-primary hover:bg-[#26392E] text-on-primary font-body-semibold text-body-semibold transition-all shadow-sm active:scale-95">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>+ Tambah Transaksi Kas</span>
            </a>

            <!-- Secondary Quick Actions -->
            <a href="{{ route('transaksi-keuangan.index') }}" class="inline-flex items-center gap-1.5 px-3.5 h-11 rounded-lg bg-surface-container-lowest hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold shadow-sm transition-colors">
                <span class="material-symbols-outlined text-[18px] text-secondary">receipt_long</span>
                <span>Daftar Transaksi ({{ $summary['volume_transaksi'] }})</span>
            </a>
            <a href="{{ route('transaksi-keuangan.index') }}" class="inline-flex items-center gap-1.5 px-3.5 h-11 rounded-lg bg-surface-container-lowest hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold shadow-sm transition-colors">
                <span class="material-symbols-outlined text-[18px] text-secondary">query_stats</span>
                <span>Laba Rugi</span>
            </a>
            <a href="{{ route('transaksi-keuangan.index') }}" class="inline-flex items-center gap-1.5 px-3.5 h-11 rounded-lg bg-surface-container-lowest hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold shadow-sm transition-colors">
                <span class="material-symbols-outlined text-[18px] text-secondary">history_edu</span>
                <span>Audit Log</span>
            </a>
            <a href="{{ route('unit-usaha.index') }}" class="inline-flex items-center gap-1.5 px-3.5 h-11 rounded-lg bg-secondary-container/60 hover:bg-secondary-container text-on-secondary-container font-body-semibold text-body-semibold shadow-sm transition-colors">
                <span class="material-symbols-outlined text-[18px]">speed</span>
                <span>Catat Meter Air</span>
            </a>
            <a href="{{ route('daftar-akun.index') }}" class="inline-flex items-center gap-1.5 px-3.5 h-11 rounded-lg bg-surface-container-lowest hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold shadow-sm transition-colors">
                <span class="material-symbols-outlined text-[18px] text-secondary">account_tree</span>
                <span>Daftar Akun Desa</span>
            </a>
        </div>

        <!-- Interactive Filter Group (Right 5 cols on XL) -->
        <form method="GET" action="{{ route('dashboard.pengelola') }}" id="dashboard-filter-form" class="xl:col-span-5 flex flex-wrap items-center justify-start xl:justify-end gap-2.5">
            <input type="hidden" name="scope" id="scope-input" value="{{ $selectedScope }}">

            <!-- Unit Usaha Dropdown -->
            <div class="relative min-w-[190px]">
                <select name="unit" onchange="document.getElementById('dashboard-filter-form').submit()" class="w-full h-11 appearance-none bg-surface-container-lowest text-on-surface text-body-md font-body-md pl-3.5 pr-9 rounded-lg shadow-sm focus:outline-none cursor-pointer">
                    @foreach($units as $key => $label)
                        <option value="{{ $key }}" {{ $selectedUnit === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="material-symbols-outlined absolute right-2.5 top-3 pointer-events-none text-outline text-[20px]">expand_more</span>
            </div>

            <!-- Time Scope Selector Tabs -->
            <div class="inline-flex p-1 bg-surface-container-high rounded-lg shadow-inner">
                <button
                    type="button"
                    onclick="selectScope('harian')"
                    class="px-3 py-1.5 text-caption font-body-semibold rounded-md transition-colors {{ $selectedScope === 'harian' ? 'bg-surface-container-lowest text-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface' }}"
                >
                    Harian
                </button>
                <button
                    type="button"
                    onclick="selectScope('okt_2024')"
                    class="px-3 py-1.5 text-caption font-body-semibold rounded-md transition-colors {{ $selectedScope === 'okt_2024' ? 'bg-surface-container-lowest text-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface' }}"
                >
                    Okt 2024
                </button>
                <button
                    type="button"
                    onclick="toggleCustomRange()"
                    class="px-2.5 py-1.5 text-caption font-body-semibold rounded-md transition-colors flex items-center gap-1 {{ $selectedScope === 'kustom' ? 'bg-surface-container-lowest text-primary shadow-sm' : 'text-on-surface-variant hover:text-on-surface' }}"
                >
                    <span class="material-symbols-outlined text-[15px]">date_range</span>
                    Kustom
                </button>
            </div>

            <!-- Optional Custom Date Bar -->
            <div id="custom-date-box" class="{{ $selectedScope === 'kustom' ? 'flex' : 'hidden' }} w-full xl:w-auto items-center gap-2 bg-surface-container-lowest p-1.5 rounded-lg shadow-sm">
                <input type="date" name="start_date" value="{{ $startDate }}" class="text-caption bg-surface-container-low rounded px-2 py-1 text-on-surface focus:outline-none">
                <span class="text-caption text-outline">s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}" class="text-caption bg-surface-container-low rounded px-2 py-1 text-on-surface focus:outline-none">
                <button type="submit" class="px-2.5 py-1 bg-primary text-on-primary text-caption font-body-semibold rounded hover:bg-primary-container">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    <!-- FINANCIAL OVERVIEW CARDS (UC15 & UC09 SYNC) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter">
        <!-- Card 1: Pemasukan Konsolidasi -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-title-md font-title-md text-on-surface-variant">Pemasukan Kas</span>
                <div class="w-9 h-9 rounded-lg bg-[#3D8057]/10 flex items-center justify-center text-[#3D8057]">
                    <span class="material-symbols-outlined text-[20px]">trending_up</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-metric-lg font-metric-lg text-on-surface tracking-tight">Rp {{ number_format($summary['pemasukan'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 pt-1">
                    <span class="inline-flex items-center text-label-sm font-label-sm text-[#3D8057] bg-[#3D8057]/10 px-2 py-0.5 rounded-full">
                        <span class="material-symbols-outlined text-[14px] mr-0.5">arrow_upward</span>{{ $summary['growth_pemasukan'] }}
                    </span>
                    <span class="text-caption font-caption text-outline">vs September 2024</span>
                </div>
            </div>
            <div class="mt-4 pt-3 flex items-center justify-between text-caption font-caption text-on-surface-variant bg-surface-container-low px-2.5 py-1.5 rounded-lg">
                <span>Kontributor Utama</span>
                <span class="font-body-semibold text-primary">{{ $summary['kontributor_utama'] }}</span>
            </div>
        </div>

        <!-- Card 2: Beban & Pengeluaran -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-title-md font-title-md text-on-surface-variant">Pengeluaran &amp; Beban</span>
                <div class="w-9 h-9 rounded-lg bg-tertiary-container/15 flex items-center justify-center text-tertiary-container">
                    <span class="material-symbols-outlined text-[20px]">trending_down</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-metric-lg font-metric-lg text-on-surface tracking-tight">Rp {{ number_format($summary['pengeluaran'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 pt-1">
                    <span class="inline-flex items-center text-label-sm font-label-sm text-tertiary-container bg-tertiary-container/10 px-2 py-0.5 rounded-full">
                        Rasio Beban {{ $summary['rasio_beban'] }}
                    </span>
                    <span class="text-caption font-caption text-outline">Target Aman ≤ 45%</span>
                </div>
            </div>
            <div class="mt-4 pt-3 flex items-center justify-between text-caption font-caption text-on-surface-variant bg-surface-container-low px-2.5 py-1.5 rounded-lg">
                <span>Beban Terbesar</span>
                <span class="font-body-semibold text-tertiary">{{ $summary['beban_terbesar'] }}</span>
            </div>
        </div>

        <!-- Card 3: Laba Bersih Operasional -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-title-md font-title-md text-on-surface-variant">Laba Bersih Berjalan</span>
                <div class="w-9 h-9 rounded-lg bg-secondary-container flex items-center justify-center text-on-secondary-container">
                    <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-metric-lg font-metric-lg text-primary tracking-tight">Rp {{ number_format($summary['laba_bersih'], 0, ',', '.') }}</div>
                <div class="flex items-center gap-1.5 pt-1">
                    <span class="inline-flex items-center text-label-sm font-label-sm text-[#3D8057] bg-[#3D8057]/10 px-2 py-0.5 rounded-full">
                        <span class="material-symbols-outlined text-[14px] mr-0.5">check_circle</span>Surplus Kas Aman
                    </span>
                    <span class="text-caption font-caption text-outline">Margin {{ $summary['margin_bersih'] }}</span>
                </div>
            </div>
            <div class="mt-4 pt-3 flex items-center justify-between text-caption font-caption text-on-surface-variant bg-surface-container-low px-2.5 py-1.5 rounded-lg">
                <span>Alokasi PADes (40%)</span>
                <span class="font-body-semibold text-primary">Rp {{ number_format($summary['alokasi_pades'], 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Card 4: Volume & Integritas Entri -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between hover:shadow-md transition-shadow relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-title-md font-title-md text-on-surface-variant">Volume Transaksi</span>
                <div class="w-9 h-9 rounded-lg bg-primary-fixed flex items-center justify-center text-on-primary-fixed">
                    <span class="material-symbols-outlined text-[20px]">fact_check</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-metric-lg font-metric-lg text-on-surface tracking-tight">{{ $summary['volume_transaksi'] }} <span class="text-body-md font-body-md text-on-surface-variant">Entri Buku</span></div>
                <div class="flex items-center gap-1.5 pt-1">
                    <span class="inline-flex items-center text-label-sm font-label-sm text-[#A37835] bg-[#C79B58]/15 px-2 py-0.5 rounded-full">
                        {{ $summary['void_terkoreksi'] }} Void Terkoreksi
                    </span>
                    <span class="text-caption font-caption text-outline">Semua Berbuku</span>
                </div>
            </div>
            <div class="mt-4 pt-3 flex items-center justify-between text-caption font-caption text-on-surface-variant bg-surface-container-low px-2.5 py-1.5 rounded-lg">
                <span>Tingkat Kepatuhan</span>
                <span class="font-body-semibold text-[#3D8057]">100% Akurat</span>
            </div>
        </div>
    </div>

    <!-- VISUAL CHARTS & UNIT PERFORMANCE BENTO SECTION -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop">
        <!-- LEFT 7 COLS: LINE & BAR COMPOSITE SVG CHART (MEI - OKTOBER 2024) -->
        <div class="lg:col-span-7 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-headline-sm font-headline-sm text-on-surface">Tren Keuangan Bulanan (2024)</h2>
                    <p class="text-caption font-caption text-outline">Komparasi Pemasukan, Beban Pengeluaran, dan Laba Bersih (Mei - Okt)</p>
                </div>
                <!-- Legend Strip -->
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-1.5 text-caption font-caption text-on-surface">
                        <span class="w-3 h-3 rounded-sm bg-[#344C3D]"></span>
                        <span>Pemasukan</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-caption font-caption text-on-surface">
                        <span class="w-3 h-3 rounded-sm bg-[#9B7653]"></span>
                        <span>Beban</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-caption font-caption text-on-surface">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#3D8057]"></span>
                        <span>Laba Bersih</span>
                    </div>
                </div>
            </div>

            <!-- High Clarity Scalable Inline SVG Chart -->
            <div class="w-full h-64 relative flex items-end">
                <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 650 240">
                    <!-- Background Grid lines -->
                    <line stroke="#E6F1E5" stroke-dasharray="3,3" stroke-width="1" x1="40" x2="630" y1="30" y2="30"></line>
                    <line stroke="#E6F1E5" stroke-dasharray="3,3" stroke-width="1" x1="40" x2="630" y1="80" y2="80"></line>
                    <line stroke="#E6F1E5" stroke-dasharray="3,3" stroke-width="1" x1="40" x2="630" y1="130" y2="130"></line>
                    <line stroke="#E6F1E5" stroke-dasharray="3,3" stroke-width="1" x1="40" x2="630" y1="180" y2="180"></line>
                    <line stroke="#DAE5DA" stroke-width="1.5" x1="40" x2="630" y1="210" y2="210"></line>

                    <!-- Y-Axis labels (Millions IDR) -->
                    <text fill="#737973" font-family="Inter" font-size="10" x="5" y="34">50M</text>
                    <text fill="#737973" font-family="Inter" font-size="10" x="5" y="84">35M</text>
                    <text fill="#737973" font-family="Inter" font-size="10" x="5" y="134">20M</text>
                    <text fill="#737973" font-family="Inter" font-size="10" x="5" y="184">10M</text>
                    <text fill="#737973" font-family="Inter" font-size="10" x="15" y="214">0</text>

                    <!-- Mei: In 34M, Out 12M, Profit 22M -->
                    <rect fill="#344C3D" height="122" rx="3" width="16" x="80" y="88"></rect>
                    <rect fill="#9B7653" height="50" rx="3" width="16" x="100" y="160"></rect>
                    <text fill="#424843" font-family="Inter" font-size="11" text-anchor="middle" x="94" y="228">Mei</text>

                    <!-- Juni: In 38M, Out 14M, Profit 24M -->
                    <rect fill="#344C3D" height="136" rx="3" width="16" x="175" y="74"></rect>
                    <rect fill="#9B7653" height="58" rx="3" width="16" x="195" y="152"></rect>
                    <text fill="#424843" font-family="Inter" font-size="11" text-anchor="middle" x="189" y="228">Jun</text>

                    <!-- Juli: In 41M, Out 15M, Profit 26M -->
                    <rect fill="#344C3D" height="148" rx="3" width="16" x="270" y="62"></rect>
                    <rect fill="#9B7653" height="62" rx="3" width="16" x="290" y="148"></rect>
                    <text fill="#424843" font-family="Inter" font-size="11" text-anchor="middle" x="284" y="228">Jul</text>

                    <!-- Agustus: In 45M, Out 17M, Profit 28M -->
                    <rect fill="#344C3D" height="160" rx="3" width="16" x="365" y="50"></rect>
                    <rect fill="#9B7653" height="70" rx="3" width="16" x="385" y="140"></rect>
                    <text fill="#424843" font-family="Inter" font-size="11" text-anchor="middle" x="379" y="228">Agu</text>

                    <!-- September: In 43.3M, Out 15.1M, Profit 28.2M -->
                    <rect fill="#344C3D" height="155" rx="3" width="16" x="460" y="55"></rect>
                    <rect fill="#9B7653" height="63" rx="3" width="16" x="480" y="147"></rect>
                    <text fill="#424843" font-family="Inter" font-size="11" text-anchor="middle" x="474" y="228">Sep</text>

                    <!-- Oktober (Current): In 48.65M, Out 16.32M, Profit 32.33M -->
                    <rect fill="#1E3527" height="172" rx="3" width="16" x="555" y="38"></rect>
                    <rect fill="#9B7653" height="68" rx="3" width="16" x="575" y="142"></rect>
                    <text fill="#141E17" font-family="Inter" font-size="11" font-weight="600" text-anchor="middle" x="569" y="228">Okt</text>

                    <!-- Laba Bersih Polyline overlay connecting the points -->
                    <polyline fill="none" points="98,130 193,122 288,115 383,108 478,107 573,92" stroke="#3D8057" stroke-linecap="round" stroke-linejoin="round" stroke-width="3"></polyline>

                    <!-- Dots for Laba points -->
                    <circle cx="98" cy="130" fill="#FAF8F2" r="4.5" stroke="#3D8057" stroke-width="2.5"></circle>
                    <circle cx="193" cy="122" fill="#FAF8F2" r="4.5" stroke="#3D8057" stroke-width="2.5"></circle>
                    <circle cx="288" cy="115" fill="#FAF8F2" r="4.5" stroke="#3D8057" stroke-width="2.5"></circle>
                    <circle cx="383" cy="108" fill="#FAF8F2" r="4.5" stroke="#3D8057" stroke-width="2.5"></circle>
                    <circle cx="478" cy="107" fill="#FAF8F2" r="4.5" stroke="#3D8057" stroke-width="2.5"></circle>
                    <circle cx="573" cy="92" fill="#3D8057" r="5.5" stroke="#FAF8F2" stroke-width="2"></circle>
                </svg>
            </div>

            <div class="mt-3 pt-3 border-t-0 bg-surface-container-low/70 px-space-md py-2.5 rounded-lg flex items-center justify-between text-caption font-caption text-on-surface-variant">
                <span class="flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-primary">insights</span>
                    Margin keuntungan bersih bulan Oktober tercatat rekor tertinggi di <strong>66.5%</strong>.
                </span>
                <a href="{{ route('transaksi-keuangan.index') }}" class="text-primary hover:underline font-body-semibold inline-flex items-center gap-0.5">
                    Lihat Analisis Detail →
                </a>
            </div>
        </div>

        <!-- RIGHT 5 COLS: RINGKASAN PERFORMA 4 UNIT USAHA AKTIF -->
        <div class="lg:col-span-5 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-headline-sm font-headline-sm text-on-surface">Performa Unit Usaha</h2>
                    <p class="text-caption font-caption text-outline">Realisasi perputaran kas bulan Oktober 2024</p>
                </div>
                <span class="material-symbols-outlined text-outline text-[22px]">storefront</span>
            </div>

            <div class="space-y-3">
                @foreach($unitPerformances as $unitItem)
                    <a href="{{ route('dashboard.pengelola', ['unit' => $unitItem['key'], 'scope' => $selectedScope]) }}" class="block p-3 rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors {{ $selectedUnit === $unitItem['key'] ? 'ring-1 ring-primary' : '' }}">
                        <div class="flex items-center justify-between mb-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full {{ $unitItem['dot_color'] }}"></span>
                                <span class="text-body-semibold font-body-semibold text-on-surface">{{ $unitItem['nama'] }}</span>
                            </div>
                            <span class="text-label-sm font-label-sm {{ $unitItem['badge_class'] }} px-2 py-0.5 rounded-full">
                                {{ $unitItem['margin_label'] }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-caption font-caption text-on-surface-variant">
                            <div>Masuk: <span class="font-body-semibold text-on-surface">{{ $unitItem['masuk_label'] }}</span></div>
                            <div>Beban: <span class="font-body-semibold text-tertiary">{{ $unitItem['beban_label'] }}</span></div>
                            <div class="text-right">Laba: <span class="font-body-semibold {{ $unitItem['laba_class'] }}">{{ $unitItem['laba_label'] }}</span></div>
                        </div>
                        <div class="w-full bg-surface-container-highest h-1.5 rounded-full mt-2 overflow-hidden">
                            <div class="{{ $unitItem['bar_color'] }} h-full rounded-full" style="width: {{ $unitItem['progress'] }}%"></div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="pt-3 text-center">
                <a class="text-caption font-body-semibold text-primary hover:underline inline-flex items-center gap-1" href="{{ route('transaksi-keuangan.index') }}">
                    Buka Laporan Konsolidasi Unit Lengkap
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>

    <!-- AKTIVITAS TRANSAKSI TERBARU (LIVE FEED TABLE) -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-space-md">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-primary-container text-on-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">sync_alt</span>
                </div>
                <div>
                    <h2 class="text-headline-sm font-headline-sm text-on-surface">Entri Transaksi Terakhir</h2>
                    <p class="text-caption font-caption text-outline">{{ count($recentTransactions) }} Transaksi kas tervalidasi paling mutakhir oleh operator</p>
                </div>
            </div>
            <a class="inline-flex items-center gap-1 text-primary hover:text-primary-container font-body-semibold text-body-semibold transition-colors" href="{{ route('transaksi-keuangan.index') }}">
                <span>Lihat Semua {{ $summary['volume_transaksi'] }} Transaksi</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </a>
        </div>

        <!-- Data Table Container -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="tabel-transaksi-terakhir">
                <thead>
                    <tr class="bg-surface-container h-11 text-on-surface text-[12px] font-title-md uppercase tracking-wider">
                        <th class="px-space-md rounded-l-lg">No. TRX &amp; Bukti</th>
                        <th class="px-space-md">Waktu Transaksi</th>
                        <th class="px-space-md">Unit Usaha</th>
                        <th class="px-space-md">Tipe Aliran</th>
                        <th class="px-space-md">Nominal</th>
                        <th class="px-space-md">Petugas Input</th>
                        <th class="px-space-md text-center rounded-r-lg">Status Jurnal</th>
                    </tr>
                </thead>
                <tbody class="text-body-md font-body-md divide-y-0">
                    @forelse($recentTransactions as $index => $trx)
                        <tr class="h-14 hover:bg-surface transition-colors cursor-pointer searchable-trx-row {{ $index % 2 === 1 ? 'bg-surface-container-low/30' : '' }}">
                            <td class="px-space-md font-body-semibold text-primary">
                                {{ $trx['no_trx'] }}
                                <span class="block font-caption text-caption text-outline">{{ $trx['bukti'] }}</span>
                            </td>
                            <td class="px-space-md text-on-surface-variant">
                                {{ $trx['tanggal'] }}
                                <span class="block font-caption text-caption text-outline">{{ $trx['jam'] }}</span>
                            </td>
                            <td class="px-space-md text-on-surface font-body-semibold">
                                {{ $trx['unit_nama'] }}
                                <span class="block font-caption text-caption text-on-surface-variant">{{ $trx['keterangan'] }}</span>
                            </td>
                            <td class="px-space-md">
                                @if($trx['tipe'] === 'Masuk')
                                    <span class="inline-flex items-center gap-1 text-[#3D8057] text-label-sm font-label-sm bg-[#3D8057]/10 px-2 py-0.5 rounded-full">
                                        <span class="material-symbols-outlined text-[14px]">arrow_downward</span> Masuk
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-tertiary-container text-label-sm font-label-sm bg-tertiary-container/10 px-2 py-0.5 rounded-full">
                                        <span class="material-symbols-outlined text-[14px]">arrow_upward</span> Keluar
                                    </span>
                                @endif
                            </td>
                            <td class="px-space-md font-body-semibold {{ $trx['tipe'] === 'Masuk' ? 'text-on-surface' : 'text-tertiary' }}">
                                Rp {{ number_format($trx['nominal'], 0, ',', '.') }}
                            </td>
                            <td class="px-space-md">
                                <div class="flex items-center gap-1.5 text-on-surface">
                                    <span class="w-5 h-5 rounded-full {{ $trx['petugas_badge'] }} text-[10px] flex items-center justify-center font-bold">{{ $trx['petugas_inisial'] }}</span>
                                    <span>{{ $trx['petugas'] }}</span>
                                </div>
                            </td>
                            <td class="px-space-md text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#3D8057]/10 text-[#3D8057] text-caption font-body-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#3D8057]"></span>
                                    {{ $trx['status'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-space-md py-6 text-center text-caption text-outline">
                                Belum ada transaksi terbaru untuk unit usaha terpilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- OPERATIONAL INTEGRITY & SLA AUDIT NOTIFICATION STRIP -->
    <div class="rounded-xl bg-surface-container-high p-space-md shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3 text-on-surface">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-surface-container-lowest flex items-center justify-center text-primary shrink-0 shadow-sm">
                <span class="material-symbols-outlined text-[22px]">policy</span>
            </div>
            <div>
                <h4 class="text-body-semibold font-body-semibold text-on-surface">Integritas Standar Akuntansi Keuangan (SAK-ETAP &amp; Kemendesa)</h4>
                <p class="text-caption font-caption text-on-surface-variant">
                    Setiap mutasi kas yang diinput oleh Pengelola langsung membukukan jurnal ganda (Debit/Kredit) dan merefleksikan neraca secara instan.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 text-caption font-caption text-outline shrink-0">
            <span class="material-symbols-outlined text-[16px] text-secondary">timer</span>
            <span>Waktu respon buku besar &lt; 0.4 detik</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function selectScope(scope) {
        document.getElementById('scope-input').value = scope;
        document.getElementById('dashboard-filter-form').submit();
    }

    function toggleCustomRange() {
        document.getElementById('scope-input').value = 'kustom';
        const box = document.getElementById('custom-date-box');
        box.classList.toggle('hidden');
        box.classList.toggle('flex');
    }

    // Pencarian cepat transaksi pada tabel feed
    document.getElementById('global-trx-search')?.addEventListener('input', function (e) {
        const keyword = e.target.value.toLowerCase();
        document.querySelectorAll('#tabel-transaksi-terakhir tbody tr.searchable-trx-row').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
        });
    });
</script>
@endpush
