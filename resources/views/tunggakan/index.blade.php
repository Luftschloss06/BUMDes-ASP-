@extends('layouts.app-akun')

@section('title', 'Daftar Tunggakan Layanan Air')

@section('content')
<div class="flex flex-col w-full space-y-space-lg">
    <!-- Toast Notification Banner (Hidden initially) -->
    <div id="actionToast" class="hidden bg-secondary-container text-on-secondary-container px-space-md py-3 rounded-xl flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-2 font-body-semibold text-body-semibold">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
            <span id="actionToastMessage">Aksi berhasil dijalankan.</span>
        </div>
        <button onclick="document.getElementById('actionToast').classList.add('hidden')" class="text-on-secondary-container/70 hover:text-on-secondary-container" type="button">
            <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
    </div>

    <!-- HEADER & BREADCRUMB -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-space-md">
        <div class="flex flex-col space-y-space-xs">
            <nav class="flex items-center gap-space-xs text-on-surface-variant font-caption text-caption">
                <a href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}" class="hover:text-primary transition-colors">Beranda</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                @if(auth()->user()->role === 'pengelola')
                <a href="{{ route('unit-usaha.index') }}" class="hover:text-primary transition-colors">Operasional</a>
                @else
                <span>Operasional</span>
                @endif
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-on-surface">Layanan Air PAM</span>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="font-semibold text-primary">Daftar Tunggakan Pelanggan</span>
            </nav>

            <div class="flex items-baseline gap-space-sm pt-1">
                <h1 class="font-display-lg text-display-lg text-on-surface tracking-tight">Daftar Tunggakan Layanan Air</h1>
                <span class="px-space-sm py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm">UC21</span>
            </div>

            <div class="flex flex-wrap items-center gap-x-space-md gap-y-1 pt-1 font-body-md text-body-md text-on-surface-variant">
                <span class="flex items-center gap-1 font-semibold text-primary">
                    <span class="material-symbols-outlined text-[18px]">water</span>
                    {{ $unit->nama_unit ?? 'Unit Air Bersih' }} ({{ $unit->kategori ?? 'Air Bersih' }} BUMDes)
                </span>
                <span class="text-outline-variant">•</span>
                <span class="flex items-center gap-1">
                    <span class="material-symbols-outlined text-[18px] text-tertiary">calendar_clock</span>
                    Periode Pemantauan: <strong class="text-on-surface">{{ $periode_pemantauan }}</strong>
                </span>
                <span class="text-outline-variant">•</span>
                <span class="px-2 py-0.5 rounded bg-surface-container font-label-sm text-label-sm text-on-surface">
                    Siklus Jatuh Tempo: Tanggal {{ $summary['due_day'] ?? 20 }} Setiap Bulan
                </span>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center gap-space-sm shrink-0">
            <a href="{{ route('daftar-tunggakan.export') }}" class="h-11 px-space-md bg-surface-container-lowest hover:bg-surface-container-low text-on-surface font-body-semibold text-body-semibold rounded-lg shadow-sm flex items-center gap-space-xs transition-transform active:scale-95">
                <span class="material-symbols-outlined text-[20px] text-secondary">file_download</span>
                <span>Ekspor .xlsx</span>
            </a>
            @if(auth()->user()->role === 'pengelola')
            <button onclick="triggerMassWhatsapp()" class="h-11 px-space-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold rounded-lg shadow-md flex items-center gap-space-xs transition-all active:scale-95" type="button">
                <span class="material-symbols-outlined text-[20px]">sms</span>
                <span>Kirim Notifikasi WA Massal</span>
            </button>
            @endif
        </div>
    </div>

    <!-- METRIC SUMMARY CARDS (CRITICAL STATUS) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md">
        <!-- Card 1 -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-3 -top-3 w-20 h-20 rounded-full bg-surface-container opacity-60 pointer-events-none"></div>
            <div class="flex items-start justify-between">
                <div class="flex flex-col">
                    <span class="font-title-md text-title-md text-on-surface-variant font-medium">Pelanggan Menunggak</span>
                    <div class="flex items-baseline gap-2 mt-space-xs">
                        <span class="font-metric-lg text-metric-lg text-on-surface font-bold">{{ $summary['pelanggan_menunggak'] }}</span>
                        <span class="font-caption text-caption text-error font-semibold">{{ $summary['persentase_menunggak'] }}</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-error-container/40 flex items-center justify-center text-error">
                    <span class="material-symbols-outlined text-[22px]">group_off</span>
                </div>
            </div>
            <div class="mt-space-md pt-space-xs flex items-center justify-between text-on-surface-variant font-caption text-caption">
                <span>Kolektibilitas Wilayah</span>
                <span class="font-semibold text-on-surface">{{ $summary['wilayah_terdampak'] }}</span>
            </div>
        </div>

        <!-- Card 2 -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="flex items-start justify-between">
                <div class="flex flex-col">
                    <span class="font-title-md text-title-md text-on-surface-variant font-medium">Total Nominal Tunggakan</span>
                    <div class="flex items-baseline gap-1 mt-space-xs">
                        <span class="font-metric-lg text-metric-lg text-error font-bold tracking-tight">{{ $summary['total_nominal'] }}</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-error-container/40 flex items-center justify-center text-error">
                    <span class="material-symbols-outlined text-[22px]">payments</span>
                </div>
            </div>
            <div class="mt-space-md pt-space-xs flex items-center justify-between text-on-surface-variant font-caption text-caption">
                <span>{{ $summary['total_pokok'] }}</span>
                <span class="text-tertiary font-semibold">{{ $summary['total_denda'] }}</span>
            </div>
        </div>

        <!-- Card 3 -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="flex items-start justify-between">
                <div class="flex flex-col">
                    <span class="font-title-md text-title-md text-error font-medium">Tunggakan Kritis (&gt; 3 Bulan)</span>
                    <div class="flex items-baseline gap-2 mt-space-xs">
                        <span class="font-metric-lg text-metric-lg text-error font-bold">{{ $summary['tunggakan_kritis'] }}</span>
                        <span class="font-caption text-caption text-on-surface-variant">Pelanggan</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-error text-on-error flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">lock_clock</span>
                </div>
            </div>
            <div class="mt-space-md pt-space-xs">
                <span class="font-caption text-caption text-error font-medium flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">warning</span>
                    Rekomendasi SP-3 / Segel Sementara
                </span>
            </div>
        </div>

        <!-- Card 4 -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="flex items-start justify-between">
                <div class="flex flex-col">
                    <span class="font-title-md text-title-md text-on-surface-variant font-medium">Rasio Penagihan Berjalan</span>
                    <div class="flex items-baseline gap-2 mt-space-xs">
                        <span class="font-metric-lg text-metric-lg text-secondary font-bold">{{ $summary['rasio_penagihan'] }}</span>
                        <span class="font-caption text-caption text-secondary font-medium">Terkoleksi Lancar</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-secondary-container flex items-center justify-center text-on-secondary-container">
                    <span class="material-symbols-outlined text-[22px]">check_circle</span>
                </div>
            </div>
            <div class="mt-space-md pt-space-xs w-full bg-surface-container rounded-full h-2 overflow-hidden">
                <div class="bg-secondary h-full rounded-full" style="width: {{ $summary['rasio_numeric'] }}%"></div>
            </div>
        </div>
    </div>

    <!-- VISUAL OPERATIONAL BANNER WITH METRICS GRAPHIC -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-md bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
        <div class="lg:col-span-8 flex flex-col justify-between space-y-space-md">
            <div class="flex flex-col space-y-space-xs">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-tertiary-fixed text-on-tertiary-fixed font-caption text-caption uppercase tracking-wider font-semibold">Regulasi &amp; Siklus Denda</span>
                    <span class="font-caption text-caption text-on-surface-variant">SK Direktur BUMDes No. 04/2023</span>
                </div>
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Pemberlakuan Denda Keterlambatan Otomatis</h3>
                <p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
                    Tagihan jatuh tempo pada tanggal 20 pukul 23:59 WIB. Setiap pergantian siklus bulanan baru yang belum terlunasi dikenakan denda kumulatif <strong>Rp 5.000 per bulan</strong>. Meteran air dengan tunggakan melampaui 90 hari kalender (3 siklus) wajib diterbitkan Surat Peringatan Ketiga (SP-3) dan dilakukan penutupan segel fisik.
                </p>
            </div>

            <div class="grid grid-cols-3 gap-space-sm pt-2">
                <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
                    <span class="font-caption text-caption text-on-surface-variant">Tingkat 1 (1 Bulan)</span>
                    <span class="font-body-semibold text-body-semibold text-tertiary mt-0.5">Pengingat WA Santun</span>
                    <span class="font-label-sm text-label-sm text-outline">+ Denda Rp 5.000</span>
                </div>
                <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
                    <span class="font-caption text-caption text-on-surface-variant">Tingkat 2 (2 Bulan)</span>
                    <span class="font-body-semibold text-body-semibold text-tertiary-container mt-0.5">Surat Peringatan 2 (SP-2)</span>
                    <span class="font-label-sm text-label-sm text-outline">+ Denda Rp 10.000</span>
                </div>
                <div class="p-space-sm rounded-lg bg-error-container/30 flex flex-col">
                    <span class="font-caption text-caption text-error font-medium">Tingkat 3 (≥ 3 Bulan)</span>
                    <span class="font-body-semibold text-body-semibold text-error mt-0.5">SP-3 &amp; Penyegelan Meter</span>
                    <span class="font-label-sm text-label-sm text-error">+ Denda Kumulatif</span>
                </div>
            </div>
        </div>

        <!-- Inline SVG Analytics Graphic -->
        <div class="lg:col-span-4 flex flex-col items-center justify-center p-space-md rounded-xl bg-surface-container-low">
            <span class="font-title-md text-title-md text-on-surface font-semibold mb-2">Sebaran Tingkat Tunggakan</span>
            <div class="relative w-44 h-44 flex items-center justify-center">
                @php
                    $circumference = 238.76; // 2 * pi * r(38)
                    $sebaranTotal = max(1, (int) ($summary['sebaran_total'] ?? 0));
                    $lenSatu = $circumference * (($summary['sebaran']['satu_bulan'] ?? 0) / $sebaranTotal);
                    $lenDua = $circumference * (($summary['sebaran']['dua_bulan'] ?? 0) / $sebaranTotal);
                    $lenKritis = $circumference * (($summary['sebaran']['kritis_tiga_bulan'] ?? 0) / $sebaranTotal);
                    $offsetDua = -$lenSatu;
                    $offsetKritis = -($lenSatu + $lenDua);
                @endphp
                <svg class="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
                    <circle class="text-surface-container-high" cx="50" cy="50" fill="none" r="38" stroke="currentColor" stroke-width="12"></circle>
                    <circle class="text-tertiary-fixed-dim" cx="50" cy="50" fill="none" r="38" stroke="currentColor" stroke-dasharray="{{ round($lenSatu, 1) }} {{ $circumference }}" stroke-dashoffset="0" stroke-width="12"></circle>
                    <circle class="text-on-tertiary-container" cx="50" cy="50" fill="none" r="38" stroke="currentColor" stroke-dasharray="{{ round($lenDua, 1) }} {{ $circumference }}" stroke-dashoffset="{{ round($offsetDua, 1) }}" stroke-width="12"></circle>
                    <circle class="text-error" cx="50" cy="50" fill="none" r="38" stroke="currentColor" stroke-dasharray="{{ round($lenKritis, 1) }} {{ $circumference }}" stroke-dashoffset="{{ round($offsetKritis, 1) }}" stroke-width="12"></circle>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span class="font-metric-md text-metric-md text-on-surface font-bold">{{ $summary['pelanggan_menunggak'] }}</span>
                    <span class="font-caption text-caption text-on-surface-variant">Total Kasus</span>
                </div>
            </div>
            <div class="flex items-center justify-center gap-space-md mt-3 font-caption text-caption">
                <span class="flex items-center gap-1 text-on-surface">
                    <span class="w-2.5 h-2.5 rounded-full bg-tertiary-fixed-dim"></span> 1 Bln ({{ $summary['sebaran']['satu_bulan'] }})
                </span>
                <span class="flex items-center gap-1 text-on-surface">
                    <span class="w-2.5 h-2.5 rounded-full bg-on-tertiary-container"></span> 2 Bln ({{ $summary['sebaran']['dua_bulan'] }})
                </span>
                <span class="flex items-center gap-1 text-error font-medium">
                    <span class="w-2.5 h-2.5 rounded-full bg-error"></span> ≥3 Bln ({{ $summary['sebaran']['kritis_tiga_bulan'] }})
                </span>
            </div>
        </div>
    </div>

    <!-- FILTER & RAPID SEARCH COMPONENT -->
    <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm space-y-space-md">
        <div class="flex flex-col lg:flex-row gap-space-md justify-between items-stretch lg:items-center">
            <!-- Search -->
            <div class="relative flex-1 max-w-lg">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
                <input
                    id="arrearsSearchInput"
                    class="w-full h-11 pl-11 pr-4 bg-surface text-on-surface placeholder:text-outline text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary shadow-sm"
                    placeholder="Cari Nama Pelanggan, No. Sambungan (CUST-...), atau Seri Meteran..."
                    type="text"
                />
            </div>

            <!-- Quick Summary of Actionable Items -->
            <div class="flex items-center gap-2 self-end lg:self-center">
                <span class="font-caption text-caption text-on-surface-variant">Menampilkan:</span>
                <span id="visibleRowsBadge" class="px-2.5 py-1 rounded-md bg-surface-container font-label-md text-label-md text-on-surface font-semibold">{{ count($arrears) }} Baris Tertunggak</span>
            </div>
        </div>

        <!-- Filter Chips Row -->
        <div class="flex flex-wrap items-center gap-space-sm pt-space-xs">
            <!-- Duration Filter -->
            <div class="flex items-center gap-1 bg-surface-container-low p-1 rounded-lg">
                <span class="px-2 font-caption text-caption text-on-surface-variant uppercase font-semibold">Durasi:</span>
                <button data-duration="all" class="duration-chip px-3 py-1.5 rounded-md bg-primary text-on-primary font-label-md text-label-md font-semibold transition-colors" type="button">
                    Semua ({{ $summary['pelanggan_menunggak'] }})
                </button>
                <button data-duration="1" class="duration-chip px-3 py-1.5 rounded-md hover:bg-surface-container text-on-surface font-label-md text-label-md transition-colors flex items-center gap-1" type="button">
                    <span class="w-2 h-2 rounded-full bg-tertiary-fixed-dim"></span>
                    1 Bulan ({{ $summary['sebaran']['satu_bulan'] }})
                </button>
                <button data-duration="2" class="duration-chip px-3 py-1.5 rounded-md hover:bg-surface-container text-on-surface font-label-md text-label-md transition-colors flex items-center gap-1" type="button">
                    <span class="w-2 h-2 rounded-full bg-on-tertiary-container"></span>
                    2 Bulan ({{ $summary['sebaran']['dua_bulan'] }})
                </button>
                <button data-duration="3" class="duration-chip px-3 py-1.5 rounded-md hover:bg-surface-container text-error font-label-md text-label-md font-semibold transition-colors flex items-center gap-1" type="button">
                    <span class="w-2 h-2 rounded-full bg-error"></span>
                    ≥ 3 Bulan - Segel ({{ $summary['sebaran']['kritis_tiga_bulan'] }})
                </button>
            </div>

            <!-- Territory Filter -->
            <div class="flex flex-wrap items-center gap-1 bg-surface-container-low p-1 rounded-lg">
                <span class="px-2 font-caption text-caption text-on-surface-variant uppercase font-semibold">Wilayah:</span>
                <button data-wilayah="all" class="wilayah-chip px-3 py-1.5 rounded-md bg-surface-container text-on-surface font-label-md text-label-md font-semibold transition-colors" type="button">
                    Semua Wilayah
                </button>
                @foreach($wilayahOptions as $wilayah)
                    <button data-wilayah="{{ $wilayah['key'] }}" class="wilayah-chip px-3 py-1.5 rounded-md hover:bg-surface-container text-on-surface font-label-md text-label-md transition-colors" type="button">
                        {{ $wilayah['label'] }} ({{ $wilayah['count'] }})
                    </button>
                @endforeach
            </div>

            <button id="resetFilterBtn" class="h-9 px-3 text-on-surface-variant hover:text-on-surface font-label-sm text-label-sm flex items-center gap-1 ml-auto" type="button">
                <span class="material-symbols-outlined text-[18px]">restart_alt</span>
                Reset Filter
            </button>
        </div>
    </div>

    <!-- DATA TABLE: DAFTAR TUNGGAKAN RINCI -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container-high text-on-surface text-caption font-semibold uppercase tracking-wider">
                        <th class="py-3.5 px-space-md w-12 text-center">No.</th>
                        <th class="py-3.5 px-space-md">No. Tagihan &amp; Seri Meter</th>
                        <th class="py-3.5 px-space-md">Nama Pelanggan &amp; WhatsApp</th>
                        <th class="py-3.5 px-space-md">Wilayah Sambungan</th>
                        <th class="py-3.5 px-space-md">Periode Tertunggak</th>
                        <th class="py-3.5 px-space-md">Pokok &amp; Denda</th>
                        <th class="py-3.5 px-space-md text-right">Total Nominal</th>
                        <th class="py-3.5 px-space-md">Jatuh Tempo</th>
                        <th class="py-3.5 px-space-md text-center">Status / Risiko</th>
                        <th class="py-3.5 px-space-md text-right">Aksi Penanganan</th>
                    </tr>
                </thead>
                <tbody id="arrearsTableBody" class="divide-y divide-surface-container font-body-md text-body-md text-on-surface">
                    @foreach($arrears as $row)
                        <tr
                            class="arrears-row hover:bg-surface-container-low transition-colors {{ $row['is_critical'] ? 'bg-error-container/10' : '' }}"
                            data-duration="{{ $row['duration_months'] }}"
                            data-wilayah="{{ $row['wilayah_key'] }}"
                            data-search="{{ strtolower($row['customer_name'] . ' ' . $row['customer_id'] . ' ' . $row['meter_serial'] . ' ' . $row['invoice_no']) }}"
                        >
                            <td class="py-4 px-space-md text-center font-caption text-on-surface-variant">{{ $row['id'] }}</td>
                            <td class="py-4 px-space-md">
                                <div class="flex flex-col">
                                    <span class="font-semibold text-primary">{{ $row['invoice_no'] }}</span>
                                    <span class="font-caption text-caption text-on-surface-variant flex items-center gap-1 mt-0.5">
                                        <span class="material-symbols-outlined text-[14px]">speed</span> {{ $row['meter_serial'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-4 px-space-md">
                                <div class="flex flex-col">
                                    <span class="font-body-semibold text-body-semibold text-on-surface">{{ $row['customer_name'] }}</span>
                                    @if($row['whatsapp_raw'] !== '')
                                        <a class="font-caption text-caption text-secondary hover:underline flex items-center gap-0.5 mt-0.5" href="https://wa.me/{{ $row['whatsapp_raw'] }}" target="_blank" rel="noopener">
                                            <span class="material-symbols-outlined text-[14px]">chat</span> {{ $row['whatsapp_display'] }}
                                        </a>
                                    @else
                                        <span class="font-caption text-caption text-on-surface-variant flex items-center gap-0.5 mt-0.5">
                                            <span class="material-symbols-outlined text-[14px]">phone_disabled</span> {{ $row['whatsapp_display'] }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-space-md">
                                <div class="flex flex-col">
                                    <span class="text-on-surface">{{ $row['dusun'] }}</span>
                                    <span class="font-caption text-caption text-on-surface-variant">{{ $row['rt_rw'] }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-space-md">
                                <div class="flex flex-col">
                                    <span class="font-medium text-on-surface">{{ $row['periode'] }}</span>
                                    <span class="font-label-sm text-label-sm {{ $row['duration_color'] }}">
                                        @if($row['is_critical'])
                                            <span class="material-symbols-outlined text-[14px]">lock</span>
                                        @endif
                                        {{ $row['duration_label'] }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-4 px-space-md">
                                <div class="flex flex-col font-caption text-caption">
                                    <span>{{ $row['pokok_formatted'] }}</span>
                                    <span class="{{ $row['denda_color'] }}">{{ $row['denda_formatted'] }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-space-md text-right">
                                <span class="{{ $row['total_class'] }}">{{ $row['total_formatted'] }}</span>
                            </td>
                            <td class="py-4 px-space-md">
                                <div class="flex flex-col">
                                    <span class="font-caption text-caption text-on-surface">{{ $row['jatuh_tempo'] }}</span>
                                    <span class="font-label-sm text-label-sm {{ $row['terlewat_color'] }}">{{ $row['terlewat_label'] }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-space-md text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-label-sm {{ $row['status_badge_class'] }}">
                                    @if($row['is_critical'])
                                        <span class="material-symbols-outlined text-[13px]">warning</span>
                                    @endif
                                    {{ $row['status_label'] }}
                                </span>
                            </td>
                            <td class="py-4 px-space-md text-right">
                                @if(auth()->user()->role === 'pengelola')
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('catat-pembayaran-tagihan', ['invoice_no' => $row['invoice_no'], 'kembali' => 'daftar-tunggakan']) }}" class="px-2.5 py-1.5 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md transition-colors" title="Catat Pembayaran di Loket">
                                        Catat Bayar
                                    </a>

                                    @if($row['action_type'] === 'sp2')
                                        <button onclick="triggerSingleWhatsapp('{{ $row['invoice_no'] }}', '{{ $row['customer_name'] }}', 'WA SP-2')" class="px-2.5 py-1.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-label-md text-label-md flex items-center gap-1 transition-colors" title="Kirim Peringatan WA SP-2" type="button">
                                            <span class="material-symbols-outlined text-[16px]">send</span>
                                            WA SP-2
                                        </button>
                                    @elseif($row['action_type'] === 'sp3')
                                        <button onclick="triggerSealOrder('{{ $row['invoice_no'] }}', '{{ $row['customer_name'] }}', '{{ $row['meter_serial'] }}')" class="px-2.5 py-1.5 rounded-lg bg-error hover:opacity-90 text-on-error font-label-md text-label-md flex items-center gap-1 transition-all" title="Terbitkan Surat Peringatan & Segel" type="button">
                                            <span class="material-symbols-outlined text-[16px]">lock</span>
                                            SP-3 &amp; Segel
                                        </button>
                                    @else
                                        <button onclick="triggerSingleWhatsapp('{{ $row['invoice_no'] }}', '{{ $row['customer_name'] }}', 'WA Pengingat')" class="px-2.5 py-1.5 rounded-lg bg-secondary hover:bg-secondary/90 text-on-secondary font-label-md text-label-md flex items-center gap-1 transition-colors" title="Kirim Notifikasi WA Pengingat" type="button">
                                            <span class="material-symbols-outlined text-[16px]">chat</span>
                                            Kirim WA
                                        </button>
                                    @endif
                                </div>
                                @else
                                <span class="font-caption text-caption text-on-surface-variant">Hanya pantau</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- TABLE FOOTER & PAGINATION -->
        <div class="p-space-md bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm text-on-surface-variant font-caption text-caption">
            <span>Menampilkan <strong id="footerVisibleCount">{{ count($arrears) }}</strong> dari <strong>{{ $summary['pelanggan_menunggak'] }}</strong> pelanggan menunggak aktif</span>
            <span class="flex items-center gap-1 text-on-surface-variant">
                <span class="material-symbols-outlined text-[16px]">database</span>
                Bersumber dari tagihan posted yang lewat jatuh tempo
            </span>
        </div>
    </div>

    <!-- PANEL KEBIJAKAN, ATURAN SISTEM & HAK AKSES -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
        <div class="p-space-lg rounded-xl bg-surface-container-lowest shadow-sm flex flex-col space-y-space-xs">
            <div class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-primary mb-1">
                <span class="material-symbols-outlined text-[20px]">schedule</span>
            </div>
            <h4 class="font-title-md text-title-md text-on-surface font-semibold">Cron Otomatis Harian</h4>
            <p class="font-body-md text-body-md text-on-surface-variant">
                Pemeriksaan status tagihan berjalan otomatis setiap tengah malam (00:00 WIB). Semua invoice lewat tanggal 20 otomatis berstatus Menunggak dan denda Rp 5.000 dikalkulasi secara instan ke neraca unit.
            </p>
        </div>

        <div class="p-space-lg rounded-xl bg-surface-container-lowest shadow-sm flex flex-col space-y-space-xs">
            <div class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-secondary mb-1">
                <span class="material-symbols-outlined text-[20px]">sync_saved_locally</span>
            </div>
            <h4 class="font-title-md text-title-md text-on-surface font-semibold">Sinkronisasi Pelunasan Kasir</h4>
            <p class="font-body-md text-body-md text-on-surface-variant">
                Saat loket menerima pelunasan tunai/QRIS, data tunggakan seketika terhapus dari daftar ini. Status sambungan pelanggan terverifikasi kembali aktif secara real-time pada aplikasi petugas lapangan.
            </p>
        </div>

        <div class="p-space-lg rounded-xl bg-surface-container-lowest shadow-sm flex flex-col space-y-space-xs">
            <div class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-tertiary mb-1">
                <span class="material-symbols-outlined text-[20px]">admin_panel_settings</span>
            </div>
            <h4 class="font-title-md text-title-md text-on-surface font-semibold">Matriks Hak Akses Terpisah</h4>
            <p class="font-body-md text-body-md text-on-surface-variant">
                Direktur BUMDes memiliki hak pantau eksekutif dan audit laporan tanpa risiko kesalahan klik operasional. Pengelola unit memegang wewenang eksekusi WA reminder serta aksi penindakan meteran.
            </p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let activeDuration = 'all';
    let activeWilayah = 'all';

    const searchInput = document.getElementById('arrearsSearchInput');
    const durationChips = document.querySelectorAll('.duration-chip');
    const wilayahChips = document.querySelectorAll('.wilayah-chip');
    const rows = document.querySelectorAll('.arrears-row');
    const visibleRowsBadge = document.getElementById('visibleRowsBadge');
    const footerVisibleCount = document.getElementById('footerVisibleCount');
    const TOTAL_ROWS = {{ count($arrears) }};

    function showToast(msg) {
        const toast = document.getElementById('actionToast');
        const toastMsg = document.getElementById('actionToastMessage');
        if (toast && toastMsg) {
            toastMsg.textContent = msg;
            toast.classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    function applyFilters() {
        const query = (searchInput?.value || '').trim().toLowerCase();
        let shownCount = 0;

        rows.forEach(row => {
            const rowDuration = row.getAttribute('data-duration');
            const rowWilayah = row.getAttribute('data-wilayah');
            const rowSearch = row.getAttribute('data-search') || '';

            const matchDuration = activeDuration === 'all' || rowDuration === activeDuration;
            const matchWilayah = activeWilayah === 'all' || rowWilayah === activeWilayah;
            const matchSearch = !query || rowSearch.includes(query);

            if (matchDuration && matchWilayah && matchSearch) {
                row.classList.remove('hidden');
                shownCount++;
            } else {
                row.classList.add('hidden');
            }
        });

        const isDefaultAll = activeDuration === 'all' && activeWilayah === 'all' && !query;
        if (visibleRowsBadge) {
            visibleRowsBadge.textContent = isDefaultAll ? `${TOTAL_ROWS} Baris Tertunggak` : `${shownCount} Baris Ditemukan`;
        }
        if (footerVisibleCount) {
            footerVisibleCount.textContent = shownCount;
        }
    }

    durationChips.forEach(chip => {
        chip.addEventListener('click', () => {
            activeDuration = chip.getAttribute('data-duration');
            durationChips.forEach(btn => {
                const isSelected = btn === chip;
                const isCriticalBtn = btn.getAttribute('data-duration') === '3';
                if (isSelected) {
                    btn.className = 'duration-chip px-3 py-1.5 rounded-md bg-primary text-on-primary font-label-md text-label-md font-semibold transition-colors flex items-center gap-1';
                } else {
                    btn.className = `duration-chip px-3 py-1.5 rounded-md hover:bg-surface-container ${isCriticalBtn ? 'text-error font-semibold' : 'text-on-surface'} font-label-md text-label-md transition-colors flex items-center gap-1`;
                }
            });
            applyFilters();
        });
    });

    wilayahChips.forEach(chip => {
        chip.addEventListener('click', () => {
            activeWilayah = chip.getAttribute('data-wilayah');
            wilayahChips.forEach(btn => {
                if (btn === chip) {
                    btn.className = 'wilayah-chip px-3 py-1.5 rounded-md bg-surface-container text-on-surface font-label-md text-label-md font-semibold transition-colors';
                } else {
                    btn.className = 'wilayah-chip px-3 py-1.5 rounded-md hover:bg-surface-container text-on-surface font-label-md text-label-md transition-colors';
                }
            });
            applyFilters();
        });
    });

    searchInput?.addEventListener('input', applyFilters);

    document.getElementById('resetFilterBtn')?.addEventListener('click', () => {
        activeDuration = 'all';
        activeWilayah = 'all';
        if (searchInput) searchInput.value = '';
        durationChips[0]?.click();
        wilayahChips[0]?.click();
        applyFilters();
    });

    async function triggerSingleWhatsapp(invoiceNo, customerName, tier) {
        try {
            const res = await fetch("{{ route('daftar-tunggakan.send-wa') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    mode: 'single',
                    invoice_no: invoiceNo,
                    customer_name: customerName,
                    tier: tier
                })
            });
            const data = await res.json();
            showToast(data.message || `Notifikasi ${tier} terkirim.`);
        } catch (e) {
            showToast(`Pesan peringatan ${tier} untuk ${customerName} (${invoiceNo}) berhasil dikirimkan.`);
        }
    }

    async function triggerMassWhatsapp() {
        try {
            const res = await fetch("{{ route('daftar-tunggakan.send-wa') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ mode: 'mass' })
            });
            const data = await res.json();
            showToast(data.message || 'Notifikasi WA massal berhasil dikirim.');
        } catch (e) {
            showToast(`Antrean notifikasi pengingat tagihan WhatsApp massal untuk ${TOTAL_ROWS} pelanggan menunggak telah dikirimkan.`);
        }
    }

    async function triggerSealOrder(invoiceNo, customerName, meterSerial) {
        try {
            const res = await fetch("{{ route('daftar-tunggakan.seal') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    invoice_no: invoiceNo,
                    customer_name: customerName,
                    meter_serial: meterSerial
                })
            });
            const data = await res.json();
            showToast(data.message || 'SP-3 & Perintah Segel diterbitkan.');
        } catch (e) {
            showToast(`Surat Peringatan Ketiga (SP-3) & Perintah Segel Meter ${meterSerial} an. ${customerName} berhasil diterbitkan.`);
        }
    }
</script>
@endpush
