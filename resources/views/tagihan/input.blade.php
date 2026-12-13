@extends('layouts.app-akun')

@section('title', 'Catat Pemakaian & Terbitkan Tagihan')

@section('content')
<div class="flex flex-col w-full">
    <!-- Header & Context Area -->
    <div class="mb-space-lg">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-space-xs text-caption font-caption text-on-surface-variant mb-space-xs">
            <a class="hover:text-primary transition-colors" href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}">Beranda</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <a class="hover:text-primary transition-colors" href="{{ route('unit-usaha.index') }}">Operasional</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <a class="hover:text-primary transition-colors" href="{{ route('pelanggan-layanan.index', ['unit_id' => $unit->id]) }}">{{ $unit->nama_unit }}</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-primary font-body-semibold">Catat Pemakaian &amp; Tagihan</span>
        </nav>

        <!-- Title & Action Bar -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md">
            <div>
                <div class="flex items-center gap-space-sm">
                    <span class="text-caption font-caption text-outline">Pencatatan &amp; Penerbitan Otomatis</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight mt-space-xs">Catat Pemakaian &amp; Terbitkan Tagihan</h1>
                <div class="flex flex-wrap items-center gap-space-md text-caption font-caption text-on-surface-variant mt-space-xs">
                    <div class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-secondary">water_drop</span>
                        <span class="font-body-semibold text-on-surface">{{ $unit->nama_unit }}</span>
                        <span>({{ $unit->kategori }})</span>
                    </div>
                    <span class="w-1 h-1 rounded-full bg-outline-variant"></span>
                    <div class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-secondary">calendar_month</span>
                        <span>Periode Tagihan: <strong class="text-on-surface font-body-semibold">{{ $periode['nama'] }}</strong> (Siklus Meter: {{ $periode['siklus'] }})</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-space-sm self-start md:self-auto">
                @php
                    $backLabel = match (request('kembali')) {
                        'daftar-tagihan' => 'Kembali ke Daftar Tagihan',
                        'daftar-tunggakan' => 'Kembali ke Daftar Tunggakan',
                        'catat-pembayaran-tagihan' => 'Kembali ke Kasir Pembayaran',
                        default => 'Kembali ke Pelanggan',
                    };
                @endphp
                <a href="{{ $returnUrl }}" class="h-10 px-4 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface text-body-md font-body-semibold transition-colors flex items-center gap-1.5 shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    <span>{{ $backLabel }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main 2-Column Work Surface Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop items-start">
        <!-- Left Column: Data Input & Automated Rules (7 Cols) -->
        <div class="lg:col-span-7 flex flex-col gap-space-lg">
            <!-- 1. Customer Selection Card -->
            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
                <div class="flex items-center justify-between mb-space-md pb-space-sm bg-surface-container-low -mx-space-lg -mt-space-lg px-space-lg pt-space-md rounded-t-xl">
                    <div class="flex items-center gap-space-sm">
                        <div class="w-7 h-7 rounded-lg bg-primary-container text-on-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">person_search</span>
                        </div>
                        <h2 class="font-title-md text-title-md text-primary">1. Identifikasi Pelanggan Layanan</h2>
                    </div>
                    <span class="text-caption font-caption text-outline">Langkah 1 dari 2</span>
                </div>

                <!-- Autocomplete / Select Rekening Pelanggan -->
                <div class="relative mb-space-md">
                    <label class="block font-label-md text-label-md text-on-surface mb-1.5 font-medium" for="customerSearch">Cari Rekening Pelanggan Air</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">search</span>
                        <input
                            list="daftarPelangganPam"
                            class="w-full h-11 pl-11 pr-10 bg-surface text-on-surface font-body-md text-body-md rounded-lg shadow-sm focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-primary/20 transition-all"
                            id="customerSearch"
                            onchange="gantiPelanggan(this.value)"
                            placeholder="Ketik No. Pelanggan (CUST-TRT-001) atau Nama Warga..."
                            type="text"
                            value="{{ $customer['kode'] }} - {{ $customer['nama'] }}"
                        />
                        <datalist id="daftarPelangganPam">
                            @foreach($customers as $item)
                                <option value="{{ $item['kode'] }} - {{ $item['nama'] }}">{{ $item['no_meter'] }} • {{ $item['nama_tarif'] }}</option>
                            @endforeach
                        </datalist>
                        <button aria-label="Clear field" onclick="document.getElementById('customerSearch').value=''; document.getElementById('customerSearch').focus();" class="absolute right-3 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface" type="button">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        </button>
                    </div>
                </div>

                <!-- Selected Customer Snapshot Card -->
                <div class="bg-surface-container-low rounded-xl p-space-md flex flex-col md:flex-row md:items-center justify-between gap-space-md">
                    <div class="flex items-center gap-space-md">
                        <div class="w-12 h-12 rounded-full bg-primary text-on-primary flex items-center justify-center font-display-lg text-headline-sm shrink-0 shadow-sm">
                            {{ $customer['inisial'] }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-space-xs flex-wrap">
                                <span class="font-headline-sm text-headline-sm text-primary leading-tight">{{ $customer['nama'] }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">{{ $customer['status'] }}</span>
                            </div>
                            <p class="font-body-md text-body-md text-on-surface-variant truncate">ID: {{ $customer['id'] }} • No. Meter: <span class="font-semibold text-on-surface">{{ $customer['no_meter'] }}</span></p>
                            <p class="font-caption text-caption text-outline flex items-center gap-1 mt-0.5">
                                <span class="material-symbols-outlined text-[14px]">location_on</span>
                                {{ $customer['alamat'] }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col items-start md:items-end bg-surface-container-lowest px-3 py-2 rounded-lg shrink-0 shadow-sm">
                        <span class="font-caption text-caption text-outline">Kategori Skema Tarif</span>
                        <span class="font-body-semibold text-body-semibold text-primary">{{ $customer['nama_tarif'] }}</span>
                        <span class="font-caption text-caption text-secondary font-medium">{{ $customer['beban_text'] }}</span>
                    </div>
                </div>
            </section>

            <!-- 2. Meter Readings & Realtime Volume Calculation Card -->
            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
                <div class="flex items-center justify-between mb-space-md pb-space-sm bg-surface-container-low -mx-space-lg -mt-space-lg px-space-lg pt-space-md rounded-t-xl">
                    <div class="flex items-center gap-space-sm">
                        <div class="w-7 h-7 rounded-lg bg-primary-container text-on-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">speed</span>
                        </div>
                        <h2 class="font-title-md text-title-md text-primary">2. Data Angka Meter &amp; Kalkulasi Pemakaian</h2>
                    </div>
                    <span class="text-caption font-caption text-secondary flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">sync</span>
                        Sinkronisasi Otomatis
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md items-center">
                    <!-- Meter Awal (Locked) -->
                    <div class="bg-surface-container-high rounded-xl p-space-md relative overflow-hidden">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-label-md text-label-md text-on-surface-variant font-medium">Meter Awal (Lalu)</span>
                            <span class="material-symbols-outlined text-[18px] text-outline" title="Meter awal tersimpan pada data pelanggan">lock</span>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="font-metric-lg text-metric-lg text-on-surface" id="meterAwalVal">{{ $meterAwal }}</span>
                            <span class="font-caption text-caption text-on-surface-variant font-semibold">m³</span>
                        </div>
                        <p class="font-caption text-caption text-outline mt-1 truncate">Tersimpan otomatis</p>
                    </div>

                    <!-- Meter Akhir (Input Field) -->
                    <div class="bg-surface-container-low rounded-xl p-space-md">
                        <label class="block font-label-md text-label-md text-primary font-semibold mb-1" for="meterAkhirInput">Meter Akhir (Baru)</label>
                        <div class="flex items-center gap-1.5">
                            <input class="w-full h-10 px-3 font-metric-lg text-metric-lg text-primary bg-surface-container-lowest rounded-lg focus:outline-none focus:ring-2 focus:ring-primary shadow-sm" id="meterAkhirInput" min="{{ $meterAwal }}" type="number" value="{{ $meterAkhir }}"/>
                            <span class="font-caption text-caption text-on-surface-variant font-semibold">m³</span>
                        </div>
                        <div id="meterValidationBadge" class="flex items-center gap-1 text-caption font-caption text-secondary font-medium mt-1">
                            <span class="material-symbols-outlined text-[14px]">check</span>
                            <span>Valid: Meter Akhir &gt;= Awal</span>
                        </div>
                    </div>

                    <!-- Volume Result Highlight Sage -->
                    <div class="bg-secondary-container/40 rounded-xl p-space-md flex flex-col justify-between h-full">
                        <span class="font-label-md text-label-md text-on-secondary-container font-semibold">Volume Pemakaian</span>
                        <div class="flex items-baseline gap-1 my-1">
                            <span class="font-metric-lg text-metric-lg text-primary font-bold" id="volumeVal">{{ $calc['volume'] }}</span>
                            <span class="font-caption text-caption text-primary font-semibold">m³ Terpakai</span>
                        </div>
                        <span id="volumeFormulaText" class="font-caption text-caption text-on-secondary-container/90">Kalkulasi: {{ $meterAkhir }} - {{ $meterAwal }} = {{ $calc['volume'] }} m³</span>
                    </div>
                </div>

                <!-- Meter Reading Inspection Metadata -->
                <div class="mt-space-md pt-space-sm flex flex-wrap items-center justify-between text-caption font-caption text-on-surface-variant gap-space-sm bg-surface-container-low/50 p-space-sm rounded-lg">
                    <div class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-outline">badge</span>
                        <span>Petugas Lapangan: <strong>{{ $periode['petugas'] }}</strong></span>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-outline">schedule</span>
                        <span>Waktu Input: <strong>{{ $periode['waktu_input'] }}</strong></span>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-[16px] text-secondary">verified</span>
                        <span class="text-secondary font-medium">Validasi Angka Lolos Audit</span>
                    </div>
                </div>
            </section>

            <!-- 3. Progressive Tariff Breakdown Card -->
            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
                <div class="flex items-center justify-between mb-space-md pb-space-sm bg-surface-container-low -mx-space-lg -mt-space-lg px-space-lg pt-space-md rounded-t-xl">
                    <div class="flex items-center gap-space-sm">
                        <div class="w-7 h-7 rounded-lg bg-primary-container text-on-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[18px]">calculate</span>
                        </div>
                        <h2 class="font-title-md text-title-md text-primary">3. Rincian Perhitungan Skema Tarif Progresif ({{ $customer['kode_tarif'] }})</h2>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface font-label-sm text-label-sm">Perdes No. 04/2023</span>
                </div>

                <!-- Tier Breakdown Rows -->
                <div class="space-y-space-xs">
                    <!-- Blok 1 -->
                    <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-space-xs">
                        <div class="flex items-center gap-space-sm">
                            <span class="w-6 h-6 rounded-full bg-surface-container-high text-primary flex items-center justify-center font-caption text-caption font-bold">1</span>
                            <div>
                                <span class="font-body-semibold text-body-semibold text-on-surface">Blok I: Pemakaian Dasar (0 - 10 m³)</span>
                                <p class="font-caption text-caption text-outline">Kebutuhan primer rumah tangga warga desa</p>
                            </div>
                        </div>
                        <div class="text-right sm:text-right pl-space-md">
                            <div id="blok1CalcText" class="font-body-semibold text-body-semibold text-on-surface">{{ $calc['blok1_vol'] }} m³ × Rp {{ number_format($calc['blok1_rate'], 0, ',', '.') }}</div>
                            <span id="blok1TotalText" class="font-title-md text-title-md text-primary font-bold">{{ $calc['blok1_formatted'] }}</span>
                        </div>
                    </div>

                    <!-- Blok 2 -->
                    <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-space-xs">
                        <div class="flex items-center gap-space-sm">
                            <span class="w-6 h-6 rounded-full bg-surface-container-high text-primary flex items-center justify-center font-caption text-caption font-bold">2</span>
                            <div>
                                <span class="font-body-semibold text-body-semibold text-on-surface">Blok II: Pemakaian Menengah (&gt; 10 m³)</span>
                                <p id="blok2DescText" class="font-caption text-caption text-outline">Sisa volume progresif ({{ $calc['volume'] }} - 10 = {{ $calc['blok2_vol'] }} m³)</p>
                            </div>
                        </div>
                        <div class="text-right sm:text-right pl-space-md">
                            <div id="blok2CalcText" class="font-body-semibold text-body-semibold text-on-surface">{{ $calc['blok2_vol'] }} m³ × Rp {{ number_format($calc['blok2_rate'], 0, ',', '.') }}</div>
                            <span id="blok2TotalText" class="font-title-md text-title-md text-primary font-bold">{{ $calc['blok2_formatted'] }}</span>
                        </div>
                    </div>

                    <!-- Biaya Beban Administrasi Tetap -->
                    <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-space-xs">
                        <div class="flex items-center gap-space-sm">
                            <span class="w-6 h-6 rounded-full bg-surface-container-high text-primary flex items-center justify-center font-caption text-caption font-bold">3</span>
                            <div>
                                <span class="font-body-semibold text-body-semibold text-on-surface">Beban Tetap / Abonemen Bulanan</span>
                                <p class="font-caption text-caption text-outline">Biaya tetap bulanan, bukan dihitung per m³</p>
                            </div>
                        </div>
                        <div class="text-right sm:text-right pl-space-md">
                            <div class="font-body-semibold text-body-semibold text-on-surface">Tarif Tetap</div>
                            <span id="bebanTotalText" class="font-title-md text-title-md text-primary font-bold">{{ $calc['beban_formatted'] }}</span>
                        </div>
                    </div>

                    <!-- Denda (Rp 0) -->
                    <div class="p-space-sm rounded-lg bg-surface-container-low/60 flex flex-col sm:flex-row sm:items-center justify-between gap-space-xs">
                        <div class="flex items-center gap-space-sm">
                            <span class="w-6 h-6 rounded-full bg-surface-container-high text-outline flex items-center justify-center font-caption text-caption font-bold">4</span>
                            <div>
                                <span class="font-body-md text-body-md text-outline">Denda Tunggakan Keterlambatan</span>
                                <p class="font-caption text-caption text-outline">Periode baru berjalan (tidak ada catatan tunggakan)</p>
                            </div>
                        </div>
                        <div class="text-right sm:text-right pl-space-md">
                            <span class="font-title-md text-title-md text-outline">Rp 0</span>
                        </div>
                    </div>
                </div>

                <!-- Calculation Subtotal Banner -->
                <div class="mt-space-md p-space-md rounded-xl bg-primary text-on-primary flex flex-col sm:flex-row items-start sm:items-center justify-between gap-space-sm shadow-sm">
                    <div>
                        <span class="font-caption text-caption text-primary-fixed uppercase tracking-wider block">Total Tagihan Pemakaian Terkalkulasi</span>
                        <span id="subtotalSummaryText" class="font-body-md text-body-md text-primary-fixed-dim">{{ $periode['nama'] }} ({{ $calc['volume'] }} m³ + Beban Tetap)</span>
                    </div>
                    <div class="text-left sm:text-right">
                        <div id="subtotalAmountText" class="font-metric-lg text-metric-lg font-bold text-on-primary">{{ $calc['total_formatted'] }}</div>
                        <span class="font-caption text-caption text-primary-fixed-dim">Lunas sebelum {{ $periode['jatuh_tempo_singkat'] }}</span>
                    </div>
                </div>
            </section>
        </div>

        <!-- Right Column: Live Invoice Preview & Validation Checklist (5 Cols) -->
        <div class="lg:col-span-5 flex flex-col gap-space-lg">
            <!-- 1. Live Invoice Sheet Card (Digital Nota Tagihan) -->
            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm relative overflow-hidden">
                <!-- Subtle Decorative Background Watermark -->
                <div class="absolute -right-8 -bottom-8 opacity-5 pointer-events-none text-primary">
                    <span class="material-symbols-outlined text-[180px]">water_drop</span>
                </div>

                <!-- Official Header / Kop Tagihan -->
                <div class="flex items-center justify-between pb-space-sm bg-surface-container-low -mx-space-lg -mt-space-lg px-space-lg pt-space-md rounded-t-xl mb-space-md">
                    <div class="flex items-center gap-space-sm">
                        <div class="w-10 h-10 rounded-lg bg-primary text-on-primary flex items-center justify-center font-bold shadow-sm">
                            <span class="material-symbols-outlined text-[22px]">receipt_long</span>
                        </div>
                        <div>
                            <span class="font-title-md text-title-md text-primary font-bold block leading-tight">Nota Tagihan Digital (Pratinjau)</span>
                            <span class="font-caption text-caption text-outline">BUMDes: {{ $profile->nama_bumdes ?? 'BUMDes' }} • {{ $profile->nama_desa ?? '' }}</span>
                        </div>
                    </div>
                    <span id="invoiceStatusBadge" class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">{{ $statusTagihan }}</span>
                </div>

                <!-- Invoice Paper Surface -->
                <div class="bg-surface rounded-xl p-space-md shadow-sm">
                    <!-- Invoice Meta Info -->
                    <div class="flex justify-between items-start pb-space-sm">
                        <div>
                            <span class="font-caption text-caption text-outline block">Nomor Invoice</span>
                            <span class="font-body-semibold text-body-semibold text-primary" id="invoiceNumber">{{ $invoiceNumber }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-caption text-caption text-outline block">Periode Rekening</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface">{{ $periode['nama'] }}</span>
                        </div>
                    </div>

                    <!-- Customer Identity Box in Invoice -->
                    <div class="py-space-sm my-space-xs bg-surface-container-low px-space-sm rounded-lg text-body-md font-body-md">
                        <div class="flex justify-between text-caption font-caption text-outline mb-0.5">
                            <span>Penerima Tagihan:</span>
                            <span>Kategori: {{ $customer['kategori_singkat'] }}</span>
                        </div>
                        <div class="font-body-semibold text-body-semibold text-on-surface">{{ $customer['nama'] }}</div>
                        <div class="font-caption text-caption text-on-surface-variant">{{ $customer['alamat'] }} • ID: {{ $customer['id'] }}</div>
                    </div>

                    <!-- Meter Readings Table within Invoice -->
                    <div class="py-space-sm">
                        <div class="grid grid-cols-3 gap-1 text-center bg-surface-container-high py-2 px-1 rounded-lg font-caption text-caption">
                            <div>
                                <span class="text-outline block">Meter Lalu</span>
                                <strong class="text-on-surface font-body-semibold">{{ $meterAwal }} m³</strong>
                            </div>
                            <div>
                                <span class="text-outline block">Meter Baru</span>
                                <strong id="invMeterBaru" class="text-primary font-body-semibold">{{ $meterAkhir }} m³</strong>
                            </div>
                            <div>
                                <span class="text-outline block">Volume</span>
                                <strong id="invVolume" class="text-secondary font-body-semibold">{{ $calc['volume'] }} m³</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Breakdown Ledger Table -->
                    <div class="space-y-1.5 py-space-sm text-caption font-caption">
                        <div class="flex justify-between text-on-surface-variant">
                            <span id="invBlok1Label">Pemakaian Blok I ({{ $calc['blok1_vol'] }} m³ @ Rp {{ number_format($calc['blok1_rate'], 0, ',', '.') }})</span>
                            <span id="invBlok1Val" class="font-body-semibold text-on-surface">{{ $calc['blok1_formatted'] }}</span>
                        </div>
                        <div class="flex justify-between text-on-surface-variant">
                            <span id="invBlok2Label">Pemakaian Blok II ({{ $calc['blok2_vol'] }} m³ @ Rp {{ number_format($calc['blok2_rate'], 0, ',', '.') }})</span>
                            <span id="invBlok2Val" class="font-body-semibold text-on-surface">{{ $calc['blok2_formatted'] }}</span>
                        </div>
                        <div class="flex justify-between text-on-surface-variant">
                            <span>Beban Tetap / Abonemen</span>
                            <span class="font-body-semibold text-on-surface">{{ $calc['beban_formatted'] }}</span>
                        </div>
                        <div class="flex justify-between text-outline">
                            <span>Denda Keterlambatan</span>
                            <span id="invDenda">{{ $calc['denda_formatted'] }}</span>
                        </div>
                    </div>

                    <!-- Total Due Row -->
                    <div class="pt-space-sm mt-space-xs bg-surface-container-lowest p-space-sm rounded-lg flex items-baseline justify-between shadow-sm">
                        <div>
                            <span class="font-title-md text-title-md font-bold text-primary block">Total Tagihan</span>
                            <span id="invTerbilangText" class="font-caption text-caption text-outline italic">{{ $calc['terbilang'] }}</span>
                        </div>
                        <span id="invTotalAmount" class="font-metric-lg text-metric-lg font-bold text-primary">{{ $calc['total_formatted'] }}</span>
                    </div>

                    <!-- Due Date & QR Stamp -->
                    <div class="mt-space-md pt-space-sm flex items-center justify-between gap-space-sm">
                        <div class="flex items-center gap-space-sm">
                            <div class="w-14 h-14 bg-surface-container-highest rounded-lg p-1 flex items-center justify-center shrink-0">
                                <svg class="w-full h-full text-on-surface" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M2 2h8v8H2V2zm2 2v4h4V4H4zm10-2h8v8h-8V2zm2 2v4h4V4h-4zM2 14h8v8H2v-8zm2 2v4h4v-4H4zm14-2h4v2h-4v-2zm-4 0h2v4h-2v-4zm2 4h2v4h-2v-4zm2 2h4v2h-4v-2zm-6-2h2v2h-2v-2zm4-6h2v2h-2v-2z"></path>
                                </svg>
                            </div>
                            <div>
                                <span class="font-caption text-caption text-outline block">Jatuh Tempo Pembayaran:</span>
                                <span class="font-body-semibold text-body-semibold text-tertiary">{{ $periode['jatuh_tempo'] }}</span>
                                <span class="font-caption text-caption text-on-surface-variant block mt-0.5">Dapat dibayar di Kasir Kantor Desa / Transfer VA</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. Compliance & Validation Checklist -->
            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
                <div class="flex items-center gap-space-sm mb-space-md pb-space-sm bg-surface-container-low -mx-space-lg -mt-space-lg px-space-lg pt-space-md rounded-t-xl">
                    <div class="w-7 h-7 rounded-lg bg-secondary-container text-on-secondary-container flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">rule</span>
                    </div>
                    <h2 class="font-title-md text-title-md text-primary">Pemeriksaan Kepatuhan</h2>
                </div>

                <div class="space-y-space-sm">
                    <div class="flex items-start gap-space-sm p-space-sm rounded-lg bg-surface-container-low">
                        <div class="w-5 h-5 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0 mt-0.5">
                            <span class="material-symbols-outlined text-[14px] font-bold">check</span>
                        </div>
                        <div class="min-w-0">
                            <span id="checkMeterTitle" class="font-body-semibold text-body-semibold text-on-surface block leading-tight">Meter Akhir ({{ $meterAkhir }}) &gt;= Meter Awal ({{ $meterAwal }})</span>
                            <p id="checkMeterDesc" class="font-caption text-caption text-outline">Konsumsi positif valid tercatat {{ $calc['volume'] }} m³ tanpa anomali minus.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-space-sm p-space-sm rounded-lg bg-surface-container-low">
                        <div class="w-5 h-5 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0 mt-0.5">
                            <span class="material-symbols-outlined text-[14px] font-bold">check</span>
                        </div>
                        <div class="min-w-0">
                            <span class="font-body-semibold text-body-semibold text-on-surface block leading-tight">Integritas Data Meter</span>
                            <p class="font-caption text-caption text-outline">Status meter: {{ $customer['meter_status'] }} • Sumber tarif: {{ $customer['sumber_tarif'] }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-space-sm p-space-sm rounded-lg bg-surface-container-low">
                        <div class="w-5 h-5 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0 mt-0.5">
                            <span class="material-symbols-outlined text-[14px] font-bold">check</span>
                        </div>
                        <div class="min-w-0">
                            <span class="font-body-semibold text-body-semibold text-on-surface block leading-tight">Status Pelanggan {{ $customer['is_sealed'] ? 'Perlu Verifikasi' : 'Memenuhi Syarat' }}</span>
                            <p class="font-caption text-caption text-outline">{{ $customer['is_sealed'] ? 'Meter pelanggan masih tersegel, tagihan tidak dapat diterbitkan.' : 'Pelanggan aktif dan instalasi meter tidak berstatus segel.' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-space-sm p-space-sm rounded-lg bg-surface-container-low">
                        <div class="w-5 h-5 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0 mt-0.5">
                            <span class="material-symbols-outlined text-[14px] font-bold">{{ $hasPosted ? 'lock' : 'check' }}</span>
                        </div>
                        <div class="min-w-0">
                            @if($hasPosted)
                                <span class="font-body-semibold text-body-semibold text-on-surface block leading-tight">Tagihan Periode Ini Sudah Terbit</span>
                                <p class="font-caption text-caption text-outline">Invoice {{ $existingInvoice }} sudah diterbitkan dan tidak dapat diubah dari halaman ini (mencegah tagihan ganda).</p>
                            @else
                                <span class="font-body-semibold text-body-semibold text-on-surface block leading-tight">Anti-Duplikasi Tagihan Lolos</span>
                                <p class="font-caption text-caption text-outline">Belum ada nota terbit untuk pelanggan ini pada {{ $periode['nama'] }}.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. Primary Execution Actions Card -->
            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
                <div class="flex flex-col gap-space-sm">
                    <!-- Terbitkan Tagihan Resmi (Primary CTA) -->
                    <button class="w-full h-12 px-space-lg bg-primary hover:bg-primary-container text-on-primary rounded-xl font-body-semibold text-body-semibold flex items-center justify-center gap-space-sm transition-all active:scale-[0.98] shadow-md group disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100" id="btnTerbitkan" type="button" {{ $hasPosted ? 'disabled' : '' }}>
                        <span class="material-symbols-outlined text-[20px] transition-transform group-hover:scale-110">{{ $hasPosted ? 'lock' : 'send_and_archive' }}</span>
                        <span>{{ $hasPosted ? 'Tagihan Sudah Terbit' : 'Terbitkan Tagihan Resmi' }}</span>
                    </button>

                    <div class="grid grid-cols-2 gap-space-sm">
                        <!-- Simpan Draf -->
                        <button id="btnSimpanDraf" class="h-11 px-space-md bg-surface-container hover:bg-surface-container-high text-on-surface rounded-lg font-body-semibold text-body-semibold flex items-center justify-center gap-1.5 transition-colors disabled:opacity-50 disabled:cursor-not-allowed" type="button" {{ $hasPosted ? 'disabled' : '' }}>
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            <span>{{ $hasPosted ? 'Draf Terkunci' : 'Simpan Draf' }}</span>
                        </button>

                        <!-- Batal -->
                        <a href="{{ route('catat-meter-tagihan', ['unit_id' => $unit->id, 'customer_id' => $customer['id'], 'periode' => $periode['key']]) }}" class="h-11 px-space-md bg-surface-container hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface rounded-lg font-body-semibold text-body-semibold flex items-center justify-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                            <span>Batal</span>
                        </a>
                    </div>

                    <div id="successFinishBar" class="hidden flex-col gap-space-sm rounded-xl bg-secondary-container/60 border border-secondary/20 p-space-md">
                        <div class="flex items-start gap-space-sm">
                            <span class="material-symbols-outlined text-secondary text-[22px]">task_alt</span>
                            <div class="min-w-0">
                                <span class="font-body-semibold text-body-semibold text-on-surface block">Tagihan berhasil diterbitkan</span>
                                <p class="font-caption text-caption text-on-surface-variant">Invoice {{ $invoiceNumber }} sudah tercatat. Lanjutkan ke halaman berikutnya.</p>
                            </div>
                        </div>
                        <button type="button" onclick="selesaikanPencatatan()" class="w-full h-11 px-space-md bg-primary hover:bg-primary-container text-on-primary rounded-lg font-body-semibold text-body-semibold flex items-center justify-center gap-1.5 transition-colors shadow-md active:scale-[0.98]">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>
                            <span>Selesai &amp; Kembali</span>
                        </button>
                    </div>

                    <p class="font-caption text-caption text-outline text-center mt-space-xs">
                        Penerbitan resmi akan otomatis mencatat pendapatan ke Buku Kas &amp; Jurnal Akuntansi BUMDes (di luar pendapatan yang sudah tercatat).
                    </p>
                </div>
            </section>
        </div>
    </div>

    <!-- Notification Banner / Micro Feedback -->
    <div class="fixed bottom-6 right-6 max-w-md bg-inverse-surface text-inverse-on-surface p-space-md rounded-xl shadow-xl flex items-center gap-space-md transform translate-y-24 opacity-0 transition-all duration-300 pointer-events-none z-50" id="toastSuccess">
        <div class="w-9 h-9 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
        </div>
        <div class="flex-1">
            <span id="toastTitle" class="font-body-semibold text-body-semibold block">Tagihan Berhasil Diterbitkan</span>
            <span id="toastDesc" class="font-caption text-caption text-inverse-on-surface/80">Invoice {{ $invoiceNumber }} terdaftar dan siap cetak/kirim.</span>
        </div>
        <button class="text-inverse-on-surface/60 hover:text-inverse-on-surface" onclick="hideToast()" type="button">
            <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const RETURN_URL = @json($returnUrl);

    function selesaikanPencatatan() {
        window.location.href = RETURN_URL;
    }

    function gantiPelanggan(rawValue) {
        if (!rawValue) return;
        const code = rawValue.split(' - ')[0].trim();
        const selected = @json($customers).find(row => row.kode === code);
        if (selected) {
            let url = "{{ route('catat-meter-tagihan') }}?unit_id={{ $unit->id }}&periode={{ $periode['key'] }}&customer_id=" + encodeURIComponent(selected.id);
            const kembali = @json(request('kembali'));
            if (kembali) url += "&kembali=" + encodeURIComponent(kembali);
            window.location.href = url;
        }
    }

    (function() {
        const customerId = @json($customer['id']);
        const kodeTarif = @json($customer['kode_tarif']);
        const meterAwal = {{ $meterAwal }};
        const blok1Rate = {{ $calc['blok1_rate'] }};
        const blok2Rate = {{ $calc['blok2_rate'] }};
        const bebanTetap = {{ $calc['beban_tetap'] }};
        const denda = {{ $calc['denda'] }};

        const meterAkhirInput = document.getElementById('meterAkhirInput');
        const btnTerbitkan = document.getElementById('btnTerbitkan');
        const btnSimpanDraf = document.getElementById('btnSimpanDraf');
        const toast = document.getElementById('toastSuccess');

        function formatRupiah(num) {
            return 'Rp ' + num.toLocaleString('id-ID');
        }

        function terbilang(nilai) {
            const huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
            if (nilai < 12) return ' ' + huruf[nilai];
            if (nilai < 20) return terbilang(nilai - 10) + ' Belas';
            if (nilai < 100) return terbilang(Math.floor(nilai / 10)) + ' Puluh' + terbilang(nilai % 10);
            if (nilai < 200) return ' Seratus' + terbilang(nilai - 100);
            if (nilai < 1000) return terbilang(Math.floor(nilai / 100)) + ' Ratus' + terbilang(nilai % 100);
            if (nilai < 2000) return ' Seribu' + terbilang(nilai - 1000);
            if (nilai < 1000000) return terbilang(Math.floor(nilai / 1000)) + ' Ribu' + terbilang(nilai % 1000);
            if (nilai < 1000000000) return terbilang(Math.floor(nilai / 1000000)) + ' Juta' + terbilang(nilai % 1000000);
            return String(nilai);
        }

        function terbilangRupiah(nilai) {
            nilai = Math.round(nilai);
            return nilai === 0 ? 'Nol Rupiah (Subsidi Penuh)' : terbilang(nilai).trim() + ' Rupiah';
        }

        function updateKalkulasi(akhirRaw) {
            let akhir = parseInt(akhirRaw, 10);
            if (isNaN(akhir)) akhir = meterAwal;

            const isValid = akhir >= meterAwal;
            const volume = Math.max(0, akhir - meterAwal);
            const isSocial = kodeTarif === 'SOSIAL';
            const blok1Vol = isSocial ? volume : Math.min(10, volume);
            const blok2Vol = isSocial ? 0 : Math.max(0, volume - 10);
            const blok1Total = blok1Vol * blok1Rate;
            const blok2Total = blok2Vol * blok2Rate;
            const total = blok1Total + blok2Total + bebanTetap + denda;

            document.getElementById('volumeVal').textContent = volume;
            document.getElementById('volumeFormulaText').textContent = `Kalkulasi: ${akhir} - ${meterAwal} = ${volume} m³`;
            document.getElementById('blok1CalcText').textContent = `${blok1Vol} m³ × ${formatRupiah(blok1Rate)}`;
            document.getElementById('blok1TotalText').textContent = formatRupiah(blok1Total);
            document.getElementById('blok2DescText').textContent = `Sisa volume progresif (${volume} - 10 = ${blok2Vol} m³)`;
            document.getElementById('blok2CalcText').textContent = `${blok2Vol} m³ × ${formatRupiah(blok2Rate)}`;
            document.getElementById('blok2TotalText').textContent = formatRupiah(blok2Total);
            document.getElementById('subtotalSummaryText').textContent = `{{ $periode['nama'] }} (${volume} m³ + Beban Tetap)`;
            document.getElementById('subtotalAmountText').textContent = formatRupiah(total);

            document.getElementById('invMeterBaru').textContent = `${akhir} m³`;
            document.getElementById('invVolume').textContent = `${volume} m³`;
            document.getElementById('invBlok1Label').textContent = `Pemakaian Blok I (${blok1Vol} m³ @ ${formatRupiah(blok1Rate)})`;
            document.getElementById('invBlok1Val').textContent = formatRupiah(blok1Total);
            document.getElementById('invBlok2Label').textContent = `Pemakaian Blok II (${blok2Vol} m³ @ ${formatRupiah(blok2Rate)})`;
            document.getElementById('invBlok2Val').textContent = formatRupiah(blok2Total);
            document.getElementById('invTotalAmount').textContent = formatRupiah(total);
            document.getElementById('invTerbilangText').textContent = terbilangRupiah(total);

            document.getElementById('checkMeterTitle').textContent = `Meter Akhir (${akhir}) >= Meter Awal (${meterAwal})`;
            document.getElementById('checkMeterDesc').textContent = isValid
                ? `Konsumsi positif valid tercatat ${volume} m³ tanpa anomali minus.`
                : `Peringatan: Meter akhir tidak boleh lebih kecil dari meter awal (${meterAwal} m³).`;
        }

        if (meterAkhirInput) {
            meterAkhirInput.addEventListener('input', function(e) {
                updateKalkulasi(e.target.value);
            });
        }

        function showToast(title, desc) {
            if (!toast) return;
            document.getElementById('toastTitle').textContent = title;
            document.getElementById('toastDesc').textContent = desc;
            toast.classList.remove('translate-y-24', 'opacity-0', 'pointer-events-none');
            setTimeout(() => {
                hideToast();
            }, 4500);
        }

        async function kirimAksi(url, defaultTitle, defaultDesc, tampilkanSelesai = false) {
            const akhir = parseInt(meterAkhirInput ? meterAkhirInput.value : meterAwal, 10) || meterAwal;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        unit_id: {{ $unit->id }},
                        customer_id: customerId,
                        periode: '{{ $periode['key'] }}',
                        meter_akhir: akhir
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    showToast('Validasi Gagal', data.message || 'Periksa kembali angka meter akhir.');
                    return;
                }
                if (data.status_label) {
                    document.getElementById('invoiceStatusBadge').textContent = data.status_label;
                }
                showToast(defaultTitle, data.message || defaultDesc);

                if (tampilkanSelesai) {
                    const finishBar = document.getElementById('successFinishBar');
                    if (finishBar) {
                        finishBar.classList.remove('hidden');
                        finishBar.classList.add('flex');
                        finishBar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            } catch (err) {
                showToast(defaultTitle, defaultDesc);
            }
        }

        if (btnTerbitkan) {
            btnTerbitkan.addEventListener('click', function() {
                kirimAksi(
                    "{{ route('catat-meter-tagihan.terbitkan') }}",
                    'Tagihan Berhasil Diterbitkan',
                    'Invoice {{ $invoiceNumber }} terdaftar dan siap cetak/kirim.',
                    true
                );
            });
        }

        if (btnSimpanDraf) {
            btnSimpanDraf.addEventListener('click', function() {
                kirimAksi(
                    "{{ route('catat-meter-tagihan.draf') }}",
                    'Draf Tagihan Tersimpan',
                    'Pencatatan meteran sementara untuk {{ $customer['kode'] }} telah disimpan.'
                );
            });
        }

        window.hideToast = function() {
            if (toast) {
                toast.classList.add('translate-y-24', 'opacity-0', 'pointer-events-none');
            }
        };
    })();
</script>
@endpush
