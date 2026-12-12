@extends('layouts.app-akun')

@section('title', 'Tambah Transaksi Keuangan')
@section('header_breadcrumb', 'Transaksi Keuangan')

@section('content')
@php
    $selectedTxType = old('tx_type', 'income');
    $selectedUnitUsaha = old('unit_usaha', $defaultUnitName);
    $selectedDate = old('tx_date', $defaultDate);
    $activeCoaList = $coaOptions[$selectedTxType] ?? $coaOptions['income'];
    $selectedCoa = old('coa_selection', $activeCoaList[0]['value']);
    $rawAmount = old('amount', '1.850.000');
    $notesValue = old('notes', 'Pembayaran tagihan air bulanan 15 KK Dusun Krajan periode Oktober 2024 blok B-C');
    $customerValue = old('customer_name', '');
    $customerId = old('customer_id', '');
    $productValue = (string) old('product_id', '');
    $initialUnitId = $unitUsahas[0]['id'] ?? 0;
    $initialCustomers = $masterData[$initialUnitId]['customers'] ?? [];
@endphp

<div class="flex flex-col w-full pb-space-xl">
    <!-- Top Navigation & Action Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col min-w-0">
            <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant mb-1">
                <span>Beranda</span>
                <span class="text-outline-variant">/</span>
                <span>Operasional</span>
                <span class="text-outline-variant">/</span>
                <span>Transaksi Keuangan</span>
                <span class="text-outline-variant">/</span>
                <span class="font-body-semibold text-primary">Tambah Transaksi</span>
            </div>
            <div class="flex flex-wrap items-center gap-space-sm mt-1">
                <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Tambah Transaksi Keuangan</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-container text-on-secondary-container">
                    Catat Transaksi
                </span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant mt-1.5 max-w-3xl">
                Catat transaksi pemasukan atau pengeluaran operasional unit usaha BUMDes Tirta Mandiri Sejahtera. Transaksi akan langsung membentuk jurnal akuntansi otomatis.
            </p>
        </div>
        <div class="shrink-0 flex items-center">
            <a class="inline-flex items-center gap-space-xs px-space-md h-11 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold transition-colors shadow-sm" href="{{ route('transaksi-keuangan.index') }}">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Kembali ke Daftar Transaksi
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-space-lg p-space-md rounded-xl bg-secondary-container text-on-secondary-fixed flex items-start gap-space-sm shadow-sm">
            <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 shrink-0">check_circle</span>
            <div class="flex flex-col">
                <span class="font-body-semibold text-body-semibold">Transaksi tersimpan</span>
                <span class="font-caption text-caption mt-1">{{ session('success') }}</span>
            </div>
        </div>
    @endif

    @if (session('error') || $errors->any())
        <div class="mb-space-lg p-space-md rounded-xl bg-error-container text-on-error-container flex items-start gap-space-sm shadow-sm" id="formAlert">
            <span class="material-symbols-outlined text-[20px] mt-0.5 shrink-0">error</span>
            <div class="flex flex-col">
                <span class="font-body-semibold text-body-semibold">Transaksi belum tersimpan</span>
                <ul class="list-disc list-inside font-caption text-caption mt-1 space-y-0.5">
                    @if (session('error'))
                        <li>{{ session('error') }}</li>
                    @endif
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- 2-Column Responsive Workspace Grid (7 cols main, 5 cols live audit preview) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop items-start">
        <!-- LEFT COLUMN: Main Form Entry (7 cols) -->
        <div class="lg:col-span-7 flex flex-col gap-space-lg">
            <form action="{{ route('transaksi-keuangan.form.store') }}" class="flex flex-col gap-space-lg" enctype="multipart/form-data" id="txForm" method="POST">
                @csrf
                <input id="actionTypeInput" name="action_type" type="hidden" value="posted"/>

                <!-- Step 1: Transaction Type Segmented Toggle -->
                <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
                    <label class="block font-label-md text-label-md text-on-surface mb-space-sm">
                        Jenis Transaksi Keuangan <span class="text-error">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                        <!-- Pemasukan -->
                        <label class="relative flex flex-col p-space-md rounded-xl cursor-pointer transition-all bg-surface-container-low {{ $selectedTxType === 'income' ? 'shadow-sm ring-2 ring-primary' : 'hover:bg-surface-container' }}" id="labelIncome">
                            <input {{ $selectedTxType === 'income' ? 'checked' : '' }} class="sr-only" name="tx_type" onchange="updateTransactionType('income')" type="radio" value="income"/>
                            <div class="flex items-center justify-between mb-space-xs">
                                <div class="flex items-center gap-space-sm">
                                    <div class="w-9 h-9 rounded-lg {{ $selectedTxType === 'income' ? 'bg-primary text-on-primary' : 'bg-surface-container-high text-on-surface-variant' }} flex items-center justify-center" id="iconIncomeWrap">
                                        <span class="material-symbols-outlined text-[20px]">south_west</span>
                                    </div>
                                    <span class="font-title-md text-title-md text-on-surface">Pemasukan (Cash In)</span>
                                </div>
                                <span class="material-symbols-outlined {{ $selectedTxType === 'income' ? 'text-primary' : 'text-outline-variant' }} text-[20px]" id="badgeIncomeCheck" style="font-variation-settings: 'FILL' 1;">
                                    {{ $selectedTxType === 'income' ? 'check_circle' : 'radio_button_unchecked' }}
                                </span>
                            </div>
                            <p class="font-caption text-caption text-on-surface-variant pl-[44px]">
                                Penjualan air, tiket wisata desa, sembako grosir, sewa traktor &amp; mesin
                            </p>
                        </label>

                        <!-- Pengeluaran -->
                        <label class="relative flex flex-col p-space-md rounded-xl cursor-pointer transition-all bg-surface-container-low {{ $selectedTxType === 'expense' ? 'shadow-sm ring-2 ring-tertiary-container' : 'hover:bg-surface-container' }}" id="labelExpense">
                            <input {{ $selectedTxType === 'expense' ? 'checked' : '' }} class="sr-only" name="tx_type" onchange="updateTransactionType('expense')" type="radio" value="expense"/>
                            <div class="flex items-center justify-between mb-space-xs">
                                <div class="flex items-center gap-space-sm">
                                    <div class="w-9 h-9 rounded-lg {{ $selectedTxType === 'expense' ? 'bg-tertiary-container text-on-tertiary' : 'bg-surface-container-high text-on-surface-variant' }} flex items-center justify-center" id="iconExpenseWrap">
                                        <span class="material-symbols-outlined text-[20px]">north_east</span>
                                    </div>
                                    <span class="font-title-md text-title-md text-on-surface">Pengeluaran (Cash Out)</span>
                                </div>
                                <span class="material-symbols-outlined {{ $selectedTxType === 'expense' ? 'text-tertiary-container' : 'text-outline-variant' }} text-[20px]" id="badgeExpenseCheck">
                                    {{ $selectedTxType === 'expense' ? 'check_circle' : 'radio_button_unchecked' }}
                                </span>
                            </div>
                            <p class="font-caption text-caption text-on-surface-variant pl-[44px]">
                                Belanja modal, operasional pompa, gaji staf, perbaikan pipa, pajak desa
                            </p>
                        </label>
                    </div>
                </div>

                <!-- Step 2: Unit Usaha, Tanggal, & Kategori COA -->
                <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
                    <div class="flex items-center justify-between pb-space-xs">
                        <h2 class="font-title-md text-title-md text-on-surface flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-[20px]">account_balance_wallet</span>
                            Atribut Akuntansi &amp; Unit Usaha
                        </h2>
                        <span class="font-caption text-caption text-on-surface-variant">Buku Kas BUMDes 2024</span>
                    </div>

                    <!-- Unit Usaha Dropdown -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-label-md text-label-md text-on-surface" for="unitUsahaSelect">
                                Unit Usaha Terikat <span class="text-error">*</span>
                            </label>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-caption text-caption bg-secondary-container text-on-secondary-container">
                                <span class="w-1.5 h-1.5 rounded-full bg-primary"></span> Status: Aktif
                            </span>
                        </div>
                        <div class="relative">
                            <select class="w-full h-[46px] px-4 pr-10 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary appearance-none cursor-pointer" id="unitUsahaSelect" name="unit_usaha" onchange="updateUnitUsaha(this)">
                                @foreach ($unitUsahas as $unit)
                                    <option {{ $selectedUnitUsaha === $unit['value'] ? 'selected' : '' }} value="{{ $unit['value'] }}" data-unit-id="{{ $unit['id'] }}">
                                        {{ $unit['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="material-symbols-outlined text-on-surface-variant absolute right-3 top-3 pointer-events-none text-[20px]">arrow_drop_down</span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant mt-1.5 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">info</span> Hanya unit usaha aktif dengan SK Desa terverifikasi yang dapat dipilih.
                        </p>
                    </div>

                    <!-- Grid: Tanggal & Chart of Accounts (COA) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md pt-space-xs">
                        <!-- Tanggal Transaksi -->
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="txDate">
                                Tanggal Transaksi <span class="text-error">*</span>
                            </label>
                            <div class="relative">
                                <input class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary cursor-pointer" id="txDate" name="tx_date" onchange="updateDate(this.value)" type="date" value="{{ $selectedDate }}"/>
                            </div>
                            <span class="font-caption text-caption text-on-surface-variant mt-1 block">Default: Tanggal hari kerja operasional</span>
                        </div>

                        <!-- Kategori COA Dinamis -->
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="coaSelect">
                                Kategori Akun <span class="text-error">*</span>
                            </label>
                            <div class="relative">
                                <select class="w-full h-[46px] px-3 pr-9 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary appearance-none cursor-pointer" id="coaSelect" name="coa_selection" onchange="updateCOA(this.value)">
                                    @foreach ($activeCoaList as $coa)
                                        <option {{ $selectedCoa === $coa['value'] ? 'selected' : '' }} value="{{ $coa['value'] }}">
                                            {{ $coa['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="material-symbols-outlined text-on-surface-variant absolute right-2.5 top-3 pointer-events-none text-[20px]">account_tree</span>
                            </div>
                            <span class="font-caption text-caption text-on-surface-variant mt-1 block">Kode bagan akun otomatis terhubung</span>
                        </div>
                    </div>

                    <!-- Step 3: Nominal / Jumlah Transaksi -->
                    <div class="pt-space-xs">
                        <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="txAmount">
                            Nominal Transaksi (Rupiah) <span class="text-error">*</span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="absolute left-4 font-headline-sm text-headline-sm text-primary">Rp</span>
                            <input class="w-full h-12 pl-14 pr-4 rounded-lg bg-surface-container-low text-on-surface font-metric-md text-metric-md focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary tracking-tight font-semibold" id="txAmount" name="amount" oninput="formatAndSyncAmount(this)" placeholder="0" type="text" value="{{ $rawAmount }}"/>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mt-1.5">
                            <p class="font-caption text-caption text-on-surface-variant">
                                Nominal harus angka positif lebih dari 0. Titik pemisah ribuan muncul otomatis; sistem menyimpan angka tanpa titik.
                            </p>
                            <span class="font-caption text-caption text-secondary font-medium" id="terbilangText">
                                Terbilang: Satu Juta Delapan Ratus Lima Puluh Ribu Rupiah
                            </span>
                        </div>
                    </div>

                    <!-- Keterangan Transaksi -->
                    <div class="pt-space-xs">
                        <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="txNotes">
                            Keterangan Transaksi / Rincian Operasional <span class="text-error">*</span>
                        </label>
                        <textarea class="w-full p-3.5 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary leading-relaxed resize-none" id="txNotes" name="notes" oninput="updateNotes(this.value)" placeholder="Tuliskan keterangan detail transaksi desa..." rows="3">{{ $notesValue }}</textarea>
                        <span class="font-caption text-caption text-on-surface-variant mt-1 block">Jelaskan subjek warga, nomor rukun warga (RW), atau keperluan kas terkait.</span>
                    </div>
                </div>

                <!-- Step 4: Metadata Opsional (Pelanggan, Produk, & Unggah Bukti) -->
                <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
                    <div class="flex items-center justify-between pb-space-xs">
                        <h2 class="font-title-md text-title-md text-on-surface flex items-center gap-2">
                            <span class="material-symbols-outlined text-secondary text-[20px]">attachment</span>
                            Entitas Terkait &amp; Dokumen Pendukung (Opsional)
                        </h2>
                        <span class="font-caption text-caption text-on-surface-variant">Kelengkapan Audit</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                        <!-- Pelanggan / Entitas -->
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="txCustomer">Pelanggan / Pihak Ketiga</label>
                            <div class="relative">
                                <input autocomplete="off" class="w-full h-[46px] px-3.5 pr-9 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary" id="txCustomer" list="customerOptions" name="customer_name" oninput="updateCustomer(this.value)" placeholder="Pilih data master atau ketik nama bebas..." type="text" value="{{ $customerValue }}"/>
                                <input id="txCustomerId" name="customer_id" type="hidden" value="{{ $customerId }}"/>
                                <datalist id="customerOptions">
                                    @foreach ($initialCustomers as $customer)
                                        <option value="{{ $customer['label'] }}" data-customer-id="{{ $customer['id'] }}"></option>
                                    @endforeach
                                </datalist>
                                <span class="material-symbols-outlined text-on-surface-variant absolute right-2.5 top-3 text-[18px]">person_search</span>
                            </div>
                            <span class="font-caption text-caption text-on-surface-variant mt-1 block">Data master pelanggan unit terpilih tampil otomatis; isian bebas tetap diperbolehkan.</span>
                        </div>

                        <!-- Produk / Layanan -->
                        <div>
                            <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="txProduct">Katalog Layanan / Produk</label>
                            <div class="relative">
                                <select class="w-full h-[46px] px-3.5 pr-9 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary appearance-none cursor-pointer" id="txProduct" name="product_id" onchange="updateProduct(this.value)">
                                    @foreach ($productOptions as $product)
                                        <option {{ $productValue === (string) $product['value'] ? 'selected' : '' }} value="{{ $product['value'] }}">
                                            {{ $product['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="material-symbols-outlined text-on-surface-variant absolute right-2.5 top-3 pointer-events-none text-[20px]">inventory_2</span>
                            </div>
                            <span class="font-caption text-caption text-on-surface-variant mt-1 block">Kode produk/layanan tidak berubah saat dipilih pada transaksi.</span>
                        </div>
                    </div>

                    <!-- Dropzone Bukti Fisik Nota/Struk -->
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="fileUpload">Bukti Transaksi Fisik / Nota / Kuitansi</label>
                        <div class="relative p-space-lg rounded-xl bg-surface-container-low hover:bg-surface-container transition-all flex flex-col items-center justify-center text-center cursor-pointer group" id="dropzoneBox">
                            <input accept="image/png, image/jpeg, application/pdf" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full" id="fileUpload" name="attachment" onchange="handleFileUpload(this)" type="file"/>
                            <div class="w-12 h-12 rounded-full bg-surface-container-highest group-hover:bg-primary-container text-primary group-hover:text-on-primary flex items-center justify-center transition-colors mb-space-xs">
                                <span class="material-symbols-outlined text-[24px]">cloud_upload</span>
                            </div>
                            <div class="flex flex-col items-center">
                                <span class="font-body-semibold text-body-semibold text-on-surface" id="fileNameLabel">Unggah kuitansi/struk kasir fisik</span>
                                <span class="font-caption text-caption text-on-surface-variant mt-0.5">Mendukung format JPG, PNG, atau PDF (Maksimal 5MB)</span>
                            </div>
                            <div class="mt-space-sm inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-surface-container text-on-surface-variant font-caption text-caption">
                                <span class="material-symbols-outlined text-[14px]">receipt_long</span> OCR Otomatis aktif mendeteksi nomor serial nota
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action CTAs -->
                <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-wrap items-center justify-between gap-space-sm">
                    <button class="h-11 px-space-md rounded-lg bg-surface-container text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface font-body-semibold text-body-semibold transition-colors" onclick="handleCancel()" type="button">
                        Batal
                    </button>
                    <div class="flex items-center gap-space-sm">
                        <button class="h-11 px-space-md rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface font-body-semibold text-body-semibold transition-colors" onclick="handleDraft()" type="button">
                            Simpan Draft
                        </button>
                        <button class="h-11 px-space-lg rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold transition-all active:scale-[0.98] shadow-sm flex items-center gap-2" onclick="handleSaveTransaction()" type="button">
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            Simpan Transaksi
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- RIGHT COLUMN: Live Preview Transaksi & Otomasi Sistem (5 cols) -->
        <div class="lg:col-span-5 flex flex-col gap-space-lg sticky top-[92px]">
            <!-- Card 1: Ringkasan Bukti Transaksi (Sebelum Simpan) -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col relative overflow-hidden">
                <div class="flex items-start justify-between mb-space-md">
                    <div class="flex flex-col">
                        <div class="flex items-center gap-1.5 text-secondary mb-1">
                            <span class="material-symbols-outlined text-[16px]">visibility</span>
                            <span class="font-label-sm text-label-sm uppercase tracking-wider font-semibold">Pratinjau Pembukuan</span>
                        </div>
                        <h3 class="font-headline-sm text-headline-sm text-on-surface">Ringkasan Bukti Transaksi</h3>
                        <span class="font-caption text-caption text-on-surface-variant">Pratinjau sebelum disimpan ke data BUMDes</span>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-surface-container flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-primary text-[22px]">receipt</span>
                    </div>
                </div>

                <!-- Receipt Box Layout -->
                <div class="rounded-xl bg-surface-container-low p-space-md flex flex-col gap-space-sm">
                    <div class="flex items-center justify-between pb-space-sm border-b border-surface-container">
                        <span class="font-caption text-caption text-on-surface-variant">ID Referensi Sistem</span>
                        <span class="font-label-md text-label-md text-primary font-semibold font-mono bg-surface-container-lowest px-2 py-0.5 rounded" id="previewRefCode">
                            {{ $referencePreview }}
                        </span>
                    </div>

                    <!-- Nominal Banner -->
                    <div class="p-space-md rounded-lg bg-surface-container flex items-center justify-between" id="previewCardBanner">
                        <div class="flex flex-col">
                            <span class="font-label-sm text-label-sm text-secondary font-medium" id="previewTxTypeLabel">
                                {{ $selectedTxType === 'income' ? 'Pemasukan Kas (Cash In)' : 'Pengeluaran Kas (Cash Out)' }}
                            </span>
                            <span class="font-metric-lg text-metric-lg {{ $selectedTxType === 'income' ? 'text-primary' : 'text-error' }} tracking-tight font-bold" id="previewAmountDisplay">
                                {{ $selectedTxType === 'income' ? '+ Rp ' : '- Rp ' }}{{ $rawAmount }}
                            </span>
                        </div>
                        <div class="px-2.5 py-1 rounded-full font-label-sm text-label-sm {{ $selectedTxType === 'income' ? 'bg-secondary-container text-on-secondary-container' : 'bg-error-container text-on-error-container' }} font-semibold" id="previewTypeBadge">
                            {{ $selectedTxType === 'income' ? 'Kas Masuk' : 'Kas Keluar' }}
                        </div>
                    </div>

                    <!-- Meta Key-Value Details -->
                    <div class="space-y-2 pt-1">
                        <div class="flex items-center justify-between">
                            <span class="font-caption text-caption text-on-surface-variant">Unit Usaha</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface text-right truncate max-w-[210px]" id="previewUnitUsaha">{{ $selectedUnitUsaha }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-caption text-caption text-on-surface-variant">Tanggal Pembukuan</span>
                            <span class="font-body-md text-body-md text-on-surface" id="previewDate">24 Oktober 2024</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-caption text-caption text-on-surface-variant">Bagan Akun</span>
                            <span class="font-body-md text-body-md text-on-surface text-right truncate max-w-[220px]" id="previewCOA">{{ $selectedCoa }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-caption text-caption text-on-surface-variant">Pencatat Otoritas</span>
                            <div class="flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-primary text-on-primary flex items-center justify-center font-caption text-[10px]">
                                    {{ strtoupper(substr(preg_replace('/^Bpk\.\s*/i', '', $operatorName), 0, 1)) }}
                                </span>
                                <span class="font-body-semibold text-body-semibold text-on-surface">{{ $operatorName }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Memo Preview Note -->
                    <div class="pt-space-xs mt-space-xs border-t border-surface-container">
                        <span class="font-caption text-caption text-on-surface-variant block mb-1">Catatan Transaksi:</span>
                        <p class="font-caption text-caption text-on-surface italic bg-surface-container-lowest p-2.5 rounded-lg" id="previewNotes">
                            "{{ $notesValue }}"
                        </p>
                    </div>
                </div>

                <div class="mt-space-md flex items-center gap-space-xs text-on-surface-variant font-caption text-caption">
                    <span class="material-symbols-outlined text-[16px] text-secondary">verified</span>
                    <span>Nomor nota resmi akan dibuat permanen setelah tombol simpan ditekan.</span>
                </div>
            </div>

            <!-- Card 2: Simulasi Jurnal Otomatis (Double-Entry Balance) -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col">
                <div class="flex items-center justify-between mb-space-sm">
                    <div class="flex items-center gap-space-xs">
                        <span class="material-symbols-outlined text-primary text-[20px]">balance</span>
                        <h3 class="font-title-md text-title-md text-on-surface">Simulasi Jurnal Otomatis</h3>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-container text-on-secondary-container font-semibold" id="journalStatusPill">
                        <span class="material-symbols-outlined text-[14px]">check</span> Seimbang (Balanced)
                    </span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mb-space-md">
                    Sistem pembukuan berpasangan otomatis menetapkan akun debit dan kredit sesuai standar akuntansi BUMDes.
                </p>

                <!-- Mini Ledger Accounting Table -->
                <div class="rounded-xl overflow-hidden bg-surface-container-low">
                    <table class="w-full text-left font-body-md text-body-md">
                        <thead>
                            <tr class="bg-surface-container-high text-on-surface-variant font-caption text-caption uppercase tracking-wider">
                                <th class="py-2.5 px-3">Akun Pembukuan</th>
                                <th class="py-2.5 px-3 text-right">Debit (Rp)</th>
                                <th class="py-2.5 px-3 text-right">Kredit (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="text-on-surface">
                            <!-- Row 1: Debit -->
                            <tr class="hover:bg-surface-container-highest/40 transition-colors">
                                <td class="py-2.5 px-3">
                                    <div class="flex flex-col">
                                        <span class="font-body-semibold text-body-semibold text-on-surface" id="journalDebitName">1-101 | Kas di Tangan</span>
                                        <span class="font-caption text-caption text-on-surface-variant" id="journalDebitSub">Aset Lancar Unit PAM</span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right font-body-semibold text-body-semibold text-on-surface" id="journalDebitAmount">
                                    {{ $rawAmount }}
                                </td>
                                <td class="py-2.5 px-3 text-right text-on-surface-variant font-caption">-</td>
                            </tr>
                            <!-- Row 2: Credit -->
                            <tr class="hover:bg-surface-container-highest/40 transition-colors border-t border-surface-container">
                                <td class="py-2.5 px-3 pl-6">
                                    <div class="flex flex-col">
                                        <span class="font-body-semibold text-body-semibold text-on-surface" id="journalCreditName">4-101 | Pendapatan Air Bersih</span>
                                        <span class="font-caption text-caption text-on-surface-variant" id="journalCreditSub">Pendapatan Operasional</span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-3 text-right text-on-surface-variant font-caption">-</td>
                                <td class="py-2.5 px-3 text-right font-body-semibold text-body-semibold text-on-surface" id="journalCreditAmount">
                                    {{ $rawAmount }}
                                </td>
                            </tr>
                            <!-- Totals row -->
                            <tr class="bg-surface-container font-body-semibold text-body-semibold border-t border-surface-container-high">
                                <td class="py-2.5 px-3 text-on-surface">Total Jurnal Pembukuan</td>
                                <td class="py-2.5 px-3 text-right text-primary font-bold" id="totalDebitCell">Rp {{ $rawAmount }}</td>
                                <td class="py-2.5 px-3 text-right text-primary font-bold" id="totalCreditCell">Rp {{ $rawAmount }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card 3: Kepatuhan Sistem & Audit Trail -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm">
                <div class="flex items-center gap-space-xs">
                    <span class="material-symbols-outlined text-secondary text-[20px]">policy</span>
                    <h3 class="font-title-md text-title-md text-on-surface">Kepatuhan Sistem &amp; Riwayat Audit</h3>
                </div>
                <p class="font-caption text-caption text-on-surface-variant">
                    Pemeriksaan integritas tata kelola otomatis sebelum transaksi dicatat permanen dalam buku induk desa:
                </p>

                <div class="space-y-2 mt-1">
                    <div class="flex items-center gap-space-sm p-2 rounded-lg bg-surface-container-low">
                        <span class="material-symbols-outlined text-primary text-[18px]" id="auditAmountIcon" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                        <div class="flex flex-col">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Validasi Nominal Positif</span>
                            <span class="font-caption text-caption text-on-surface-variant" id="auditAmountDesc">Angka &gt; 0 terverifikasi secara matematis tanpa anomali.</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-space-sm p-2 rounded-lg bg-surface-container-low">
                        <span class="material-symbols-outlined text-primary text-[18px]" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                        <div class="flex flex-col">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Status Unit Usaha Aktif</span>
                            <span class="font-caption text-caption text-on-surface-variant">SK BUMDes Unit PAM berlaku hingga Des 2026.</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-space-sm p-2 rounded-lg bg-surface-container-low">
                        <span class="material-symbols-outlined text-primary text-[18px]" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                        <div class="flex flex-col">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Sinkronisasi Laporan Real-Time</span>
                            <span class="font-caption text-caption text-on-surface-variant">Buku besar, neraca saldo, &amp; laba rugi ter-update otomatis.</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-space-sm p-2 rounded-lg bg-surface-container-low">
                        <span class="material-symbols-outlined text-primary text-[18px]" style="font-variation-settings: 'FILL' 1;">history_edu</span>
                        <div class="flex flex-col">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Audit Log Timestamp</span>
                            <span class="font-caption text-caption text-on-surface-variant">Pengguna: {{ $operatorName }} | IP Desa: {{ request()->ip() ?? '182.253.114.28' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Toast Container -->
    <div class="fixed bottom-6 right-6 z-50 transform translate-y-32 opacity-0 transition-all duration-300 pointer-events-none flex items-center gap-space-md p-space-md rounded-xl bg-primary text-on-primary shadow-xl" id="toastNotification">
        <div class="w-8 h-8 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[18px]">done_all</span>
        </div>
        <div class="flex flex-col">
            <span class="font-body-semibold text-body-semibold" id="toastTitle">{{ session('toast_title', 'Transaksi Berhasil Dicatat!') }}</span>
            <span class="font-caption text-caption text-on-primary-container" id="toastDesc">{{ session('toast_desc', 'Nomor Ref: TRX-TRT-20241024-0089 berhasil terbit ke Buku Besar.') }}</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentTxType = @json($selectedTxType);

    const coaData = @json($coaOptions);
    const coaOptionsIncome = coaData.income;
    const coaOptionsExpense = coaData.expense;

    const unitMasterData = @json($masterData);

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[ch]));
    }

    function selectedUnitId() {
        const select = document.getElementById('unitUsahaSelect');
        const option = select.options[select.selectedIndex];

        return option ? (parseInt(option.dataset.unitId, 10) || 0) : 0;
    }

    function refreshMasterDataOptions(preserveSelection) {
        const unitId = selectedUnitId();
        const data = unitMasterData[unitId] || { customers: [], products: [] };
        const productSelect = document.getElementById('txProduct');
        const previousProduct = preserveSelection ? productSelect.value : '';

        const productOptions = [{ value: '', label: 'Lainnya / Umum' }].concat(
            data.products.map(product => ({ value: String(product.id), label: product.label }))
        );

        productSelect.innerHTML = productOptions
            .map(option => `<option value="${escapeHtml(option.value)}">${escapeHtml(option.label)}</option>`)
            .join('');

        if (previousProduct && productOptions.some(option => option.value === previousProduct)) {
            productSelect.value = previousProduct;
        }

        const datalist = document.getElementById('customerOptions');
        datalist.innerHTML = data.customers
            .map(customer => `<option value="${escapeHtml(customer.label)}" data-customer-id="${customer.id}"></option>`)
            .join('');

        syncCustomerId(document.getElementById('txCustomer').value);
    }

    function syncCustomerId(value) {
        const datalist = document.getElementById('customerOptions');
        const match = Array.from(datalist.options).find(option => option.value === value);

        document.getElementById('txCustomerId').value = match ? match.dataset.customerId : '';
    }

    function numberToTerbilang(nilai) {
        nilai = Math.floor(Math.abs(Number(nilai) || 0));
        if (nilai === 0) return 'Nol Rupiah';

        const huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        function konversi(n) {
            if (n < 12) return huruf[n];
            if (n < 20) return konversi(n - 10) + ' Belas';
            if (n < 100) return konversi(Math.floor(n / 10)) + ' Puluh' + (n % 10 !== 0 ? ' ' + konversi(n % 10) : '');
            if (n < 200) return 'Seratus' + (n % 100 !== 0 ? ' ' + konversi(n % 100) : '');
            if (n < 1000) return konversi(Math.floor(n / 100)) + ' Ratus' + (n % 100 !== 0 ? ' ' + konversi(n % 100) : '');
            if (n < 2000) return 'Seribu' + (n % 1000 !== 0 ? ' ' + konversi(n % 1000) : '');
            if (n < 1000000) return konversi(Math.floor(n / 1000)) + ' Ribu' + (n % 1000 !== 0 ? ' ' + konversi(n % 1000) : '');
            if (n < 1000000000) return konversi(Math.floor(n / 1000000)) + ' Juta' + (n % 1000000 !== 0 ? ' ' + konversi(n % 1000000) : '');
            if (n < 1000000000000) return konversi(Math.floor(n / 1000000000)) + ' Miliar' + (n % 1000000000 !== 0 ? ' ' + konversi(n % 1000000000) : '');
            return konversi(Math.floor(n / 1000000000000)) + ' Triliun' + (n % 1000000000000 !== 0 ? ' ' + konversi(n % 1000000000000) : '');
        }

        return konversi(nilai).trim() + ' Rupiah';
    }

    function updateTransactionType(type) {
        currentTxType = type;
        const labelIncome = document.getElementById('labelIncome');
        const labelExpense = document.getElementById('labelExpense');
        const iconIncomeWrap = document.getElementById('iconIncomeWrap');
        const iconExpenseWrap = document.getElementById('iconExpenseWrap');
        const badgeIncomeCheck = document.getElementById('badgeIncomeCheck');
        const badgeExpenseCheck = document.getElementById('badgeExpenseCheck');

        const previewTxTypeLabel = document.getElementById('previewTxTypeLabel');
        const previewTypeBadge = document.getElementById('previewTypeBadge');
        const previewAmountDisplay = document.getElementById('previewAmountDisplay');

        const coaSelect = document.getElementById('coaSelect');
        const journalDebitName = document.getElementById('journalDebitName');
        const journalDebitSub = document.getElementById('journalDebitSub');
        const journalCreditName = document.getElementById('journalCreditName');
        const journalCreditSub = document.getElementById('journalCreditSub');

        const currentRawAmount = document.getElementById('txAmount').value || '0';

        if (type === 'income') {
            labelIncome.className = 'relative flex flex-col p-space-md rounded-xl cursor-pointer transition-all bg-surface-container-low shadow-sm ring-2 ring-primary';
            labelExpense.className = 'relative flex flex-col p-space-md rounded-xl cursor-pointer transition-all bg-surface-container-low hover:bg-surface-container';

            iconIncomeWrap.className = 'w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center';
            iconExpenseWrap.className = 'w-9 h-9 rounded-lg bg-surface-container-high text-on-surface-variant flex items-center justify-center';

            badgeIncomeCheck.innerText = 'check_circle';
            badgeIncomeCheck.className = 'material-symbols-outlined text-primary text-[20px]';
            badgeExpenseCheck.innerText = 'radio_button_unchecked';
            badgeExpenseCheck.className = 'material-symbols-outlined text-outline-variant text-[20px]';

            previewTxTypeLabel.innerText = 'Pemasukan Kas (Cash In)';
            previewTypeBadge.innerText = 'Kas Masuk';
            previewTypeBadge.className = 'px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-secondary-container text-on-secondary-container font-semibold';
            previewAmountDisplay.className = 'font-metric-lg text-metric-lg text-primary tracking-tight font-bold';
            previewAmountDisplay.innerText = '+ Rp ' + currentRawAmount;

            coaSelect.innerHTML = coaOptionsIncome.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join('');
            document.getElementById('previewCOA').innerText = coaOptionsIncome[0].value;

            journalDebitName.innerText = '1-101 | Kas di Tangan';
            journalDebitSub.innerText = 'Aset Lancar Unit PAM';
            journalCreditName.innerText = coaOptionsIncome[0].journalName;
            journalCreditSub.innerText = 'Pendapatan Operasional';
        } else {
            labelExpense.className = 'relative flex flex-col p-space-md rounded-xl cursor-pointer transition-all bg-surface-container-low shadow-sm ring-2 ring-tertiary-container';
            labelIncome.className = 'relative flex flex-col p-space-md rounded-xl cursor-pointer transition-all bg-surface-container-low hover:bg-surface-container';

            iconExpenseWrap.className = 'w-9 h-9 rounded-lg bg-tertiary-container text-on-tertiary flex items-center justify-center';
            iconIncomeWrap.className = 'w-9 h-9 rounded-lg bg-surface-container-high text-on-surface-variant flex items-center justify-center';

            badgeExpenseCheck.innerText = 'check_circle';
            badgeExpenseCheck.className = 'material-symbols-outlined text-tertiary-container text-[20px]';
            badgeIncomeCheck.innerText = 'radio_button_unchecked';
            badgeIncomeCheck.className = 'material-symbols-outlined text-outline-variant text-[20px]';

            previewTxTypeLabel.innerText = 'Pengeluaran Kas (Cash Out)';
            previewTypeBadge.innerText = 'Kas Keluar';
            previewTypeBadge.className = 'px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-error-container text-on-error-container font-semibold';
            previewAmountDisplay.className = 'font-metric-lg text-metric-lg text-error tracking-tight font-bold';
            previewAmountDisplay.innerText = '- Rp ' + currentRawAmount;

            coaSelect.innerHTML = coaOptionsExpense.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join('');
            document.getElementById('previewCOA').innerText = coaOptionsExpense[0].value;

            journalDebitName.innerText = coaOptionsExpense[0].journalName;
            journalDebitSub.innerText = 'Beban Operasional Unit';
            journalCreditName.innerText = '1-101 | Kas di Tangan (Kredit)';
            journalCreditSub.innerText = 'Pengeluaran Kas Unit';
        }
    }

    function formatAndSyncAmount(input) {
        let val = input.value.replace(/[^0-9]/g, '');
        if (!val) val = '0';
        const numericVal = parseInt(val, 10);
        let formatted = new Intl.NumberFormat('id-ID').format(numericVal);
        input.value = formatted;

        const sign = currentTxType === 'income' ? '+ ' : '- ';
        document.getElementById('previewAmountDisplay').innerText = sign + 'Rp ' + formatted;
        document.getElementById('journalDebitAmount').innerText = formatted;
        document.getElementById('journalCreditAmount').innerText = formatted;
        document.getElementById('totalDebitCell').innerText = 'Rp ' + formatted;
        document.getElementById('totalCreditCell').innerText = 'Rp ' + formatted;
        document.getElementById('terbilangText').innerText = 'Terbilang: ' + numberToTerbilang(numericVal);

        const auditAmountIcon = document.getElementById('auditAmountIcon');
        const auditAmountDesc = document.getElementById('auditAmountDesc');
        if (numericVal > 0) {
            auditAmountIcon.innerText = 'check_circle';
            auditAmountIcon.className = 'material-symbols-outlined text-primary text-[18px]';
            auditAmountDesc.innerText = 'Angka > 0 terverifikasi secara matematis tanpa anomali.';
        } else {
            auditAmountIcon.innerText = 'warning';
            auditAmountIcon.className = 'material-symbols-outlined text-error text-[18px]';
            auditAmountDesc.innerText = 'Nominal Rp 0 tidak valid untuk posting transaksi kas.';
        }
    }

    function updateUnitUsaha(select) {
        document.getElementById('previewUnitUsaha').innerText = select.value;

        // Data master mengikuti unit yang dipilih; entitas lama dikosongkan
        // agar tidak tersimpan pada unit yang berbeda.
        document.getElementById('txCustomer').value = '';
        document.getElementById('txCustomerId').value = '';
        refreshMasterDataOptions(false);
    }

    function updateDate(val) {
        if (!val) return;
        const parts = val.split('-');
        if (parts.length === 3) {
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const mIdx = parseInt(parts[1], 10) - 1;
            const formattedDate = `${parseInt(parts[2], 10)} ${months[mIdx]} ${parts[0]}`;
            document.getElementById('previewDate').innerText = formattedDate;
            document.getElementById('previewRefCode').innerText = `TRX-TRT-${parts[0]}${parts[1]}${parts[2]}-XXXX`;
        }
    }

    function updateCOA(val) {
        document.getElementById('previewCOA').innerText = val;
        const list = currentTxType === 'income' ? coaOptionsIncome : coaOptionsExpense;
        const matched = list.find(item => item.value === val);
        const displayName = matched ? matched.journalName : val;

        if (currentTxType === 'income') {
            document.getElementById('journalCreditName').innerText = displayName;
        } else {
            document.getElementById('journalDebitName').innerText = displayName;
        }
    }

    function updateNotes(val) {
        document.getElementById('previewNotes').innerText = val ? `"${val}"` : '-(Belum ada keterangan)-';
    }

    function updateCustomer(val) {
        syncCustomerId(val);
    }

    function updateProduct(val) {
        // Optional product sync hook
    }

    function handleFileUpload(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            document.getElementById('fileNameLabel').innerText = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
            document.getElementById('dropzoneBox').classList.add('bg-surface-container-high');
        }
    }

    function showNotification(title, desc) {
        const toast = document.getElementById('toastNotification');
        document.getElementById('toastTitle').innerText = title;
        document.getElementById('toastDesc').innerText = desc;

        toast.classList.remove('translate-y-32', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');

        setTimeout(() => {
            toast.classList.remove('translate-y-0', 'opacity-100');
            toast.classList.add('translate-y-32', 'opacity-0');
        }, 4000);
    }

    function handleSaveTransaction() {
        const amount = document.getElementById('txAmount').value.replace(/[^0-9]/g, '');
        const notes = document.getElementById('txNotes').value;
        if (!amount || parseInt(amount, 10) <= 0) {
            alert('Harap masukkan nominal transaksi lebih dari Rp 0!');
            return;
        }
        if (!notes.trim()) {
            alert('Keterangan transaksi wajib diisi!');
            return;
        }
        document.getElementById('actionTypeInput').value = 'posted';
        document.getElementById('txForm').submit();
    }

    function handleDraft() {
        const amount = document.getElementById('txAmount').value.replace(/[^0-9]/g, '');
        const notes = document.getElementById('txNotes').value;
        if (!amount || parseInt(amount, 10) <= 0 || !notes.trim()) {
            showNotification('Draft Lokal Tersimpan', 'Data disimpan sementara di pratinjau sesi.');
            return;
        }
        document.getElementById('actionTypeInput').value = 'draft';
        document.getElementById('txForm').submit();
    }

    function handleCancel() {
        if (confirm('Batalkan pengisian formulir transaksi ini? Data yang belum disimpan akan hilang.')) {
            window.location.href = @json(route('transaksi-keuangan.index'));
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateDate(document.getElementById('txDate').value);
        formatAndSyncAmount(document.getElementById('txAmount'));
        refreshMasterDataOptions(true);

        // Pastikan pesan gagal/berhasil simpan selalu terlihat, termasuk saat
        // browser memulihkan posisi gulir setelah kembali ke formulir.
        const formAlert = document.getElementById('formAlert');
        if (formAlert) {
            formAlert.scrollIntoView({ block: 'center' });
        }

        @if (session('toast_title'))
            showNotification(@json(session('toast_title')), @json(session('toast_desc')));
        @endif
    });
</script>
@endpush
