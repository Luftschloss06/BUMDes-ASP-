@extends('layouts.app-akun')

@section('title', 'Catat Pembayaran Tagihan Air')

@section('content')
<div class="flex flex-col w-full space-y-space-lg">
    @if(session('success'))
        <div class="bg-secondary-container text-on-secondary-container px-space-md py-3 rounded-xl flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2 font-body-semibold text-body-semibold">
                <span class="material-symbols-outlined text-[20px]">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-on-secondary-container/70 hover:text-on-secondary-container" type="button">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    @if(!$invoice)
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col items-center justify-center text-center gap-space-md py-16">
            <div class="w-16 h-16 rounded-full bg-surface-container text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-[34px]">receipt_long</span>
            </div>
            <div class="space-y-1">
                <h2 class="font-headline-sm text-headline-sm text-primary font-bold">Belum Ada Tagihan Terbit</h2>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-xl">
                    Pencatatan pembayaran membutuhkan tagihan berstatus <strong>posted</strong>. Terbitkan tagihan terlebih dahulu melalui halaman Catat Meter &amp; Tagihan, lalu kembali ke halaman kasir ini.
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-space-sm">
                <a href="{{ route('catat-meter-tagihan', ['kembali' => 'catat-pembayaran-tagihan']) }}" class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-[20px]">add_circle</span>
                    Catat Meter &amp; Terbitkan Tagihan
                </a>
                <a href="{{ route('daftar-tagihan') }}" class="h-11 px-4 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold flex items-center gap-2 transition-all">
                    <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                    Daftar Tagihan
                </a>
            </div>
        </div>
    @else

    <!-- Top Navigation & Action Context Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md pb-space-xs">
        <div class="flex flex-col space-y-space-xs">
            <nav class="flex items-center gap-2 text-on-surface-variant font-caption text-caption">
                <a class="hover:text-primary transition-colors" href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}">Beranda</a>
                <span>/</span>
                <a class="hover:text-primary transition-colors" href="{{ route('unit-usaha.index') }}">Operasional</a>
                <span>/</span>
                <a class="hover:text-primary transition-colors" href="{{ route('pelanggan-layanan.index', ['unit_id' => $unit->id]) }}">Layanan Air PAM</a>
                <span>/</span>
                <a class="hover:text-primary transition-colors" href="{{ route('daftar-tagihan') }}">Daftar Tagihan</a>
                <span>/</span>
                <span class="text-primary font-semibold">Catat Pembayaran</span>
            </nav>

            <div class="flex flex-wrap items-center gap-space-sm pt-1">
                <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight">Catat Pembayaran Tagihan Air</h1>
            </div>

            <div class="flex flex-wrap items-center gap-space-sm text-body-md font-body-md text-on-surface-variant">
                <span>No. Tagihan: <strong class="text-on-surface font-semibold">{{ $invoice['invoice_no'] }}</strong></span>
                <span>•</span>
                <span>Pelanggan: <strong class="text-on-surface font-semibold">{{ $invoice['customer_name'] }} ({{ $invoice['customer_id'] }})</strong></span>
                <span id="topStatusBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-caption font-semibold {{ $invoice['status'] === 'LUNAS' ? 'bg-secondary-container text-on-secondary-container' : 'bg-tertiary-container/20 text-tertiary-container' }}">
                    {{ $invoice['status'] }}
                </span>
            </div>
        </div>

        <!-- Top Action Right -->
        <div class="flex flex-wrap items-center gap-space-sm self-start md:self-auto">
            @if($invoice && $invoiceOptions->count() > 1)
                <form method="GET" action="{{ route('catat-pembayaran-tagihan') }}" class="flex items-center gap-2">
                    @if(request()->filled('kembali'))
                        <input type="hidden" name="kembali" value="{{ request('kembali') }}">
                    @endif
                    <select name="invoice_no" onchange="this.form.submit()" class="h-11 pl-3.5 pr-8 bg-surface-container-low text-on-surface font-body-semibold text-body-semibold rounded-lg appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all max-w-[280px]">
                        @foreach($invoiceOptions as $option)
                            <option value="{{ $option['invoice_no'] }}" {{ $invoice['invoice_no'] === $option['invoice_no'] ? 'selected' : '' }}>
                                {{ $option['label'] }}
                            </option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant">expand_more</span>
                </form>
            @endif
            <a class="inline-flex items-center gap-1.5 px-4 h-11 rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface-variant hover:text-on-surface text-body-semibold font-body-semibold transition-colors" href="{{ $returnUrl ?? route('daftar-tunggakan') }}">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Batal &amp; Kembali
            </a>
            <div class="hidden xl:flex items-center gap-2 px-3 h-11 rounded-lg bg-surface-container text-secondary font-caption text-caption">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                Loket Kasir Terhubung SAK-ETAP
            </div>
        </div>
    </div>

    <!-- Main Asymmetric 2-Column Work Surface -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop items-start">
        <!-- LEFT COLUMN: Invoice Ledger Summary (5 cols) -->
        <div class="lg:col-span-5 flex flex-col space-y-space-md">
            <!-- Primary Invoice Card -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md relative overflow-hidden">
                <div class="absolute -right-12 -top-12 w-36 h-36 rounded-full bg-secondary-container/20 pointer-events-none"></div>

                <!-- Card Header Info -->
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-primary-container text-on-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[22px]">receipt_long</span>
                        </div>
                        <div>
                            <p class="font-caption text-caption uppercase text-on-surface-variant font-semibold tracking-wider">Faktur Layanan PAM</p>
                            <p class="font-headline-sm text-headline-sm text-primary">{{ $invoice['invoice_no'] }}</p>
                        </div>
                    </div>
                    <span id="cardStatusBadge" class="px-3 py-1 rounded-full text-caption font-semibold {{ $invoice['status'] === 'LUNAS' ? 'bg-secondary-container text-on-secondary-container' : 'bg-tertiary-container/20 text-tertiary-container' }}">
                        {{ $invoice['status'] }}
                    </span>
                </div>

                <!-- Customer Identity Ledger Box -->
                <div class="p-space-md rounded-lg bg-surface-container-low space-y-2">
                    <div class="flex justify-between items-baseline">
                        <span class="font-caption text-caption text-on-surface-variant">Nama Pelanggan</span>
                        <span class="font-body-semibold text-body-semibold text-on-surface">{{ $invoice['customer_name'] }}</span>
                    </div>
                    <div class="flex justify-between items-baseline">
                        <span class="font-caption text-caption text-on-surface-variant">Nomor Induk / ID</span>
                        <span class="font-body-md text-body-md text-on-surface font-medium">{{ $invoice['customer_id'] }}</span>
                    </div>
                    <div class="flex justify-between items-baseline">
                        <span class="font-caption text-caption text-on-surface-variant">Kontak WhatsApp</span>
                        <span class="font-body-md text-body-md text-on-surface">{{ $invoice['whatsapp'] }}</span>
                    </div>
                    <div class="flex justify-between items-start pt-1">
                        <span class="font-caption text-caption text-on-surface-variant shrink-0">Alamat Pemasangan</span>
                        <span class="font-caption text-caption text-right text-on-surface max-w-[200px]">{{ $invoice['alamat'] }}</span>
                    </div>
                </div>

                <!-- Meter Usage Metering Visualization -->
                <div class="p-space-md rounded-lg bg-surface-container-high/40 space-y-space-sm">
                    <div class="flex justify-between items-center text-caption font-caption text-on-surface-variant">
                        <span>Periode: <strong class="text-on-surface">{{ $invoice['periode'] }}</strong></span>
                        <span class="px-2 py-0.5 rounded bg-surface-container font-semibold text-primary">{{ $invoice['tarif_label'] }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center py-2 bg-surface-container-lowest rounded-lg">
                        <div class="px-2">
                            <span class="font-caption text-caption text-on-surface-variant block">Meter Awal</span>
                            <span class="font-title-md text-title-md text-on-surface font-bold">{{ $invoice['meter_awal'] }} m³</span>
                        </div>
                        <div class="px-2 border-l border-r border-outline-variant/40">
                            <span class="font-caption text-caption text-on-surface-variant block">Meter Akhir</span>
                            <span class="font-title-md text-title-md text-on-surface font-bold">{{ $invoice['meter_akhir'] }} m³</span>
                        </div>
                        <div class="px-2">
                            <span class="font-caption text-caption text-secondary block font-medium">Konsumsi</span>
                            <span class="font-title-md text-title-md text-secondary font-bold">{{ $invoice['konsumsi'] }} m³</span>
                        </div>
                    </div>
                    <p class="font-caption text-caption text-on-surface-variant text-center">{{ $invoice['tier_note'] }}</p>
                </div>

                <!-- Detailed Breakdown -->
                <div class="space-y-space-xs pt-1">
                    <span class="font-caption text-caption uppercase tracking-wider text-on-surface-variant font-semibold">Rincian Komponen Tagihan</span>
                    <div class="space-y-1.5 pt-1">
                        <div class="flex justify-between text-body-md font-body-md text-on-surface">
                            <span class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-secondary">water</span>
                                <span>
                                    Pemakaian Air Bersih
                                    <span class="block font-caption text-caption text-on-surface-variant">{{ $invoice['pemakaian_note'] }}</span>
                                </span>
                            </span>
                            <span class="font-medium">{{ $invoice['biaya_air_formatted'] }}</span>
                        </div>
                        <div class="flex justify-between text-body-md font-body-md text-on-surface">
                            <span class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-secondary">tune</span>
                                <span>
                                    Beban Tetap / Abonemen
                                    <span class="block font-caption text-caption text-on-surface-variant">Biaya tetap bulanan, bukan per m³</span>
                                </span>
                            </span>
                            <span class="font-medium">{{ $invoice['biaya_beban_formatted'] }}</span>
                        </div>
                        <div class="flex justify-between text-body-md font-body-md text-on-surface-variant">
                            <span class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-secondary">update</span>
                                Denda Keterlambatan
                            </span>
                            <span>{{ $invoice['denda_formatted'] }}</span>
                        </div>
                    </div>
                    <p class="font-caption text-caption text-outline pt-1">Total = pemakaian air + beban tetap + denda.</p>
                </div>

                <!-- Total Obligation Box -->
                <div class="p-space-md rounded-xl bg-primary text-on-primary flex items-center justify-between shadow-sm">
                    <div>
                        <span class="font-caption text-caption text-primary-fixed-dim block">Total Kewajiban Pembayaran</span>
                        <span class="font-display-lg text-display-lg tracking-tight font-bold text-on-primary">{{ $invoice['total_formatted'] }}</span>
                    </div>
                    <div class="text-right">
                        <span class="font-caption text-caption text-primary-fixed block">Jatuh Tempo</span>
                        <span class="font-title-md text-title-md font-semibold text-primary-fixed">{{ $invoice['jatuh_tempo'] }}</span>
                        <span class="font-caption text-caption block text-primary-fixed-dim/90">{{ $invoice['sisa_hari'] }}</span>
                    </div>
                </div>
            </div>

            <!-- Quick Ledger Insight / Meter Picture Evidence -->
            <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm space-y-space-sm">
                <div class="flex items-center justify-between">
                    <span class="font-title-md text-title-md text-on-surface font-semibold flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-primary">photo_camera</span>
                        Dokumentasi Fisik Water Meter
                    </span>
                    <span class="font-caption text-caption text-on-surface-variant">{{ $invoice['meter_photo_date'] }}</span>
                </div>
                <div class="flex items-center gap-3 p-2 rounded-lg bg-surface-container-low">
                    <div class="w-16 h-16 rounded-md bg-surface-container overflow-hidden shrink-0 flex items-center justify-center">
                        @if($invoice['meter_photo_url'])
                            <img class="w-full h-full object-cover" alt="Dokumentasi Fisik Water Meter" src="{{ $invoice['meter_photo_url'] }}"/>
                        @else
                            <span class="material-symbols-outlined text-[28px] text-on-surface-variant">water_damage</span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-body-semibold text-body-semibold text-on-surface truncate">{{ $invoice['meter_dial'] }}</p>
                        <p class="font-caption text-caption text-on-surface-variant">{{ $invoice['meter_checker'] }}</p>
                        <p class="font-caption text-caption text-secondary font-medium">{{ $invoice['meter_gps_note'] }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Payment Processing Form & SAK-ETAP Automation Sequence (7 cols) -->
        <div class="lg:col-span-7 flex flex-col space-y-space-md">
            <!-- Interactive Cashier Form Container -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-lg">
                <div class="flex items-center justify-between pb-2 border-b border-surface-container-high/60">
                    <div>
                        <h2 class="font-headline-sm text-headline-sm text-primary">Formulir Kasir Loket BUMDes</h2>
                        <p class="font-caption text-caption text-on-surface-variant">Pencatatan kas masuk tunai loket pelayanan langsung</p>
                    </div>
                    <div class="flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container text-on-surface font-caption text-caption">
                        <span class="material-symbols-outlined text-[16px] text-primary">storefront</span>
                        Loket {{ $profile->nama_bumdes ?? 'BUMDes' }}
                    </div>
                </div>

                <form class="space-y-space-md" id="cashierPaymentForm" method="POST" action="{{ route('catat-pembayaran-tagihan.store') }}" onsubmit="handlePaymentSubmit(event)">
                    @csrf
                    <input type="hidden" name="invoice_no" value="{{ $invoice['invoice_no'] }}"/>

                    <!-- Row 1: Fixed metadata -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-1">Tanggal Pembayaran</label>
                            <div class="relative">
                                <input class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-semibold text-body-semibold cursor-not-allowed" readonly type="text" value="{{ $kasir['tanggal'] }}"/>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">event</span>
                            </div>
                            <span class="font-caption text-caption text-on-surface-variant mt-1 block">Terkunci otomatis ke tanggal operasional aktif</span>
                        </div>
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-1">Metode Penerimaan</label>
                            <div class="relative">
                                <input class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-semibold text-body-semibold cursor-not-allowed" readonly type="text" value="{{ $kasir['metode'] }}"/>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-primary text-[20px]">payments</span>
                            </div>
                            <span class="font-caption text-caption text-on-surface-variant mt-1 block">Sesuai ketentuan transaksi tunai fisik</span>
                        </div>
                    </div>

                    <!-- Row 2: Tendered Amount & Fast Nominal Shortcuts -->
                    <div class="p-space-md rounded-xl bg-surface-container-low space-y-space-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <label class="font-title-md text-title-md text-on-surface font-bold" for="inputBayar">
                                Jumlah Uang Diterima dari Pelanggan
                            </label>
                            <span class="font-caption text-caption text-primary font-medium">Wajib setara atau lebih dari total tagihan</span>
                        </div>

                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-headline-md text-headline-md text-primary font-bold">Rp</span>
                            <input
                                class="w-full h-[52px] pl-14 pr-4 bg-surface-container-lowest text-on-surface font-metric-lg text-metric-lg font-bold rounded-lg focus:outline-none focus:ring-2 focus:ring-primary shadow-sm"
                                id="inputBayar"
                                name="jumlah_bayar"
                                min="{{ $invoice['total_tagihan'] }}"
                                step="500"
                                type="number"
                                value="{{ $paymentRecord['jumlah_bayar'] ?? $invoice['total_tagihan'] }}"
                            />
                        </div>

                        <!-- Fast Shortcut Buttons -->
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <span class="font-caption text-caption text-on-surface-variant font-medium mr-1">Nominal Cepat:</span>
                            <button class="nominal-btn px-3 py-1.5 rounded-lg text-body-semibold font-body-semibold bg-primary text-on-primary transition-all" onclick="setNominal({{ $invoice['total_tagihan'] }})" type="button">
                                Uang Pas: {{ $invoice['total_formatted'] }}
                            </button>
                            <button class="nominal-btn px-3 py-1.5 rounded-lg text-body-semibold font-body-semibold bg-surface-container hover:bg-surface-container-high text-on-surface transition-all" onclick="setNominal(50000)" type="button">
                                Rp 50.000
                            </button>
                            <button class="nominal-btn px-3 py-1.5 rounded-lg text-body-semibold font-body-semibold bg-surface-container hover:bg-surface-container-high text-on-surface transition-all" onclick="setNominal(100000)" type="button">
                                Rp 100.000
                            </button>
                        </div>
                    </div>

                    <!-- Row 3: Change Calculation & Settlement Summary Ribbon -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-space-md rounded-xl bg-surface-container">
                        <div class="flex flex-col">
                            <span class="font-caption text-caption text-on-surface-variant">Total Tagihan</span>
                            <span class="font-title-md text-title-md font-bold text-on-surface">{{ $invoice['total_formatted'] }}</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-caption text-caption text-on-surface-variant">Uang Diterima</span>
                            <span class="font-title-md text-title-md font-bold text-primary" id="previewUangDiterima">{{ $paymentRecord['jumlah_bayar_formatted'] ?? $invoice['total_formatted'] }}</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="font-caption text-caption text-secondary font-semibold">Uang Kembalian</span>
                            <span class="font-title-md text-title-md font-bold text-secondary" id="previewKembalian">{{ $paymentRecord['kembalian_formatted'] ?? 'Rp 0' }}</span>
                        </div>
                    </div>

                    <!-- Row 4: Officer & Ledger Memo -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-1">Petugas Kasir Pengelola</label>
                            <div class="flex items-center gap-2 h-[46px] px-3 rounded-lg bg-surface-container-low text-on-surface">
                                <span class="material-symbols-outlined text-[20px] text-primary">account_circle</span>
                                <span class="font-body-semibold text-body-semibold">{{ $kasir['petugas'] }}</span>
                                <span class="font-caption text-caption text-on-surface-variant">({{ $kasir['jabatan'] }})</span>
                            </div>
                        </div>
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-1">No. Registrasi Kuitansi Calon Terbit</label>
                            <div class="flex items-center justify-between h-[46px] px-3 rounded-lg bg-surface-container-low text-on-surface">
                                <span class="font-body-semibold text-body-semibold text-primary font-mono">{{ $kasir['no_kuitansi'] }}</span>
                                <span class="material-symbols-outlined text-[18px] text-secondary">auto_mode</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block font-label-md text-label-md text-on-surface mb-1" for="keteranganTransaksi">Keterangan Catatan Transaksi Kasir</label>
                        <input
                            class="w-full h-[46px] px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md focus:outline-none focus:ring-1 focus:ring-primary shadow-sm"
                            id="keteranganTransaksi"
                            name="keterangan"
                            type="text"
                            value="{{ $paymentRecord['keterangan'] ?? 'Pelunasan tagihan air bersih PAM Tirta bulan ' . $invoice['periode'] . ' an. ' . $invoice['customer_name'] }}"
                        />
                    </div>

                    <!-- SAK-ETAP Dual Accounting Automation Pipeline Visualizer -->
                    <div class="p-space-md rounded-xl bg-surface-container-low space-y-space-sm">
                        <div class="flex items-center justify-between">
                            <span class="font-title-md text-title-md text-primary font-bold flex items-center gap-2">
                                <span class="material-symbols-outlined text-[20px] text-primary">sync_saved_locally</span>
                                Rangkaian Otomasi Akuntansi &amp; Kas (SAK-ETAP)
                            </span>
                            <span class="font-caption text-caption px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-semibold">Real-Time Sync</span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant">Begitu Anda menekan tombol simpan, sistem secara simultan menjalankan 5 alur tata kelola akuntansi desa:</p>

                        <div class="space-y-2 pt-1 font-caption text-caption">
                            <div class="flex items-start gap-2.5 p-2 rounded-lg bg-surface-container-lowest">
                                <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">check_circle</span>
                                <div class="flex-1">
                                    <strong class="text-on-surface font-semibold">1. Pembaruan Status Tagihan:</strong>
                                    <span class="text-on-surface-variant"> Status faktur {{ $invoice['invoice_no'] }} berubah menjadi <span class="text-secondary font-bold">LUNAS</span> dan sisa saldo menjadi Rp 0.</span>
                                </div>
                            </div>

                            <div class="flex items-start gap-2.5 p-2 rounded-lg bg-surface-container-lowest">
                                <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">print</span>
                                <div class="flex-1">
                                    <strong class="text-on-surface font-semibold">2. Penerbitan Kuitansi Resmi:</strong>
                                    <span class="text-on-surface-variant"> Nomor serial sah <code class="bg-surface-container px-1 py-0.5 rounded font-mono text-primary font-bold">{{ $kasir['no_kuitansi'] }}</code> diterbitkan dengan stempel digital QR validasi kasir.</span>
                                </div>
                            </div>

                            <div class="flex items-start gap-2.5 p-2 rounded-lg bg-surface-container-lowest">
                                <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">account_balance_wallet</span>
                                <div class="flex-1">
                                    <strong class="text-on-surface font-semibold">3. Entri Buku Kas Umum (BKU Kas PAM):</strong>
                                    <span class="text-on-surface-variant"> Transaksi kas unit air sudah dibukukan saat tagihan diterbitkan; pembayaran ini menandai pelunasan sebesar {{ $invoice['total_formatted'] }}.</span>
                                </div>
                            </div>

                            <div class="flex items-start gap-2.5 p-2 rounded-lg bg-surface-container-lowest">
                                <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">menu_book</span>
                                <div class="flex-1">
                                    <strong class="text-on-surface font-semibold">4. Jurnal Ganda Otomatis:</strong>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1 mt-1 text-label-sm font-label-sm bg-surface-container-high/40 p-2 rounded">
                                        <span class="text-primary font-medium">[D] {{ $invoice['coa_debit'] }}: <strong>{{ $invoice['total_formatted'] }}</strong></span>
                                        <span class="text-secondary font-medium">[K] {{ $invoice['coa_credit'] }}: <strong>{{ $invoice['total_formatted'] }}</strong></span>
                                    </div>
                                    <span class="text-on-surface-variant block mt-1">Nominal tagihan tidak diubah saat pembayaran agar tidak terjadi pencatatan ganda dengan modul transaksi keuangan.</span>
                                </div>
                            </div>

                            <div class="flex items-start gap-2.5 p-2 rounded-lg bg-surface-container-lowest">
                                <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">fingerprint</span>
                                <div class="flex-1">
                                    <strong class="text-on-surface font-semibold">5. Rekam Jejak Audit Log Permanen:</strong>
                                    <span class="text-on-surface-variant"> Petugas {{ $kasir['petugas'] }} mencatat pembayaran tanggal {{ $kasir['tanggal'] }} dan menambahkan audit log pada transaksi terkait.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Action Buttons -->
                    <div class="flex flex-col sm:flex-row items-center justify-end gap-space-md pt-2">
                        <a href="{{ route('daftar-tagihan') }}" class="w-full sm:w-auto h-11 px-6 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface text-body-semibold font-body-semibold transition-colors flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                            Batalkan
                        </a>
                        <button class="w-full sm:w-auto h-11 px-8 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-body-semibold font-body-semibold shadow-sm transition-all flex items-center justify-center gap-2 active:scale-[0.99] disabled:opacity-60 disabled:cursor-not-allowed" id="btnSubmitPayment" type="submit" {{ $invoice['status'] === 'LUNAS' ? 'disabled' : '' }}>
                            <span class="material-symbols-outlined text-[20px]">{{ $invoice['status'] === 'LUNAS' ? 'task_alt' : 'receipt' }}</span>
                            {{ $invoice['status'] === 'LUNAS' ? 'Tagihan Sudah Lunas' : 'Simpan & Cetak Struk Kuitansi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Real-Time Modal Success Notification -->
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-primary/40 backdrop-blur-sm hidden p-4" id="paymentSuccessModal">
        <div class="w-full max-w-lg bg-surface-container-lowest rounded-xl shadow-xl overflow-hidden p-space-lg space-y-space-md duration-200">
            <div class="text-center space-y-2">
                <div class="w-16 h-16 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center mx-auto mb-2">
                    <span class="material-symbols-outlined text-[36px]">check_circle</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-primary font-bold">Pembayaran Kasir Berhasil Dicatat!</h3>
                <p class="font-body-md text-body-md text-on-surface-variant">Tagihan <strong>{{ $invoice['invoice_no'] }}</strong> kini berstatus <span class="text-secondary font-bold">LUNAS</span> dan pelunasannya telah dicatat pada sistem keuangan desa.</p>
            </div>

            <!-- Receipt Voucher Digest Card -->
            <div class="p-space-md rounded-lg bg-surface-container space-y-2 font-caption text-caption">
                <div class="flex justify-between">
                    <span class="text-on-surface-variant">Nomor Kuitansi</span>
                    <span class="font-mono font-bold text-primary">{{ $kasir['no_kuitansi'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-on-surface-variant">Nama Pelanggan</span>
                    <span class="font-semibold text-on-surface">{{ $invoice['customer_name'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-on-surface-variant">Total Terbayar</span>
                    <span class="font-bold text-on-surface">{{ $invoice['total_formatted'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-on-surface-variant">Uang Kembalian Kasir</span>
                    <span class="font-semibold text-secondary" id="modalKembalian">{{ $paymentRecord['kembalian_formatted'] ?? 'Rp 0' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-on-surface-variant">Buku Kas &amp; Jurnal</span>
                    <span class="text-primary font-medium">Tercatat ke BKU PAM &amp; Akun 1-101</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-space-sm pt-2">
                <button class="h-11 px-4 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold flex items-center justify-center gap-2 transition-colors" onclick="window.print()" type="button">
                    <span class="material-symbols-outlined text-[18px]">print</span>
                    Cetak Struk Thermal
                </button>
                <button class="h-11 px-4 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold flex items-center justify-center gap-2 transition-colors" onclick="selesaikanPembayaran()" type="button">
                    <span class="material-symbols-outlined text-[18px]">done_all</span>
                    Selesai &amp; Kembali
                </button>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@if($invoice)
@push('scripts')
<script>
    const TOTAL_TAGIHAN = {{ $invoice['total_tagihan'] }};
    const INVOICE_NO = @json($invoice['invoice_no']);
    const inputBayar = document.getElementById('inputBayar');
    const previewUangDiterima = document.getElementById('previewUangDiterima');
    const previewKembalian = document.getElementById('previewKembalian');
    const modalKembalian = document.getElementById('modalKembalian');
    const successModal = document.getElementById('paymentSuccessModal');
    const RETURN_URL = @json($returnUrl ?? route('daftar-tunggakan'));

    function formatIDR(number) {
        return 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function updateCalculations() {
        const val = parseFloat(inputBayar.value) || 0;
        if (val < TOTAL_TAGIHAN) {
            previewUangDiterima.textContent = formatIDR(val);
            previewKembalian.textContent = 'Kurang ' + formatIDR(TOTAL_TAGIHAN - val);
            previewKembalian.className = 'font-title-md text-title-md font-bold text-error';
        } else {
            const kembalian = val - TOTAL_TAGIHAN;
            previewUangDiterima.textContent = formatIDR(val);
            previewKembalian.textContent = formatIDR(kembalian);
            previewKembalian.className = 'font-title-md text-title-md font-bold text-secondary';
            modalKembalian.textContent = formatIDR(kembalian);
        }
    }

    function setNominal(amount) {
        inputBayar.value = amount;
        const buttons = document.querySelectorAll('.nominal-btn');
        buttons.forEach(btn => {
            if (btn.textContent.includes(Number(amount).toLocaleString('id-ID'))) {
                btn.className = 'nominal-btn px-3 py-1.5 rounded-lg text-body-semibold font-body-semibold bg-primary text-on-primary transition-all';
            } else {
                btn.className = 'nominal-btn px-3 py-1.5 rounded-lg text-body-semibold font-body-semibold bg-surface-container hover:bg-surface-container-high text-on-surface transition-all';
            }
        });
        updateCalculations();
    }

    inputBayar?.addEventListener('input', updateCalculations);

    async function handlePaymentSubmit(event) {
        event.preventDefault();
        const val = parseFloat(inputBayar.value) || 0;
        if (val < TOTAL_TAGIHAN) {
            alert('Jumlah uang yang diterima kasir kurang dari total tagihan (' + formatIDR(TOTAL_TAGIHAN) + ').');
            inputBayar.focus();
            return;
        }

        const keterangan = document.getElementById('keteranganTransaksi')?.value || '';

        try {
            const response = await fetch("{{ route('catat-pembayaran-tagihan.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    invoice_no: INVOICE_NO,
                    jumlah_bayar: val,
                    keterangan: keterangan
                })
            });

            const data = await response.json();
            if (!response.ok) {
                alert(data.message || 'Gagal mencatat pembayaran.');
                return;
            }

            if (data.payment && data.payment.kembalian_formatted) {
                modalKembalian.textContent = data.payment.kembalian_formatted;
            }

            const topBadge = document.getElementById('topStatusBadge');
            const cardBadge = document.getElementById('cardStatusBadge');
            if (topBadge) {
                topBadge.textContent = 'LUNAS';
                topBadge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-caption font-semibold bg-secondary-container text-on-secondary-container';
            }
            if (cardBadge) {
                cardBadge.textContent = 'LUNAS';
                cardBadge.className = 'px-3 py-1 rounded-full text-caption font-semibold bg-secondary-container text-on-secondary-container';
            }

            successModal.classList.remove('hidden');
        } catch (err) {
            successModal.classList.remove('hidden');
        }
    }

    function closeSuccessModal() {
        successModal.classList.add('hidden');
    }

    function selesaikanPembayaran() {
        successModal.classList.add('hidden');
        window.location.href = RETURN_URL;
    }
</script>
@endpush
@endif
