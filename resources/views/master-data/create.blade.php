@extends('layouts.app-akun')

@section('title', 'Tambah Data Master Baru (UC-07) - Desa Tirta App')

@section('content')
@php
    $selectedCategory = old('category', 'pelanggan');
    $selectedUnitId = old('unit_usaha_id', $unitUsahas->first()->id ?? 1);
    $selectedStatus = old('status', 'active');
@endphp

<div class="flex flex-col w-full">
    {{-- Flash Notification Banner (Success / Validation Errors) --}}
    @if(session('success'))
        <div id="flashSuccessBanner" class="mb-space-lg p-space-md rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-between gap-space-md shadow-sm">
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-secondary text-[22px]">check_circle</span>
                <span class="font-body-semibold text-body-semibold">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="document.getElementById('flashSuccessBanner').remove()" class="p-1 rounded-lg hover:bg-black/5">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-space-lg p-space-md rounded-xl bg-error-container text-on-error-container flex flex-col gap-1 shadow-sm">
            <div class="flex items-center gap-2 font-body-semibold text-body-semibold">
                <span class="material-symbols-outlined text-[20px]">error</span>
                <span>Terdapat kesalahan pada isian form Data Master:</span>
            </div>
            <ul class="list-disc list-inside font-caption text-caption pl-6">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Top Context Navigation --}}
    <div class="flex flex-wrap items-center justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col gap-space-xs">
            <nav class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant">
                <span>Beranda</span>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span>Konfigurasi BUMDes</span>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('data-master.index') }}" class="hover:text-primary transition-colors">Data Master</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="font-body-semibold text-primary">Tambah Data Master</span>
            </nav>
            <div class="flex items-center gap-space-sm mt-1">
                <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight">Tambah Data Master Baru</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-container text-on-secondary-container">
                    UC-07 Master Data
                </span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Masukkan rincian data pelanggan, produk niaga, atau layanan operasional yang terintegrasi langsung dengan unit usaha BUMDes Tirta Mandiri.
            </p>
        </div>

        <div class="flex items-center gap-space-sm shrink-0">
            <a href="{{ route('data-master.index') }}"
               class="inline-flex items-center gap-2 h-11 px-space-md rounded-lg font-body-semibold text-body-semibold text-on-surface-variant bg-surface-container hover:bg-surface-container-high transition-all">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Kembali ke Data Master
            </a>
            <button type="button"
                    onclick="toggleModalPedoman(true)"
                    class="inline-flex items-center gap-2 h-11 px-space-md rounded-lg font-body-semibold text-body-semibold text-primary bg-primary-fixed hover:bg-primary-fixed-dim transition-all">
                <span class="material-symbols-outlined text-[18px]">history_edu</span>
                Pedoman Standarisasi
            </button>
        </div>
    </div>

    {{-- Main Asymmetric Workspace Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
        {{-- Left Column: Master Form (8 cols) --}}
        <div class="lg:col-span-8 flex flex-col gap-space-lg">
            <form id="masterDataForm"
                  action="{{ route('data-master.store') }}"
                  method="POST"
                  class="bg-surface-container-lowest p-space-xl rounded-xl shadow-[0_4px_20px_rgba(20,30,23,0.04)] flex flex-col gap-space-lg">
                @csrf
                <input type="hidden" name="save_mode" id="saveModeInput" value="publish" />

                {{-- Unit Usaha Assignment & Scope --}}
                <div class="bg-surface-container-low p-space-lg rounded-xl flex flex-col gap-space-sm">
                    <div class="flex items-center justify-between">
                        <label for="unitUsahaSelector" class="font-label-md text-label-md text-on-surface flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-primary text-[18px]">account_balance</span>
                            Unit Usaha Terikat <span class="text-error font-body-semibold">*</span>
                        </label>
                        <span class="font-caption text-caption text-secondary flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                            Isolasi Data Per Unit Aktif
                        </span>
                    </div>
                    <div class="relative">
                        <select id="unitUsahaSelector"
                                name="unit_usaha_id"
                                class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface appearance-none focus:outline-none focus:ring-2 focus:ring-primary shadow-sm cursor-pointer pr-10 @error('unit_usaha_id') ring-2 ring-error @enderror">
                            @foreach($unitUsahas as $unit)
                                <option value="{{ $unit->id }}"
                                        data-slug="{{ $unit->slug }}"
                                        {{ (string) $selectedUnitId === (string) $unit->id ? 'selected' : '' }}>
                                    {{ $unit->name }}@if(!empty($unit->sector_label)) ({{ $unit->sector_label }})@endif
                                </option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-3 pointer-events-none text-outline">unfold_more</span>
                    </div>
                    @error('unit_usaha_id')
                        <span class="font-caption text-caption text-error">{{ $message }}</span>
                    @enderror
                    <div class="flex items-start gap-2 mt-1">
                        <span class="material-symbols-outlined text-[16px] text-outline shrink-0 mt-0.5">info</span>
                        <p class="font-caption text-caption text-on-surface-variant">
                            Data master ini akan diisolasi sesuai arsitektur data multi-unit BUMDes. Transaksi kasir dari unit usaha lain tidak dapat mengakses entitas ini demi akuntabilitas audit pembukuan.
                        </p>
                    </div>
                </div>

                {{-- Entity Type Selector (Segmented Radio Tabs) --}}
                <div class="flex flex-col gap-space-xs">
                    <label class="font-label-md text-label-md text-on-surface">
                        Kategori Jenis Data <span class="text-error font-body-semibold">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-sm bg-surface-container p-1.5 rounded-xl">
                        {{-- Pelanggan Option --}}
                        <label class="cursor-pointer">
                            <input type="radio"
                                   name="category"
                                   value="pelanggan"
                                   onchange="switchTab('pelanggan')"
                                   class="peer sr-only"
                                   {{ $selectedCategory === 'pelanggan' ? 'checked' : '' }} />
                            <div class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-lg font-body-semibold text-body-semibold text-on-surface-variant transition-all peer-checked:bg-primary-container peer-checked:text-on-primary peer-checked:shadow-sm">
                                <span class="material-symbols-outlined text-[20px]">person</span>
                                <span>Pelanggan</span>
                            </div>
                        </label>

                        {{-- Produk Barang Option --}}
                        <label class="cursor-pointer">
                            <input type="radio"
                                   name="category"
                                   value="produk"
                                   onchange="switchTab('produk')"
                                   class="peer sr-only"
                                   {{ $selectedCategory === 'produk' ? 'checked' : '' }} />
                            <div class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-lg font-body-semibold text-body-semibold text-on-surface-variant transition-all peer-checked:bg-primary-container peer-checked:text-on-primary peer-checked:shadow-sm">
                                <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                                <span>Produk Barang</span>
                            </div>
                        </label>

                        {{-- Layanan / Tarif Option --}}
                        <label class="cursor-pointer">
                            <input type="radio"
                                   name="category"
                                   value="layanan"
                                   onchange="switchTab('layanan')"
                                   class="peer sr-only"
                                   {{ $selectedCategory === 'layanan' ? 'checked' : '' }} />
                            <div class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-lg font-body-semibold text-body-semibold text-on-surface-variant transition-all peer-checked:bg-primary-container peer-checked:text-on-primary peer-checked:shadow-sm">
                                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                                <span>Layanan / Jasa</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Core Identity Identifiers (Kode & Nama) --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-space-md">
                    <div class="md:col-span-5 flex flex-col gap-space-xs">
                        <div class="flex items-center justify-between">
                            <label for="entityCode" class="font-label-md text-label-md text-on-surface">
                                Kode Data Unik <span class="text-error font-body-semibold">*</span>
                            </label>
                            <button type="button"
                                    onclick="generateAutoCode()"
                                    class="font-caption text-caption text-primary hover:underline flex items-center gap-0.5">
                                <span class="material-symbols-outlined text-[14px]">auto_fix_high</span> Auto-Kode
                            </button>
                        </div>
                        <div class="relative">
                            <input type="text"
                                   id="entityCode"
                                   name="code"
                                   value="{{ old('code', 'CUST-TRT-0421') }}"
                                   oninput="updateLivePreview()"
                                   required
                                   class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-low font-body-semibold text-body-semibold text-primary tracking-wide focus:outline-none focus:ring-2 focus:ring-primary uppercase shadow-inner @error('code') ring-2 ring-error @enderror" />
                            <span class="material-symbols-outlined absolute right-3 top-3 text-[18px] text-secondary">verified</span>
                        </div>
                        @error('code')
                            <span class="font-caption text-caption text-error">{{ $message }}</span>
                        @else
                            <span class="font-caption text-caption text-on-surface-variant">Sesuai penomoran standar BUMDes Tirta</span>
                        @enderror
                    </div>

                    <div class="md:col-span-7 flex flex-col gap-space-xs">
                        <label for="entityName" class="font-label-md text-label-md text-on-surface">
                            Nama Lengkap / Nama Entitas <span class="text-error font-body-semibold">*</span>
                        </label>
                        <input type="text"
                               id="entityName"
                               name="name"
                               value="{{ old('name', 'Keluarga Bpk. Sastro Wardoyo') }}"
                               oninput="updateLivePreview()"
                               placeholder="Masukkan nama pelanggan, barang, atau layanan"
                               required
                               class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm @error('name') ring-2 ring-error @enderror" />
                        @error('name')
                            <span class="font-caption text-caption text-error">{{ $message }}</span>
                        @else
                            <span class="font-caption text-caption text-on-surface-variant">Nama resmi yang tercantum di faktur atau mutasi kasir</span>
                        @enderror
                    </div>
                </div>

                {{-- Deskripsi & Keterangan --}}
                <div class="flex flex-col gap-space-xs">
                    <label for="entityDesc" class="font-label-md text-label-md text-on-surface">Deskripsi &amp; Catatan Khusus</label>
                    <textarea id="entityDesc"
                              name="description"
                              rows="3"
                              oninput="updateLivePreview()"
                              placeholder="Tuliskan spesifikasi detail, catatan sambungan meteran air, atau ketentuan layanan..."
                              class="w-full p-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm resize-none @error('description') ring-2 ring-error @enderror">{{ old('description', 'Pelanggan jaringan distribusi mata air pipa primer blok barat, zona tekanan gravitasi Dusun Krajan.') }}</textarea>
                    @error('description')
                        <span class="font-caption text-caption text-error">{{ $message }}</span>
                    @enderror
                </div>

                {{-- Dynamic Category Specific Section --}}
                <div class="bg-surface-container-low p-space-lg rounded-xl flex flex-col gap-space-md">
                    <div class="flex items-center gap-space-sm">
                        <div class="w-8 h-8 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shrink-0">
                            <span id="dynamicIcon" class="material-symbols-outlined text-[18px]">contact_page</span>
                        </div>
                        <div>
                            <h2 id="dynamicTitle" class="font-title-md text-title-md text-primary">Informasi Spesifik Pelanggan Air Bersih</h2>
                            <p id="dynamicSubtitle" class="font-caption text-caption text-on-surface-variant">Metadata operasional penagihan dan sambungan meteran pelanggan</p>
                        </div>
                    </div>

                    {{-- Dynamic Panel: Pelanggan --}}
                    <div id="panelPelanggan" class="{{ $selectedCategory === 'pelanggan' ? 'grid' : 'hidden' }} grid-cols-1 md:grid-cols-2 gap-space-md">
                        <div class="flex flex-col gap-space-xs">
                            <label for="custPhone" class="font-label-md text-label-md text-on-surface">Nomor Kontak / WhatsApp</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-3 text-[18px] text-outline">call</span>
                                <input type="tel"
                                       id="custPhone"
                                       name="phone"
                                       value="{{ old('phone', '0812-7890-4412') }}"
                                       oninput="updateLivePreview()"
                                       placeholder="08xx-xxxx-xxxx"
                                       class="w-full h-[46px] pl-10 pr-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm" />
                            </div>
                        </div>

                        <div class="flex flex-col gap-space-xs">
                            <label for="custTarif" class="font-label-md text-label-md text-on-surface">Golongan Tarif Air Bersih *</label>
                            <select id="custTarif"
                                    name="tarif_group"
                                    onchange="updateLivePreview()"
                                    class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm">
                                @foreach($tarifOptions as $tarif)
                                    <option value="{{ $tarif }}" {{ old('tarif_group') === $tarif ? 'selected' : '' }}>
                                        {{ $tarif }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-space-xs">
                            <label for="custMeterId" class="font-label-md text-label-md text-on-surface">Nomor Seri Meteran / ID Perangkat</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-3 text-[18px] text-outline">speed</span>
                                <input type="text"
                                       id="custMeterId"
                                       name="meter_number"
                                       value="{{ old('meter_number', 'MTR-TRT-88219') }}"
                                       oninput="updateLivePreview()"
                                       placeholder="Contoh: MTR-88219"
                                       class="w-full h-[46px] pl-10 pr-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm" />
                            </div>
                        </div>

                        <div class="flex flex-col gap-space-xs">
                            <label for="custAddress" class="font-label-md text-label-md text-on-surface">Alamat Lengkap &amp; RT/RW</label>
                            <div class="relative">
                                <span class="material-symbols-outlined absolute left-3 top-3 text-[18px] text-outline">location_on</span>
                                <input type="text"
                                       id="custAddress"
                                       name="address"
                                       value="{{ old('address', 'Dusun Krajan RT 02 / RW 01') }}"
                                       oninput="updateLivePreview()"
                                       placeholder="Dusun, RT/RW, Patokan rumah"
                                       class="w-full h-[46px] pl-10 pr-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm" />
                            </div>
                        </div>
                    </div>

                    {{-- Dynamic Panel: Produk Barang --}}
                    <div id="panelProduk" class="{{ $selectedCategory === 'produk' ? 'grid' : 'hidden' }} grid-cols-1 md:grid-cols-3 gap-space-md">
                        <div class="flex flex-col gap-space-xs">
                            <label for="prodPrice" class="font-label-md text-label-md text-on-surface">Harga Jual Satuan (Rp) *</label>
                            <input type="number"
                                   id="prodPrice"
                                   name="price"
                                   value="{{ old('price') }}"
                                   oninput="updateLivePreview()"
                                   placeholder="Contoh: 45000"
                                   class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm" />
                        </div>

                        <div class="flex flex-col gap-space-xs">
                            <label for="prodUnit" class="font-label-md text-label-md text-on-surface">Satuan Barang *</label>
                            <select id="prodUnit"
                                    name="unit"
                                    onchange="updateLivePreview()"
                                    class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm">
                                @foreach($productUnits as $unitVal => $unitLabel)
                                    <option value="{{ $unitVal }}" {{ old('unit', 'Pcs') === $unitVal ? 'selected' : '' }}>
                                        {{ $unitLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-space-xs">
                            <label for="prodMinStock" class="font-label-md text-label-md text-on-surface">Stok Minimum Peringatan</label>
                            <input type="number"
                                   id="prodMinStock"
                                   name="min_stock"
                                   value="{{ old('min_stock', 10) }}"
                                   oninput="updateLivePreview()"
                                   placeholder="Contoh: 10"
                                   class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm" />
                        </div>
                    </div>

                    {{-- Dynamic Panel: Layanan / Jasa --}}
                    <div id="panelLayanan" class="{{ $selectedCategory === 'layanan' ? 'grid' : 'hidden' }} grid-cols-1 md:grid-cols-3 gap-space-md">
                        <div class="flex flex-col gap-space-xs">
                            <label for="serviceFee" class="font-label-md text-label-md text-on-surface">Tarif Jasa Pokok (Rp) *</label>
                            <input type="number"
                                   id="serviceFee"
                                   name="service_fee"
                                   value="{{ old('service_fee') }}"
                                   oninput="updateLivePreview()"
                                   placeholder="Contoh: 25000"
                                   class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm" />
                        </div>

                        <div class="flex flex-col gap-space-xs">
                            <label for="serviceAdmin" class="font-label-md text-label-md text-on-surface">Biaya Administrasi Desa</label>
                            <input type="number"
                                   id="serviceAdmin"
                                   name="admin_fee"
                                   value="{{ old('admin_fee', 2500) }}"
                                   oninput="updateLivePreview()"
                                   placeholder="Contoh: 2500"
                                   class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm" />
                        </div>

                        <div class="flex flex-col gap-space-xs">
                            <label for="serviceCycle" class="font-label-md text-label-md text-on-surface">Siklus Satuan Biaya</label>
                            <select id="serviceCycle"
                                    name="billing_cycle"
                                    onchange="updateLivePreview()"
                                    class="w-full h-[46px] px-space-md rounded-lg bg-surface-container-lowest font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary shadow-sm">
                                @foreach($billingCycles as $cycleVal => $cycleLabel)
                                    <option value="{{ $cycleVal }}" {{ old('billing_cycle', 'per Kubik (m³)') === $cycleVal ? 'selected' : '' }}>
                                        {{ $cycleLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Status Keaktifan Radio Switch --}}
                <div class="p-space-md bg-surface-container rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
                    <div class="flex items-center gap-space-sm">
                        <div class="w-10 h-10 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">toggle_on</span>
                        </div>
                        <div>
                            <p class="font-title-md text-title-md text-on-surface">Status Aksesibilitas Data Master</p>
                            <p class="font-caption text-caption text-on-surface-variant">Menentukan ketersediaan entitas dalam form kasir &amp; pencatatan transaksi aktif</p>
                        </div>
                    </div>
                    <div class="inline-flex p-1 bg-surface-container-lowest rounded-lg shadow-sm">
                        <label class="cursor-pointer">
                            <input type="radio"
                                   name="status"
                                   value="active"
                                   onchange="updateStatusPreview('active')"
                                   class="peer sr-only"
                                   {{ $selectedStatus === 'active' ? 'checked' : '' }} />
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-label-md text-label-md text-on-surface-variant peer-checked:bg-secondary-container peer-checked:text-on-secondary-container transition-all">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                Aktif (Siap Transaksi)
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio"
                                   name="status"
                                   value="archived"
                                   onchange="updateStatusPreview('archived')"
                                   class="peer sr-only"
                                   {{ $selectedStatus === 'archived' ? 'checked' : '' }} />
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md font-label-md text-label-md text-on-surface-variant peer-checked:bg-surface-dim peer-checked:text-on-surface transition-all">
                                <span class="w-2 h-2 rounded-full bg-outline"></span>
                                Nonaktif (Arsip)
                            </span>
                        </label>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-space-md pt-space-sm">
                    <button type="button"
                            onclick="history.back()"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 h-11 px-6 rounded-lg font-body-semibold text-body-semibold text-on-surface-variant bg-surface-container hover:bg-surface-container-high transition-all">
                        Batal
                    </button>
                    <div class="flex items-center gap-space-sm w-full sm:w-auto justify-end">
                        <button type="button"
                                onclick="submitWithMode('draft')"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 h-11 px-5 rounded-lg font-body-semibold text-body-semibold text-primary bg-primary-fixed hover:bg-primary-fixed-dim transition-all">
                            <span class="material-symbols-outlined text-[18px]">draft</span>
                            Simpan Draf
                        </button>
                        <button type="submit"
                                onclick="document.getElementById('saveModeInput').value = 'publish'"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 h-11 px-6 rounded-lg font-body-semibold text-body-semibold text-on-primary bg-primary hover:bg-primary-container transition-all shadow-md hover:scale-[0.99] active:scale-[0.97]">
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            Simpan Data Master
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Right Column: Sidebar Validation & Live Simulation (4 cols) --}}
        <div class="lg:col-span-4 flex flex-col gap-space-lg">
            {{-- Live Preview Badge Card --}}
            <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-[0_4px_20px_rgba(20,30,23,0.04)] flex flex-col gap-space-md">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[20px]">preview</span>
                        <h2 class="font-title-md text-title-md text-primary">Live Badge Transaksi</h2>
                    </div>
                    <span class="font-caption text-caption text-secondary flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                        Real-time
                    </span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant">
                    Simulasi visual tampilan kartu saat pengelola mencari data ini di layar kasir, pembuatan faktur rekening, atau entri pembayaran.
                </p>

                {{-- The Simulated Badge --}}
                <div class="p-space-md bg-surface-container rounded-xl flex flex-col gap-space-sm transition-all shadow-sm">
                    <div class="flex items-start justify-between gap-space-sm">
                        <div class="flex items-center gap-2 min-w-0">
                            <div id="previewIconWrap" class="w-9 h-9 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shrink-0">
                                <span id="previewCategoryIcon" class="material-symbols-outlined text-[20px]">person</span>
                            </div>
                            <div class="min-w-0">
                                <h4 id="previewName" class="font-body-semibold text-body-semibold text-on-surface truncate">
                                    {{ old('name', 'Keluarga Bpk. Sastro Wardoyo') }}
                                </h4>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span id="previewCode" class="font-caption text-caption font-semibold text-primary">
                                        {{ old('code', 'CUST-TRT-0421') }}
                                    </span>
                                    <span class="text-outline-variant text-[10px]">&bull;</span>
                                    <span id="previewCategoryTag" class="font-caption text-caption text-on-surface-variant">
                                        Pelanggan Air
                                    </span>
                                </div>
                            </div>
                        </div>
                        <span id="previewStatusBadge"
                              class="inline-flex items-center px-2 py-0.5 rounded-full font-caption text-caption font-semibold {{ $selectedStatus === 'active' ? 'bg-secondary-container text-on-secondary-container' : 'bg-surface-dim text-on-surface-variant' }} shrink-0">
                            {{ $selectedStatus === 'active' ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    {{-- Specific Metadata Preview snippet --}}
                    <div class="bg-surface-container-lowest p-2.5 rounded-lg flex flex-col gap-1 text-on-surface-variant">
                        <div class="flex items-center justify-between font-caption text-caption">
                            <span id="previewSubKey1" class="text-outline">No. Sambungan / Meter:</span>
                            <span id="previewSubVal1" class="font-semibold text-on-surface">MTR-TRT-88219</span>
                        </div>
                        <div class="flex items-center justify-between font-caption text-caption">
                            <span id="previewSubKey2" class="text-outline">Tarif Default:</span>
                            <span id="previewSubVal2" class="font-semibold text-primary">R1 - Rumah Tangga</span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <span class="font-caption text-caption text-outline">Unit Usaha:</span>
                        <span id="previewUnitName" class="font-caption text-caption font-semibold text-on-surface">PAM Tirta Sejahtera</span>
                    </div>
                </div>
            </div>

            {{-- Compliance & Rules Card (UC07 Verification) --}}
            <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-[0_4px_20px_rgba(20,30,23,0.04)] flex flex-col gap-space-md">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-surface-container-high text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">gavel</span>
                    </div>
                    <div>
                        <h2 class="font-title-md text-title-md text-primary">Validasi &amp; Aturan UC07</h2>
                        <p class="font-caption text-caption text-on-surface-variant">Pemeriksaan integritas basis data</p>
                    </div>
                </div>
                <ul class="space-y-3">
                    <li class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">check_circle</span>
                        <div class="flex flex-col">
                            <span class="font-label-md text-label-md text-on-surface">Field Wajib Lengkap</span>
                            <span class="font-caption text-caption text-on-surface-variant">Nama entitas, Kode Unik, dan Unit Usaha tidak boleh kosong.</span>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">check_circle</span>
                        <div class="flex flex-col">
                            <span class="font-label-md text-label-md text-on-surface">Format Penomoran Unik</span>
                            <span class="font-caption text-caption text-on-surface-variant">Mencegah duplikasi data ganda di dalam buku transaksi unit usaha terpilih.</span>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">check_circle</span>
                        <div class="flex flex-col">
                            <span class="font-label-md text-label-md text-on-surface">Isolasi Database Tenant</span>
                            <span class="font-caption text-caption text-on-surface-variant">Terproteksi dalam pembukuan BUMDes Tirta Mandiri ID-5301.</span>
                        </div>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">check_circle</span>
                        <div class="flex flex-col">
                            <span class="font-label-md text-label-md text-on-surface">Kebijakan Soft Delete</span>
                            <span class="font-caption text-caption text-on-surface-variant">Data nonaktif tidak dihapus permanen agar historis kuitansi/faktur lampau tetap valid.</span>
                        </div>
                    </li>
                </ul>
                <div class="p-3 rounded-lg bg-surface-container-low flex items-center gap-2.5 mt-1">
                    <span class="material-symbols-outlined text-secondary text-[20px] shrink-0">verified_user</span>
                    <p class="font-caption text-caption text-on-surface-variant">
                        Data master ini langsung disinkronkan ke server lokal kantor BUMDes saat koneksi daring pulih.
                    </p>
                </div>
            </div>

            {{-- Visual Context Reference Widget --}}
            <div class="relative overflow-hidden rounded-xl bg-primary-container text-on-primary p-space-lg shadow-sm">
                <div class="relative z-10 flex flex-col gap-space-sm">
                    <span class="font-caption text-caption uppercase tracking-wider text-on-primary-container">Panduan Operasional</span>
                    <h4 class="font-headline-sm text-headline-sm leading-snug">Butuh Impor Data Pelanggan Massal?</h4>
                    <p class="font-body-md text-body-md text-on-primary-container">
                        Gunakan fitur impor berkas spreadsheet (.xlsx/.csv) pada menu utama Data Master untuk memasukkan ratusan data meteran air sekaligus.
                    </p>
                    <a href="{{ route('data-master.template-import') }}"
                       class="inline-flex items-center gap-1.5 font-label-md text-label-md text-secondary-fixed hover:underline mt-1">
                        Unduh Format Spreadsheet
                        <span class="material-symbols-outlined text-[16px]">download</span>
                    </a>
                </div>
                <div class="absolute -right-6 -bottom-6 w-32 h-32 rounded-full bg-primary/40 pointer-events-none"></div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Pedoman Standarisasi --}}
<div id="modalPedoman" class="fixed inset-0 z-50 hidden items-center justify-center bg-on-surface/50 backdrop-blur-sm p-4">
    <div class="bg-surface-container-lowest rounded-xl max-w-lg w-full p-space-lg shadow-xl flex flex-col gap-space-md">
        <div class="flex items-center justify-between border-b border-outline-variant/40 pb-3">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">history_edu</span>
                <h3 class="font-title-md text-title-md text-primary">Pedoman Standarisasi Kode BUMDes Tirta</h3>
            </div>
            <button type="button" onclick="toggleModalPedoman(false)" class="p-1 rounded-lg hover:bg-surface-container text-outline">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>
        <div class="space-y-3 font-body-md text-body-md text-on-surface-variant">
            <p>Gunakan awalan kode baku berikut agar memudahkan rekonsiliasi laporan keuangan lintas unit usaha:</p>
            <div class="p-3 rounded-lg bg-surface-container-low space-y-1.5 font-caption text-caption">
                <div><strong class="text-primary">CUST-TRT-XXXX</strong> &rarr; Entitas Pelanggan Air / Mitra Pelanggan</div>
                <div><strong class="text-primary">PROD-TRT-XXXX</strong> &rarr; Produk Barang Niaga / Sembako / Galon</div>
                <div><strong class="text-primary">SRV-TRT-XXXX</strong> &rarr; Layanan Jasa / Pemasangan Baru / Tiket</div>
            </div>
        </div>
        <div class="flex justify-end pt-2">
            <button type="button"
                    onclick="toggleModalPedoman(false)"
                    class="h-10 px-5 rounded-lg font-body-semibold text-body-semibold text-on-primary bg-primary hover:bg-primary-container transition-colors">
                Mengerti
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentCategory = @json($selectedCategory);

    function switchTab(category, autoFillSample = true) {
        currentCategory = category;
        const panelPelanggan = document.getElementById('panelPelanggan');
        const panelProduk = document.getElementById('panelProduk');
        const panelLayanan = document.getElementById('panelLayanan');

        const dynamicTitle = document.getElementById('dynamicTitle');
        const dynamicSubtitle = document.getElementById('dynamicSubtitle');
        const dynamicIcon = document.getElementById('dynamicIcon');

        // Hide all panels
        [panelPelanggan, panelProduk, panelLayanan].forEach(panel => {
            panel.classList.add('hidden');
            panel.classList.remove('grid');
        });

        const codeInput = document.getElementById('entityCode');
        const nameInput = document.getElementById('entityName');

        if (category === 'pelanggan') {
            panelPelanggan.classList.remove('hidden');
            panelPelanggan.classList.add('grid');
            dynamicTitle.innerText = 'Informasi Spesifik Pelanggan Air Bersih';
            dynamicSubtitle.innerText = 'Metadata operasional penagihan dan sambungan meteran pelanggan';
            dynamicIcon.innerText = 'contact_page';
            if (autoFillSample) {
                if (!codeInput.value.includes('CUST')) {
                    codeInput.value = 'CUST-TRT-0421';
                }
                if (nameInput.value === 'Galon Air Tirta Sejahtera 19L' || nameInput.value === 'Jasa Pasang Sambungan Baru (PSB)') {
                    nameInput.value = 'Keluarga Bpk. Sastro Wardoyo';
                }
            }
        } else if (category === 'produk') {
            panelProduk.classList.remove('hidden');
            panelProduk.classList.add('grid');
            dynamicTitle.innerText = 'Spesifikasi Produk Niaga & Inventaris';
            dynamicSubtitle.innerText = 'Penetapan harga jual, ambang stok persediaan, dan takaran';
            dynamicIcon.innerText = 'inventory';
            if (autoFillSample) {
                codeInput.value = 'PROD-TRT-0108';
                nameInput.value = 'Galon Air Tirta Sejahtera 19L';
            }
        } else if (category === 'layanan') {
            panelLayanan.classList.remove('hidden');
            panelLayanan.classList.add('grid');
            dynamicTitle.innerText = 'Struktur Biaya Layanan & Jasa';
            dynamicSubtitle.innerText = 'Ketentuan tarif jasa teknis, biaya administrasi, dan frekuensi billing';
            dynamicIcon.innerText = 'receipt_long';
            if (autoFillSample) {
                codeInput.value = 'SRV-TRT-0044';
                nameInput.value = 'Jasa Pasang Sambungan Baru (PSB)';
            }
        }

        updateLivePreview();
    }

    async function generateAutoCode() {
        const unitId = document.getElementById('unitUsahaSelector').value;
        const codeInput = document.getElementById('entityCode');

        try {
            const url = `{{ route('data-master.generate-code') }}?category=${encodeURIComponent(currentCategory)}&unit_usaha_id=${encodeURIComponent(unitId)}`;
            const response = await fetch(url, {
                headers: { 'Accept': 'application/json' }
            });
            if (response.ok) {
                const data = await response.json();
                codeInput.value = data.code;
                updateLivePreview();
                return;
            }
        } catch (e) {
            // Fallback offline generator
        }

        const randomSuffix = Math.floor(1000 + Math.random() * 9000);
        if (currentCategory === 'pelanggan') {
            codeInput.value = 'CUST-TRT-' + randomSuffix;
        } else if (currentCategory === 'produk') {
            codeInput.value = 'PROD-TRT-' + randomSuffix;
        } else {
            codeInput.value = 'SRV-TRT-' + randomSuffix;
        }
        updateLivePreview();
    }

    function updateStatusPreview(status) {
        const badge = document.getElementById('previewStatusBadge');
        if (status === 'active') {
            badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full font-caption text-caption font-semibold bg-secondary-container text-on-secondary-container shrink-0';
            badge.innerText = 'Aktif';
        } else {
            badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full font-caption text-caption font-semibold bg-surface-dim text-on-surface-variant shrink-0';
            badge.innerText = 'Nonaktif';
        }
    }

    function updateLivePreview() {
        const nameVal = document.getElementById('entityName').value || 'Nama Belum Diisi';
        const codeVal = document.getElementById('entityCode').value || 'KODE-XXX';
        const unitSelector = document.getElementById('unitUsahaSelector');
        const unitName = unitSelector.options[unitSelector.selectedIndex].text;

        document.getElementById('previewName').innerText = nameVal;
        document.getElementById('previewCode').innerText = codeVal.toUpperCase();
        document.getElementById('previewUnitName').innerText = unitName.split('(')[0].trim();

        const catTag = document.getElementById('previewCategoryTag');
        const catIcon = document.getElementById('previewCategoryIcon');
        const subKey1 = document.getElementById('previewSubKey1');
        const subVal1 = document.getElementById('previewSubVal1');
        const subKey2 = document.getElementById('previewSubKey2');
        const subVal2 = document.getElementById('previewSubVal2');

        if (currentCategory === 'pelanggan') {
            catTag.innerText = 'Pelanggan Air';
            catIcon.innerText = 'person';
            subKey1.innerText = 'No. Sambungan / Meter:';
            subVal1.innerText = document.getElementById('custMeterId').value || 'MTR-TRT-000';
            subKey2.innerText = 'Tarif Default:';
            subVal2.innerText = document.getElementById('custTarif').value.split('-')[0].trim();
        } else if (currentCategory === 'produk') {
            catTag.innerText = 'Produk Barang';
            catIcon.innerText = 'inventory_2';
            subKey1.innerText = 'Harga Jual Satuan:';
            const price = document.getElementById('prodPrice').value || '45000';
            subVal1.innerText = 'Rp ' + Number(price).toLocaleString('id-ID');
            subKey2.innerText = 'Satuan / Min Stok:';
            const unit = document.getElementById('prodUnit').value || 'Pcs';
            const minStock = document.getElementById('prodMinStock').value || '10';
            subVal2.innerText = unit + ' (Min: ' + minStock + ')';
        } else if (currentCategory === 'layanan') {
            catTag.innerText = 'Layanan / Jasa';
            catIcon.innerText = 'receipt_long';
            subKey1.innerText = 'Tarif Jasa:';
            const srvFee = document.getElementById('serviceFee').value || '50000';
            subVal1.innerText = 'Rp ' + Number(srvFee).toLocaleString('id-ID');
            subKey2.innerText = 'Siklus Penagihan:';
            subVal2.innerText = document.getElementById('serviceCycle').value;
        }
    }

    function submitWithMode(mode) {
        document.getElementById('saveModeInput').value = mode;
        document.getElementById('masterDataForm').submit();
    }

    function toggleModalPedoman(show) {
        const modal = document.getElementById('modalPedoman');
        if (show) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        } else {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    document.getElementById('unitUsahaSelector').addEventListener('change', updateLivePreview);

    // Sinkronisasi tampilan awal (misalnya saat reload akibat validation error)
    document.addEventListener('DOMContentLoaded', () => {
        switchTab(currentCategory, false);
    });
</script>
@endpush
