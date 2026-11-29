@extends('layouts.app-akun')

@section('title', 'Tambah Unit Usaha Baru')
@section('header_section', 'Tata Kelola BUMDes')

@section('content')
@php
    $selectedCategory = old('kategori_usaha', 'air_bersih');
    $selectedStatus = old('status_unit', 'aktif');
    $useTemplate = old('_token') ? old('use_subscription_template') !== null : true;
    $pasangMeteran = old('_token') ? old('pasang_struktur_meteran') !== null : true;

    $categories = [
        [
            'value' => 'air_bersih',
            'data_cat' => 'air',
            'icon' => 'water_drop',
            'title' => 'Air Bersih',
            'desc' => 'Layanan HIPPAM, PAM Desa & meteran perpipaan',
        ],
        [
            'value' => 'perdagangan',
            'data_cat' => 'dagang',
            'icon' => 'shopping_cart',
            'title' => 'Perdagangan',
            'desc' => 'Grosir, minimarket desa, retail sembako',
        ],
        [
            'value' => 'pariwisata',
            'data_cat' => 'wisata',
            'icon' => 'landscape',
            'title' => 'Pariwisata',
            'desc' => 'Wisata alam, waterpark, homestay desa',
        ],
        [
            'value' => 'pertanian',
            'data_cat' => 'tani',
            'icon' => 'agriculture',
            'title' => 'Pertanian',
            'desc' => 'Lumbung pangan, pascapanen, pupuk & bibit',
        ],
        [
            'value' => 'penyewaan',
            'data_cat' => 'sewa',
            'icon' => 'handyman',
            'title' => 'Penyewaan',
            'desc' => 'Alsintan, tenda, gedung serbaguna warga',
        ],
        [
            'value' => 'lainnya',
            'data_cat' => 'lain',
            'icon' => 'category',
            'title' => 'Lainnya',
            'desc' => 'Pengelolaan sampah terpadu & logistik',
        ],
    ];
@endphp

<div class="flex flex-col w-full">
    {{-- Top Navigation & Page Context Header --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col gap-1">
            <nav class="flex items-center gap-2 font-caption text-caption text-on-surface-variant">
                <a class="hover:text-primary transition-colors" href="{{ route('unit-usaha.index') }}">Beranda</a>
                <span>/</span>
                <a class="hover:text-primary transition-colors" href="{{ route('unit-usaha.index') }}">Konfigurasi BUMDes</a>
                <span>/</span>
                <a class="hover:text-primary transition-colors" href="{{ route('unit-usaha.index') }}">Unit Usaha</a>
                <span>/</span>
                <span class="text-primary font-body-semibold">Tambah Unit Usaha</span>
            </nav>
            <div class="flex items-center gap-space-sm mt-1">
                <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight">Tambah Unit Usaha Baru</h1>
                <span class="px-2.5 py-0.5 rounded-full text-label-sm font-label-sm bg-secondary-container text-on-secondary-container">No-Code Config</span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
                Daftarkan unit bisnis operasional baru di bawah naungan BUMDes Tirta Mandiri Sejahtera. Konfigurasi struktur data dan model penagihan siap pakai tanpa rekayasa kode.
            </p>
        </div>

        <div class="flex items-center gap-space-sm shrink-0">
            <a class="inline-flex items-center justify-center gap-2 h-11 px-4 rounded-lg bg-surface-container-high text-on-surface font-body-semibold text-body-semibold hover:bg-surface-variant transition-colors shadow-sm"
               href="{{ route('unit-usaha.index') }}">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Kembali ke Daftar Unit
            </a>
            <button class="inline-flex items-center justify-center gap-2 h-11 px-6 rounded-lg bg-primary-container text-on-primary font-body-semibold text-body-semibold hover:bg-primary transition-all shadow-md active:scale-95"
                    onclick="document.getElementById('form-unit-usaha').requestSubmit()"
                    type="button">
                <span class="material-symbols-outlined text-[18px]">save</span>
                Simpan Unit Usaha
            </button>
        </div>
    </div>

    {{-- Server-side Validation Error Banner --}}
    @if ($errors->any())
        <div class="mb-space-md bg-error-container text-on-error-container p-space-md rounded-xl flex items-start gap-space-sm shadow-sm">
            <span class="material-symbols-outlined text-error text-[22px] mt-0.5">error</span>
            <div>
                <p class="font-body-semibold text-body-semibold">Konfigurasi unit usaha belum dapat disimpan:</p>
                <ul class="list-disc list-inside font-caption text-caption mt-1 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Main Content Grid --}}
    <form action="{{ route('unit-usaha.store') }}"
          class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start"
          id="form-unit-usaha"
          method="POST"
          onsubmit="return handleFormSubmit(event)">
        @csrf

        {{-- Left Column: Core Forms & Ecosystem Template (8 cols) --}}
        <div class="lg:col-span-8 flex flex-col gap-space-lg">
            {{-- Primary Configuration Card --}}
            <div class="bg-surface-container-lowest rounded-xl p-6 md:p-8 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between pb-5 mb-6 bg-surface-container-low/50 -mx-6 md:-mx-8 -mt-6 md:-mt-8 px-6 md:px-8 py-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[22px]">storefront</span>
                        </div>
                        <div>
                            <h2 class="font-title-md text-title-md text-primary">Informasi Pokok Unit Bisnis</h2>
                            <p class="font-caption text-caption text-on-surface-variant">Lengkapi atribut identitas resmi unit usaha desa</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 bg-surface-container-highest/60 px-3 py-1.5 rounded-lg">
                        <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider">KODE SISTEM</span>
                        <span class="font-body-semibold text-body-semibold text-primary font-mono" id="system-code-badge">{{ $nextSystemCode }}</span>
                    </div>
                </div>

                <div class="space-y-6">
                    {{-- Field 1: Nama Unit Usaha --}}
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="font-label-md text-label-md text-on-surface font-semibold flex items-center gap-1" for="nama_unit">
                                Nama Unit Usaha <span class="text-error">*</span>
                            </label>
                            <span class="font-caption text-caption text-on-surface-variant" id="char-counter">{{ mb_strlen(old('nama_unit', '')) }} / 60 Karakter</span>
                        </div>
                        <div class="relative">
                            <input class="w-full h-11 px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm focus:outline-none focus:bg-surface-container-low transition-all pl-11"
                                   id="nama_unit"
                                   maxlength="60"
                                   name="nama_unit"
                                   oninput="validateUnitName(this.value)"
                                   placeholder="Contoh: PAM Tirta Sejahtera"
                                   required
                                   type="text"
                                   value="{{ old('nama_unit') }}"/>
                            <span class="material-symbols-outlined absolute left-3.5 top-2.5 text-on-surface-variant text-[20px]">badge</span>
                            <span class="material-symbols-outlined absolute right-3.5 top-2.5 text-[20px] text-outline-variant" id="name-status-icon">help_outline</span>
                        </div>
                        <div class="flex items-start gap-2 pt-1">
                            <span class="material-symbols-outlined text-[16px] text-on-surface-variant shrink-0 mt-0.5">info</span>
                            <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
                                Nama unit usaha wajib diisi dan harus unik di BUMDes Tirta Mandiri Sejahtera. Duplikat nama pada tenant ini akan otomatis ditolak sistem secara real-time.
                            </p>
                        </div>
                    </div>

                    {{-- Field 2: Kategori Jenis Usaha (Interactive Radio Grid) --}}
                    <div class="space-y-2">
                        <label class="font-label-md text-label-md text-on-surface font-semibold flex items-center gap-1">
                            Kategori Jenis Usaha <span class="text-error">*</span>
                        </label>
                        <p class="font-caption text-caption text-on-surface-variant mb-2">
                            Pilih klaster operasional untuk mengaktivasi arsitektur modul akuntansi dan POS yang bersesuaian:
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach ($categories as $cat)
                                @php $isCatSelected = $selectedCategory === $cat['value']; @endphp
                                <label class="relative flex flex-col p-4 rounded-xl cursor-pointer transition-all {{ $isCatSelected ? 'bg-secondary-container/40 shadow-sm selected-category' : 'bg-surface-container-low' }} hover:bg-secondary-container/40 category-card"
                                       data-cat="{{ $cat['data_cat'] }}">
                                    <input {{ $isCatSelected ? 'checked' : '' }}
                                           class="sr-only"
                                           name="kategori_usaha"
                                           onchange="handleCategoryChange(this.value)"
                                           type="radio"
                                           value="{{ $cat['value'] }}"/>
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="w-8 h-8 rounded-lg {{ $isCatSelected ? 'bg-primary-container text-on-primary' : 'bg-surface-container-high text-on-surface' }} flex items-center justify-center">
                                            <span class="material-symbols-outlined text-[20px]">{{ $cat['icon'] }}</span>
                                        </div>
                                        <span class="status-indicator w-2.5 h-2.5 rounded-full {{ $isCatSelected ? 'bg-primary-container' : 'bg-outline-variant' }}"></span>
                                    </div>
                                    <span class="font-title-md text-title-md text-on-surface font-semibold">{{ $cat['title'] }}</span>
                                    <span class="font-caption text-caption text-on-surface-variant mt-1">{{ $cat['desc'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Field 3: Status Unit Usaha --}}
                    <div class="pt-2">
                        <label class="font-label-md text-label-md text-on-surface font-semibold block mb-2">
                            Status Operasional Unit
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <label class="flex items-start gap-3 p-4 rounded-xl {{ $selectedStatus === 'aktif' ? 'bg-secondary-container/30 shadow-sm selected-status' : 'bg-surface-container-low' }} cursor-pointer transition-all status-card"
                                   id="label-status-aktif">
                                <input {{ $selectedStatus === 'aktif' ? 'checked' : '' }}
                                       class="sr-only"
                                       name="status_unit"
                                       onchange="updateStatusVisual('aktif')"
                                       type="radio"
                                       value="aktif"/>
                                <div class="w-5 h-5 rounded-full {{ $selectedStatus === 'aktif' ? 'bg-primary-container text-on-primary' : 'bg-surface-container-highest text-on-surface-variant' }} flex items-center justify-center shrink-0 mt-0.5"
                                     id="dot-status-aktif">
                                    <span class="material-symbols-outlined text-[14px]">check</span>
                                </div>
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-2">
                                        <span class="font-title-md text-title-md text-on-surface font-semibold">Aktif Operasional</span>
                                        <span class="px-2 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-container text-on-secondary-container">Live</span>
                                    </div>
                                    <span class="font-caption text-caption text-on-surface-variant mt-0.5">
                                        Siap transaksi kasir, input buku kas harian, dan terkoneksi mutasi bank
                                    </span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-4 rounded-xl {{ $selectedStatus === 'nonaktif' ? 'bg-secondary-container/30 shadow-sm selected-status' : 'bg-surface-container-low' }} cursor-pointer transition-all status-card"
                                   id="label-status-nonaktif">
                                <input {{ $selectedStatus === 'nonaktif' ? 'checked' : '' }}
                                       class="sr-only"
                                       name="status_unit"
                                       onchange="updateStatusVisual('nonaktif')"
                                       type="radio"
                                       value="nonaktif"/>
                                <div class="w-5 h-5 rounded-full {{ $selectedStatus === 'nonaktif' ? 'bg-error text-on-error' : 'bg-surface-container-highest text-on-surface-variant' }} flex items-center justify-center shrink-0 mt-0.5"
                                     id="dot-status-nonaktif">
                                    <span class="material-symbols-outlined text-[14px]">close</span>
                                </div>
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-2">
                                        <span class="font-title-md text-title-md text-on-surface font-semibold">Nonaktif / Penangguhan</span>
                                        <span class="px-2 py-0.5 rounded-full font-label-sm text-label-sm bg-surface-variant text-on-surface-variant">Draft</span>
                                    </div>
                                    <span class="font-caption text-caption text-on-surface-variant mt-0.5">
                                        Isolasi transaksi: unit tidak akan tampil di formulir kasir maupun mutasi
                                    </span>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Field 4: Deskripsi & Catatan Operasional --}}
                    <div class="space-y-1.5 pt-2">
                        <div class="flex items-center justify-between">
                            <label class="font-label-md text-label-md text-on-surface font-semibold" for="deskripsi_operasional">
                                Deskripsi &amp; Catatan Operasional <span class="font-caption text-caption text-on-surface-variant font-normal">(Opsional)</span>
                            </label>
                            <span class="font-caption text-caption text-on-surface-variant">PIC &amp; Wilayah Kerja</span>
                        </div>
                        <textarea class="w-full p-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm focus:outline-none focus:bg-surface-container-low transition-all resize-y"
                                  id="deskripsi_operasional"
                                  name="deskripsi_operasional"
                                  placeholder="Contoh: Bertanggung jawab atas pengelolaan sambungan rumah tangga di Dusun Krajan dan Dusun Sukamaju. Koordinator Lapangan: Bpk. Joko (0812-XXXX-XXXX)..."
                                  rows="3">{{ old('deskripsi_operasional') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Feature Ecosystem Card (UC18: Should Requirement - Subscription Template) --}}
            <div class="bg-tertiary-fixed/30 rounded-xl p-6 md:p-7 shadow-sm relative overflow-hidden transition-all duration-300"
                 id="subscription-template-card">
                <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-tertiary-fixed/40 blur-2xl pointer-events-none"></div>

                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-4 relative z-10">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-tertiary-container text-tertiary-fixed flex items-center justify-center shrink-0 shadow-sm">
                            <span class="material-symbols-outlined text-[24px]">electric_meter</span>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold tracking-wider bg-tertiary-container text-tertiary-fixed uppercase">
                                    Fitur Ekosistem (UC18)
                                </span>
                                <span class="flex items-center gap-1 font-caption text-caption text-tertiary font-medium">
                                    <span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span> Otomatisasi
                                </span>
                            </div>
                            <h3 class="font-headline-sm text-headline-sm text-tertiary mt-1">
                                Template Layanan Berlangganan Terotomatisasi
                            </h3>
                        </div>
                    </div>

                    {{-- Master Switch Toggle for Subscription Template --}}
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input {{ $useTemplate ? 'checked' : '' }}
                               class="sr-only peer"
                               id="toggle-subscription-template"
                               name="use_subscription_template"
                               onchange="toggleSubscriptionOptions(this.checked)"
                               type="checkbox"
                               value="1"/>
                        <div class="w-14 h-8 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-surface-container-lowest after:content-[''] after:absolute after:top-[4px] after:left-[4px] after:bg-surface-container-lowest after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-tertiary-container shadow-inner"></div>
                    </label>
                </div>

                <p class="font-body-md text-body-md text-on-tertiary-fixed-variant leading-relaxed mb-5 relative z-10">
                    Dirancang untuk unit usaha berbasis langganan (Air Bersih/HIPPAM/Sampah Bulanan). Sistem akan secara otomatis menginjeksi tabel pelanggan, parameter golongan tarif (R1, R2, Niaga), skema pencatatan angka meter, dan penerbitan nota jatuh tempo berulang.
                </p>

                {{-- Dynamic Extended Configuration (Activated with Template) --}}
                <div class="bg-surface-container-lowest/80 backdrop-blur-sm rounded-xl p-5 space-y-4 shadow-sm relative z-10 {{ $useTemplate ? '' : 'hidden' }}"
                     id="subscription-sub-options">
                    <div class="flex items-start gap-3">
                        <input {{ $pasangMeteran ? 'checked' : '' }}
                               class="w-5 h-5 rounded mt-0.5 accent-primary-container cursor-pointer"
                               id="pasang_struktur_meteran"
                               name="pasang_struktur_meteran"
                               type="checkbox"
                               value="1"/>
                        <div class="flex flex-col">
                            <label class="font-title-md text-title-md text-on-surface cursor-pointer select-none font-semibold" for="pasang_struktur_meteran">
                                Pasang struktur tabel meteran &amp; tarif kelompok air otomatis
                            </label>
                            <span class="font-caption text-caption text-on-surface-variant">
                                Mengintegrasikan skema tarif progresif (0-10 m&sup3;, 11-20 m&sup3;, &gt;20 m&sup3;), denda keterlambatan tanggal 20, dan integrasi WhatsApp gateway tagihan.
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                        <div class="bg-surface-container-low p-3 rounded-lg flex flex-col">
                            <span class="font-caption text-caption text-on-surface-variant">Periode Tagihan</span>
                            <span class="font-body-semibold text-body-semibold text-primary mt-0.5">Bulanan (Tgl 1 - 20)</span>
                        </div>
                        <div class="bg-surface-container-low p-3 rounded-lg flex flex-col">
                            <span class="font-caption text-caption text-on-surface-variant">Metode Catat Meter</span>
                            <span class="font-body-semibold text-body-semibold text-primary mt-0.5">Mobile App Petugas</span>
                        </div>
                        <div class="bg-surface-container-low p-3 rounded-lg flex flex-col">
                            <span class="font-caption text-caption text-on-surface-variant">Status Modul</span>
                            <span class="font-body-semibold text-body-semibold text-secondary mt-0.5 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">check_circle</span> Siap Diterapkan
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Visual Verification & Tenant Meta (4 cols) --}}
        <div class="lg:col-span-4 flex flex-col gap-space-lg">
            {{-- Card: Tenant Context & Bound Institutional Meta --}}
            <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-lg bg-surface-container text-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[22px]">corporate_fare</span>
                    </div>
                    <div>
                        <h3 class="font-title-md text-title-md text-on-surface font-semibold">Lembaga Terikat</h3>
                        <span class="font-caption text-caption text-on-surface-variant">Multi-tenant context</span>
                    </div>
                </div>

                <div class="space-y-3.5 pt-1">
                    <div class="flex items-center justify-between pb-2">
                        <span class="font-caption text-caption text-on-surface-variant">Nama Lembaga</span>
                        <span class="font-body-semibold text-body-semibold text-primary text-right">BUMDes Tirta Mandiri</span>
                    </div>
                    <div class="flex items-center justify-between pb-2">
                        <span class="font-caption text-caption text-on-surface-variant">ID Tenant / Registrasi</span>
                        <span class="font-body-semibold text-body-semibold text-on-surface font-mono bg-surface-container-high px-2 py-0.5 rounded">#BD-2025-089</span>
                    </div>
                    <div class="flex items-center justify-between pb-2">
                        <span class="font-caption text-caption text-on-surface-variant">Status Verifikasi</span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-container text-on-secondary-container">
                            <span class="material-symbols-outlined text-[14px]">verified</span> Terverifikasi
                        </span>
                    </div>

                    {{-- Quota Indicator --}}
                    <div class="bg-surface-container-low rounded-xl p-4 mt-2">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-label-md text-label-md text-on-surface font-medium">Kapasitas Slot Unit Usaha</span>
                            <span class="font-body-semibold text-body-semibold text-primary" id="quota-text">{{ $totalUnits }} / {{ $maxCapacity }} Terpakai</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-surface-container-highest overflow-hidden">
                            <div class="h-full bg-primary rounded-full transition-all duration-500" style="width: {{ $capacityPercentage }}%;"></div>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant mt-2">
                            Sisa {{ $remainingSlots }} alokasi unit usaha baru dapat didaftarkan pada paket registrasi BUMDes aktif Anda.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Card: Realtime System Validation Checklist --}}
            <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-title-md text-title-md text-on-surface font-semibold flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[20px]">fact_check</span>
                        Integritas Data Sistem
                    </h3>
                    <span class="px-2 py-0.5 rounded-full font-label-sm text-label-sm bg-surface-container text-on-surface-variant font-mono" id="validation-score">2/4</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mb-4">
                    Validasi otomatis diterapkan guna mencegah fragmentasi pencatatan pembukuan desa:
                </p>
                <ul class="space-y-3 font-caption text-caption">
                    <li class="flex items-start gap-2.5" id="rule-name">
                        <span class="material-symbols-outlined text-[18px] text-outline-variant shrink-0 mt-0.5" id="icon-rule-name">radio_button_unchecked</span>
                        <div>
                            <span class="font-body-semibold text-body-semibold text-on-surface block">Nama Unit Wajib Diisi</span>
                            <span class="text-on-surface-variant">Minimal 4 karakter alfanumerik tanpa karakter terlarang.</span>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5" id="rule-category">
                        <span class="material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5" id="icon-rule-category">check_circle</span>
                        <div>
                            <span class="font-body-semibold text-body-semibold text-on-surface block">Kategori Jenis Usaha Terpilih</span>
                            <span class="text-on-surface-variant">Kategori menentukan format pelaporan standar Kemendesa.</span>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5" id="rule-unique">
                        <span class="material-symbols-outlined text-[18px] text-outline-variant shrink-0 mt-0.5" id="icon-rule-unique">radio_button_unchecked</span>
                        <div>
                            <span class="font-body-semibold text-body-semibold text-on-surface block">Anti-Duplikasi Lokal Per-Tenant</span>
                            <span class="text-on-surface-variant">Tidak boleh sama dengan unit eksisting dalam BUMDes ini.</span>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5" id="rule-isolation">
                        <span class="material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5">check_circle</span>
                        <div>
                            <span class="font-body-semibold text-body-semibold text-on-surface block">Isolasi Transaksi Keuangan</span>
                            <span class="text-on-surface-variant" id="text-isolation-preview">
                                {{ $selectedStatus === 'aktif'
                                    ? 'Unit operasional berstatus Aktif akan otomatis diregistrasikan ke modul POS.'
                                    : 'Unit dinonaktifkan: Disembunyikan dari modul transaksi kasir dan mutasi bank.' }}
                            </span>
                        </div>
                    </li>
                </ul>
            </div>

            {{-- Quick Action Summary Banner --}}
            <div class="bg-surface-container p-5 rounded-xl flex items-center gap-3">
                <span class="material-symbols-outlined text-primary text-[26px]">tips_and_updates</span>
                <div class="flex flex-col">
                    <span class="font-body-semibold text-body-semibold text-primary">Butuh Pendampingan?</span>
                    <span class="font-caption text-caption text-on-surface-variant">Pusat bantuan SOP konfigurasi Kemendesa tersedia 24/7 untuk perangkat desa.</span>
                </div>
            </div>
        </div>

        {{-- Bottom Full-Width Action Deck --}}
        <div class="lg:col-span-12 bg-surface-container-lowest rounded-xl p-5 shadow-sm mt-2 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-on-surface-variant font-caption text-caption">
                <span class="material-symbols-outlined text-[18px] text-secondary">shield</span>
                <span>Perubahan konfigurasi tersimpan dengan audit log ID pengguna: <strong>{{ auth()->user()->name ?? 'Bpk. Hartono' }}</strong></span>
            </div>
            <div class="flex items-center gap-3 w-full sm:w-auto">
                <a class="flex-1 sm:flex-initial inline-flex items-center justify-center h-11 px-5 rounded-lg bg-surface-container text-on-surface font-body-semibold text-body-semibold hover:bg-surface-container-high transition-colors"
                   href="{{ route('unit-usaha.index') }}">
                    Batal
                </a>
                <button class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 h-11 px-8 rounded-lg bg-primary-container text-on-primary font-body-semibold text-body-semibold hover:bg-primary transition-all shadow-md active:scale-95"
                        type="submit">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    Simpan Unit Usaha
                </button>
            </div>
        </div>
    </form>

    {{-- Notification Toast Container (Dynamic) --}}
    <div class="fixed bottom-6 right-6 z-50 transform {{ session('success') ? 'translate-y-0 opacity-100' : 'translate-y-24 opacity-0' }} transition-all duration-300 pointer-events-none"
         id="toast-notification">
        <div class="flex items-center gap-3 bg-primary text-on-primary px-5 py-3.5 rounded-xl shadow-xl">
            <span class="material-symbols-outlined text-secondary-container">check_circle</span>
            <span class="font-body-semibold text-body-semibold" id="toast-message">
                {{ session('success', 'Unit usaha berhasil dikonfigurasi!') }}
            </span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Existing registered units in this tenant for real-time duplicate checking
    const existingUnits = @json($existingUnitNames);

    let isNameValid = false;
    let isNameUnique = false;
    let currentCategory = @json($selectedCategory);

    function validateUnitName(val) {
        const trimmed = val.trim();
        const len = trimmed.length;
        document.getElementById('char-counter').textContent = `${len} / 60 Karakter`;

        const icon = document.getElementById('name-status-icon');
        const iconRuleName = document.getElementById('icon-rule-name');
        const iconRuleUnique = document.getElementById('icon-rule-unique');

        // Rule 1: Min length 4
        if (len >= 4) {
            isNameValid = true;
            iconRuleName.textContent = 'check_circle';
            iconRuleName.className = 'material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5';
        } else {
            isNameValid = false;
            iconRuleName.textContent = 'radio_button_unchecked';
            iconRuleName.className = 'material-symbols-outlined text-[18px] text-outline-variant shrink-0 mt-0.5';
        }

        // Rule 2: Duplicate check per-tenant
        const isDup = existingUnits.includes(trimmed.toLowerCase());
        if (len >= 4 && !isDup) {
            isNameUnique = true;
            iconRuleUnique.textContent = 'check_circle';
            iconRuleUnique.className = 'material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5';
            icon.textContent = 'check_circle';
            icon.className = 'material-symbols-outlined absolute right-3.5 top-2.5 text-[20px] text-secondary';
        } else if (isDup) {
            isNameUnique = false;
            iconRuleUnique.textContent = 'error';
            iconRuleUnique.className = 'material-symbols-outlined text-[18px] text-error shrink-0 mt-0.5';
            icon.textContent = 'error';
            icon.className = 'material-symbols-outlined absolute right-3.5 top-2.5 text-[20px] text-error';
        } else {
            isNameUnique = false;
            iconRuleUnique.textContent = 'radio_button_unchecked';
            iconRuleUnique.className = 'material-symbols-outlined text-[18px] text-outline-variant shrink-0 mt-0.5';
            icon.textContent = 'help_outline';
            icon.className = 'material-symbols-outlined absolute right-3.5 top-2.5 text-[20px] text-outline-variant';
        }

        updateScore();
    }

    function handleCategoryChange(catValue) {
        currentCategory = catValue;
        const cards = document.querySelectorAll('.category-card');
        cards.forEach(card => {
            const radio = card.querySelector('input[type="radio"]');
            const indicator = card.querySelector('.status-indicator');
            const iconBox = card.querySelector('div > div:first-child');
            if (radio.value === catValue) {
                card.classList.add('bg-secondary-container/40', 'shadow-sm');
                card.classList.remove('bg-surface-container-low');
                indicator.className = 'status-indicator w-2.5 h-2.5 rounded-full bg-primary-container';
                iconBox.className = 'w-8 h-8 rounded-lg bg-primary-container text-on-primary flex items-center justify-center';
            } else {
                card.classList.remove('bg-secondary-container/40', 'shadow-sm');
                card.classList.add('bg-surface-container-low');
                indicator.className = 'status-indicator w-2.5 h-2.5 rounded-full bg-outline-variant';
                iconBox.className = 'w-8 h-8 rounded-lg bg-surface-container-high text-on-surface flex items-center justify-center';
            }
        });

        // Auto-reflect or suggest subscription template (UC18)
        const templateCard = document.getElementById('subscription-template-card');
        const toggle = document.getElementById('toggle-subscription-template');
        if (catValue === 'air_bersih') {
            templateCard.classList.remove('opacity-50', 'opacity-90', 'grayscale-[40%]');
            toggle.checked = true;
            toggleSubscriptionOptions(true);
        } else {
            templateCard.classList.add('opacity-90');
        }
    }

    function updateStatusVisual(status) {
        const labelAktif = document.getElementById('label-status-aktif');
        const labelNonaktif = document.getElementById('label-status-nonaktif');
        const dotAktif = document.getElementById('dot-status-aktif');
        const dotNonaktif = document.getElementById('dot-status-nonaktif');
        const isolationText = document.getElementById('text-isolation-preview');

        if (status === 'aktif') {
            labelAktif.classList.add('bg-secondary-container/30', 'shadow-sm');
            labelNonaktif.classList.remove('bg-secondary-container/30', 'shadow-sm');
            dotAktif.className = 'w-5 h-5 rounded-full bg-primary-container text-on-primary flex items-center justify-center shrink-0 mt-0.5';
            dotNonaktif.className = 'w-5 h-5 rounded-full bg-surface-container-highest text-on-surface-variant flex items-center justify-center shrink-0 mt-0.5';
            isolationText.textContent = 'Unit operasional berstatus Aktif akan otomatis diregistrasikan ke modul POS.';
        } else {
            labelNonaktif.classList.add('bg-secondary-container/30', 'shadow-sm');
            labelAktif.classList.remove('bg-secondary-container/30', 'shadow-sm');
            dotNonaktif.className = 'w-5 h-5 rounded-full bg-error text-on-error flex items-center justify-center shrink-0 mt-0.5';
            dotAktif.className = 'w-5 h-5 rounded-full bg-surface-container-highest text-on-surface-variant flex items-center justify-center shrink-0 mt-0.5';
            isolationText.textContent = 'Unit dinonaktifkan: Disembunyikan dari modul transaksi kasir dan mutasi bank.';
        }
    }

    function toggleSubscriptionOptions(enabled) {
        const subOptions = document.getElementById('subscription-sub-options');
        if (enabled) {
            subOptions.classList.remove('hidden');
        } else {
            subOptions.classList.add('hidden');
        }
    }

    function updateScore() {
        let score = 2; // Category & Isolation default active
        if (isNameValid) score++;
        if (isNameUnique) score++;
        document.getElementById('validation-score').textContent = `${score}/4`;
    }

    function handleFormSubmit(event) {
        const nameInput = document.getElementById('nama_unit');
        const nameVal = nameInput.value.trim();

        if (!nameVal || nameVal.length < 4) {
            event.preventDefault();
            alert('Nama Unit Usaha wajib diisi minimal 4 karakter!');
            nameInput.focus();
            return false;
        }

        if (!isNameUnique) {
            event.preventDefault();
            alert('Nama unit usaha "' + nameVal + '" sudah terdaftar pada BUMDes ini. Silakan gunakan nama unit lain.');
            nameInput.focus();
            return false;
        }

        return true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        const nameInput = document.getElementById('nama_unit');
        if (nameInput && nameInput.value.trim().length > 0) {
            validateUnitName(nameInput.value);
        }

        const toast = document.getElementById('toast-notification');
        if (toast && toast.classList.contains('opacity-100')) {
            setTimeout(() => {
                toast.classList.add('translate-y-24', 'opacity-0');
                toast.classList.remove('translate-y-0', 'opacity-100');
            }, 3500);
        }
    });
</script>
@endpush
