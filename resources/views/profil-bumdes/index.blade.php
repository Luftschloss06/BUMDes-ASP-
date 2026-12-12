@extends('layouts.app-akun')

@section('title', 'Profil BUMDes')
@section('header_section', 'Konfigurasi & Usaha')

@section('content')
<div class="flex flex-col w-full space-y-space-lg pb-12">
    {{-- Top Navigation & Action Header --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md">
        <div class="flex flex-col space-y-1">
            <nav class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant">
                <a class="hover:text-primary transition-colors" href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}">Beranda</a>
                <span class="text-outline-variant">/</span>
                <span class="text-on-surface-variant">Konfigurasi BUMDes</span>
                <span class="text-outline-variant">/</span>
                <span class="font-body-semibold text-primary">Profil BUMDes</span>
            </nav>
            <div class="flex items-center gap-3 pt-1">
                <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight">Profil BUMDes</h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                    Terdaftar Kemendesa
                </span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
                Kelola identitas, legalitas, dan informasi operasional {{ $profil->nama_bumdes }} sebagai acuan tunggal dokumen tata kelola desa.
            </p>
        </div>

        {{-- Quick Action Toolbars --}}
        <div class="flex items-center gap-space-sm shrink-0 no-print">
            <button class="h-11 px-4 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold inline-flex items-center gap-2 transition-all shadow-sm active:scale-95"
                    id="btn-print-kop"
                    onclick="triggerKopPreview()"
                    type="button">
                <span class="material-symbols-outlined text-[18px] text-primary">print</span>
                <span>Cetak Kop Surat / Berkas</span>
            </button>
            <button class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold inline-flex items-center gap-2 transition-all shadow-sm active:scale-95"
                    id="btn-toggle-edit"
                    onclick="toggleEditProfileMode()"
                    type="button">
                <span class="material-symbols-outlined text-[18px]">edit_note</span>
                <span id="btn-edit-text">{{ $errors->any() ? 'Tutup Formulir' : 'Edit Profil' }}</span>
            </button>
        </div>
    </div>

    {{-- Notification Banner (Flash Session / Client Toast) --}}
    <div class="{{ session('success') ? '' : 'hidden' }} transform transition-all duration-300 bg-secondary-container text-on-secondary-container p-space-md rounded-xl flex items-center justify-between shadow-sm no-print"
         id="save-toast">
        <div class="flex items-center gap-space-sm">
            <span class="material-symbols-outlined text-secondary text-[22px]">check_circle</span>
            <p class="font-body-semibold text-body-semibold">
                {{ session('success', 'Perubahan data profil BUMDes berhasil disimpan.') }}
            </p>
        </div>
        <button class="p-1 rounded-lg hover:bg-secondary/10"
                onclick="document.getElementById('save-toast').classList.add('hidden')"
                type="button">
            <span class="material-symbols-outlined text-[18px]">close</span>
        </button>
    </div>

    {{-- Validation Error Alert --}}
    @if ($errors->any())
        <div class="bg-error-container text-on-error-container p-space-md rounded-xl flex items-start justify-between shadow-sm no-print">
            <div class="flex items-start gap-space-sm">
                <span class="material-symbols-outlined text-error text-[22px] mt-0.5">error</span>
                <div>
                    <p class="font-body-semibold text-body-semibold">Terdapat kesalahan pada isian formulir:</p>
                    <ul class="list-disc list-inside font-caption text-caption mt-1 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- Main Grid: 12 Columns --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop items-start">
        {{-- LEFT COLUMN: Identity Profile & Collapsible Form (7 Cols) --}}
        <div class="lg:col-span-7 flex flex-col space-y-space-lg">
            {{-- Identity Card (View Mode) --}}
            <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm flex flex-col space-y-6" id="view-mode-card">
                {{-- Card Header with Badges --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 bg-surface-container-low/40 -mx-6 -mt-6 p-6 rounded-t-xl gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-primary-fixed flex items-center justify-center text-primary shrink-0 shadow-sm">
                            <span class="material-symbols-outlined text-[28px]">domain_verification</span>
                        </div>
                        <div>
                            <h2 class="font-headline-sm text-headline-sm text-on-surface">Identitas Resmi BUMDes</h2>
                            <p class="font-caption text-caption text-on-surface-variant">Lembaga Usaha Berbadan Hukum Desa</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm self-start sm:self-auto shadow-sm">
                        <span class="material-symbols-outlined text-[16px] text-secondary">verified</span>
                        {{ $profil->nomor_perdes }}
                    </span>
                </div>

                {{-- Logo & Branding Banner Section --}}
                <div class="flex flex-col sm:flex-row items-center gap-5 p-4 rounded-xl bg-surface-container-low">
                    <div class="relative group w-20 h-20 rounded-xl bg-surface-container-lowest flex items-center justify-center p-2 shadow-sm shrink-0">
                        <img alt="Logo Resmi {{ $profil->nama_bumdes }}"
                             class="w-16 h-16 object-contain"
                             id="img-logo-preview"
                             src="{{ $profil->logo_url }}"/>
                        <div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-primary flex items-center justify-center text-on-primary">
                            <span class="material-symbols-outlined text-[14px]">water_drop</span>
                        </div>
                    </div>
                    <div class="flex-1 text-center sm:text-left min-w-0">
                        <h3 class="font-title-md text-title-md text-on-surface truncate" id="val-preview-heading">
                            {{ $profil->nama_bumdes }}
                        </h3>
                        <p class="font-caption text-caption text-on-surface-variant mt-0.5">
                            {{ $profil->tagline }}
                        </p>
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mt-2">
                            <span class="text-caption font-caption px-2 py-0.5 rounded bg-surface-container-highest text-on-surface-variant">Format: SVG/PNG</span>
                            <span class="text-caption font-caption px-2 py-0.5 rounded bg-surface-container-highest text-on-surface-variant">Rasio 1:1 Transparan</span>
                            <button class="text-label-sm font-label-sm text-primary hover:underline ml-1 no-print"
                                    onclick="toggleEditProfileMode()"
                                    type="button">
                                Ganti Logo
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Key-Value Property List --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-y-5 gap-x-6 pt-1">
                    <div class="flex flex-col space-y-1">
                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Nama Resmi BUMDes</span>
                        <span class="font-body-semibold text-body-semibold text-on-surface" id="val-display-nama">
                            {{ $profil->nama_bumdes }}
                        </span>
                    </div>
                    <div class="flex flex-col space-y-1">
                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Direktur Utama</span>
                        <span class="font-body-semibold text-body-semibold text-on-surface flex items-center gap-1.5" id="val-display-direktur">
                            <span class="material-symbols-outlined text-[16px] text-primary">person</span>
                            <span>{{ $profil->direktur_utama }}</span>
                        </span>
                    </div>
                    <div class="flex flex-col space-y-1">
                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Nama Desa</span>
                        <span class="font-body-semibold text-body-semibold text-on-surface" id="val-display-desa">
                            {{ $profil->nama_desa }}
                        </span>
                    </div>
                    <div class="flex flex-col space-y-1">
                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Kecamatan &amp; Kabupaten</span>
                        <span class="font-body-semibold text-body-semibold text-on-surface" id="val-display-wilayah">
                            {{ $profil->wilayah_singkat }}
                        </span>
                    </div>
                    <div class="col-span-1 md:col-span-2 flex flex-col space-y-1">
                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Alamat Lengkap Balai BUMDes</span>
                        <div class="flex items-start gap-2 text-on-surface">
                            <span class="material-symbols-outlined text-[18px] text-secondary mt-0.5 shrink-0">location_on</span>
                            <span class="font-body-md text-body-md text-on-surface" id="val-display-alamat">
                                {{ $profil->alamat }}
                            </span>
                        </div>
                    </div>
                    <div class="col-span-1 md:col-span-2 flex flex-col space-y-1">
                        <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Nomor Kontak Operasional &amp; Email</span>
                        <div class="flex flex-wrap items-center gap-4 text-on-surface">
                            <div class="flex items-center gap-1.5 font-body-semibold text-body-semibold">
                                <span class="material-symbols-outlined text-[16px] text-primary">call</span>
                                <span id="val-display-kontak">{{ $profil->kontak }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-on-surface-variant font-body-md text-body-md">
                                <span class="material-symbols-outlined text-[16px]">mail</span>
                                <span>{{ $profil->email }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quick Summary Metrics Bar --}}
                <div class="pt-4 border-t-0 bg-surface-container-high/60 -mx-6 -mb-6 p-6 rounded-b-xl grid grid-cols-3 gap-2 text-center">
                    <div class="flex flex-col">
                        <span class="font-caption text-caption text-on-surface-variant">Unit Usaha Aktif</span>
                        <span class="font-metric-md text-metric-md text-primary font-bold">{{ $profil->jumlah_unit_usaha }} Unit</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-caption text-caption text-on-surface-variant">Tahun Berdiri</span>
                        <span class="font-metric-md text-metric-md text-primary font-bold">{{ $profil->tahun_berdiri }}</span>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-caption text-caption text-on-surface-variant">Skor Kepatuhan</span>
                        <span class="font-metric-md text-metric-md text-secondary font-bold">{{ number_format($profil->skor_kepatuhan, 1) }}%</span>
                    </div>
                </div>
            </div>

            {{-- Collapsible Form: Mode Pembaharuan Profil --}}
            <div class="{{ $errors->any() ? '' : 'hidden' }} bg-surface-container-lowest rounded-xl p-6 shadow-md transition-all duration-300 no-print"
                 id="form-edit-section">
                <div class="flex items-center justify-between pb-4 mb-5 border-b-0 bg-primary/5 -mx-6 -mt-6 p-6 rounded-t-xl">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[20px]">edit</span>
                        </div>
                        <div>
                            <h2 class="font-headline-sm text-headline-sm text-primary">Mode Pembaharuan Profil</h2>
                            <p class="font-caption text-caption text-on-surface-variant">Sinkronisasi data identitas ke dokumen resmi</p>
                        </div>
                    </div>
                    <button class="text-on-surface-variant hover:text-on-surface p-1.5 rounded-lg hover:bg-surface-container-high"
                            onclick="toggleEditProfileMode()"
                            type="button">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form action="{{ route('profil-bumdes.update') }}"
                      class="space-y-5"
                      enctype="multipart/form-data"
                      id="profile-form"
                      method="POST">
                    @csrf
                    @method('PUT')

                    {{-- Logo File Upload Preview Area --}}
                    <div class="flex flex-col space-y-2">
                        <label class="font-label-md text-label-md text-on-surface" for="input-logo">Logo Resmi BUMDes (Maks. 2MB)</label>
                        <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-lg bg-surface-container-low">
                            <div class="w-16 h-16 rounded-lg bg-surface-container-lowest flex items-center justify-center p-2 shadow-sm shrink-0 overflow-hidden">
                                <span class="material-symbols-outlined text-[32px] text-outline" id="form-logo-placeholder">photo_library</span>
                                <img alt="Pratinjau Logo Baru" class="hidden w-12 h-12 object-contain" id="form-logo-thumb" src=""/>
                            </div>
                            <div class="flex-1 space-y-1 text-center sm:text-left">
                                <input accept=".png,.svg,.jpg,.jpeg"
                                       class="hidden"
                                       id="input-logo"
                                       name="logo"
                                       onchange="previewFile(this)"
                                       type="file"/>
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-highest hover:bg-surface-dim text-on-surface font-label-md text-label-md cursor-pointer transition-colors"
                                       for="input-logo">
                                    <span class="material-symbols-outlined text-[16px]">upload</span>
                                    Pilih Berkas Logo (.PNG / .SVG)
                                </label>
                                <p class="font-caption text-caption text-on-surface-variant" id="selected-file-name">
                                    Direkomendasikan berkas transparan 512x512 piksel beresolusi tinggi.
                                </p>
                                @error('logo')
                                    <p class="font-caption text-caption text-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Input Fields Grid --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="col-span-1 md:col-span-2 flex flex-col space-y-1.5">
                            <label class="font-label-md text-label-md text-on-surface" for="input-nama-bumdes">Nama Resmi BUMDes *</label>
                            <input class="h-[46px] px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-sm @error('nama_bumdes') ring-2 ring-error @enderror"
                                   id="input-nama-bumdes"
                                   name="nama_bumdes"
                                   oninput="syncLiveKopPreview()"
                                   required
                                   type="text"
                                   value="{{ old('nama_bumdes', $profil->nama_bumdes) }}"/>
                            @error('nama_bumdes')
                                <span class="font-caption text-caption text-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex flex-col space-y-1.5">
                            <label class="font-label-md text-label-md text-on-surface" for="input-direktur">Nama Lengkap Direktur BUMDes (otomatis dari akun direktur)</label>
                            <input class="h-[46px] px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-sm @error('direktur_utama') ring-2 ring-error @enderror"
                                   id="input-direktur"
                                   name="direktur_utama"
                                   readonly
                                   type="text"
                                   value="{{ old('direktur_utama', $profil->direktur_utama) }}"/>
                            @error('direktur_utama')
                                <span class="font-caption text-caption text-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex flex-col space-y-1.5">
                            <label class="font-label-md text-label-md text-on-surface" for="input-desa">Nama Desa Induk *</label>
                            <input class="h-[46px] px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-sm @error('nama_desa') ring-2 ring-error @enderror"
                                   id="input-desa"
                                   name="nama_desa"
                                   oninput="syncLiveKopPreview()"
                                   required
                                   type="text"
                                   value="{{ old('nama_desa', $profil->nama_desa) }}"/>
                            @error('nama_desa')
                                <span class="font-caption text-caption text-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex flex-col space-y-1.5">
                            <label class="font-label-md text-label-md text-on-surface" for="input-kecamatan">Kecamatan *</label>
                            <input class="h-[46px] px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-sm @error('kecamatan') ring-2 ring-error @enderror"
                                   id="input-kecamatan"
                                   name="kecamatan"
                                   oninput="syncLiveKopPreview()"
                                   required
                                   type="text"
                                   value="{{ old('kecamatan', $profil->kecamatan) }}"/>
                            @error('kecamatan')
                                <span class="font-caption text-caption text-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex flex-col space-y-1.5">
                            <label class="font-label-md text-label-md text-on-surface" for="input-kabupaten">Kabupaten / Kota *</label>
                            <input class="h-[46px] px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-sm @error('kabupaten') ring-2 ring-error @enderror"
                                   id="input-kabupaten"
                                   name="kabupaten"
                                   oninput="syncLiveKopPreview()"
                                   required
                                   type="text"
                                   value="{{ old('kabupaten', $profil->kabupaten) }}"/>
                            @error('kabupaten')
                                <span class="font-caption text-caption text-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="col-span-1 md:col-span-2 flex flex-col space-y-1.5">
                            <label class="font-label-md text-label-md text-on-surface" for="input-kontak">Nomor Kontak Operasional (Telepon/WhatsApp)</label>
                            <input class="h-[46px] px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-sm @error('kontak') ring-2 ring-error @enderror"
                                   id="input-kontak"
                                   name="kontak"
                                   oninput="syncLiveKopPreview()"
                                   type="text"
                                   value="{{ old('kontak', $profil->kontak) }}"/>
                            @error('kontak')
                                <span class="font-caption text-caption text-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="col-span-1 md:col-span-2 flex flex-col space-y-1.5">
                            <label class="font-label-md text-label-md text-on-surface" for="input-alamat">Alamat Kantor / Balai BUMDes (otomatis dari data desa)</label>
                            <textarea class="p-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md focus:bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-sm @error('alamat') ring-2 ring-error @enderror"
                                      id="input-alamat"
                                      name="alamat"
                                      readonly
                                      rows="3">{{ old('alamat', $profil->alamat) }}</textarea>
                            @error('alamat')
                                <span class="font-caption text-caption text-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    {{-- Form Buttons --}}
                    <div class="flex items-center justify-end gap-3 pt-3">
                        <button class="h-11 px-5 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold transition-colors"
                                onclick="toggleEditProfileMode()"
                                type="button">
                            Batal
                        </button>
                        <button class="h-11 px-6 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold shadow-sm transition-all active:scale-95 flex items-center gap-2"
                                type="submit">
                            <span class="material-symbols-outlined text-[18px]">check</span>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Historical Verification & Document Badges --}}
            <div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary text-[20px]">policy</span>
                        <span class="font-title-md text-title-md text-on-surface">Legalitas Terarsip</span>
                    </div>
                    <span class="font-label-sm text-label-sm text-on-surface-variant">3 Dokumen Valid</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="p-3 rounded-lg bg-surface-container-low flex flex-col justify-between">
                        <span class="font-label-sm text-label-sm text-on-surface truncate">Perdes Pendirian</span>
                        <span class="font-caption text-caption text-secondary font-semibold mt-1">No. 04 Th {{ $profil->tahun_berdiri }}</span>
                        <span class="font-caption text-caption text-on-surface-variant text-[11px] mt-2">Diresmikan BPD Sukamaju</span>
                    </div>
                    <div class="p-3 rounded-lg bg-surface-container-low flex flex-col justify-between">
                        <span class="font-label-sm text-label-sm text-on-surface truncate">Sertifikat Badan Hukum</span>
                        <span class="font-caption text-caption text-secondary font-semibold mt-1">{{ $profil->nomor_ahu }}</span>
                        <span class="font-caption text-caption text-on-surface-variant text-[11px] mt-2">Kemenkumham RI</span>
                    </div>
                    <div class="p-3 rounded-lg bg-surface-container-low flex flex-col justify-between">
                        <span class="font-label-sm text-label-sm text-on-surface truncate">Nomor Induk Berusaha</span>
                        <span class="font-caption text-caption text-secondary font-semibold mt-1">{{ $profil->nib }}</span>
                        <span class="font-caption text-caption text-on-surface-variant text-[11px] mt-2">Kementerian Investasi/OSS</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIGHT COLUMN: Preview Kop Surat & Operational Status (5 Cols) --}}
        <div class="lg:col-span-5 flex flex-col space-y-space-lg">
            {{-- Interactive Kop Surat Preview Card --}}
            <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm flex flex-col space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[20px]">drafts</span>
                        <h2 class="font-title-md text-title-md text-on-surface">Pratinjau Kop Surat Resmi</h2>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-surface-container-high text-on-surface-variant font-caption text-caption">
                        Render Otomatis
                    </span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant">
                    Tata letak kepala naskah dinas yang otomatis disematkan pada seluruh faktur, nota kuitansi, neraca akuntansi, dan berkas Musdes.
                </p>

                {{-- The Realistic Kop Letterhead Sheet Preview --}}
                <div class="p-5 rounded-xl bg-surface-bright shadow-inner relative overflow-hidden flex flex-col" id="kop-surat-sheet">
                    {{-- Institutional Decorative Top Accent Line --}}
                    <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-primary via-secondary to-primary-container"></div>

                    <div class="flex items-center gap-3.5 pt-2">
                        {{-- Village Logo in Kop --}}
                        <div class="w-14 h-14 rounded-lg bg-surface-container-lowest shadow-sm flex items-center justify-center shrink-0 p-1">
                            <span class="material-symbols-outlined text-[36px] text-primary">water_drop</span>
                        </div>

                        {{-- Formal Typography --}}
                        <div class="flex-1 min-w-0 text-center leading-snug">
                            <div class="font-caption text-caption text-on-surface tracking-wider uppercase" id="kop-preview-kabupaten">
                                PEMERINTAH {{ strtoupper($profil->kabupaten) }}
                            </div>
                            <div class="font-caption text-caption font-semibold text-on-surface uppercase" id="kop-preview-kecamatan-desa">
                                {{ strtoupper($profil->kecamatan) }} - {{ strtoupper($profil->nama_desa) }}
                            </div>
                            <div class="font-title-md text-title-md font-bold text-primary tracking-tight mt-0.5" id="kop-preview-title">
                                BADAN USAHA MILIK DESA "{{ strtoupper(preg_replace('/^BUMDes\s+/i', '', $profil->nama_bumdes)) }}"
                            </div>
                            <div class="font-caption text-caption text-on-surface-variant text-[11px] truncate mt-0.5" id="kop-preview-address">
                                {{ explode(',', $profil->alamat)[0] }}, {{ str_replace('Desa ', '', $profil->nama_desa) }}, {{ str_replace('Kecamatan ', '', $profil->kecamatan) }}, {{ str_replace('Kabupaten ', '', $profil->kabupaten) }} 16720 &bull; Telp: {{ trim(explode('/', $profil->kontak)[0]) }}
                            </div>
                        </div>
                    </div>

                    {{-- Formal Double Lines Divider for Indonesian Letterhead standard --}}
                    <div class="mt-3.5 mb-3 flex flex-col space-y-[2px]">
                        <div class="w-full h-[2px] bg-primary"></div>
                        <div class="w-full h-[0.5px] bg-outline-variant"></div>
                    </div>

                    {{-- Placeholder dummy text of typical administrative letter body --}}
                    <div class="space-y-2 opacity-65 py-1">
                        <div class="flex justify-between font-caption text-caption text-[11px] text-on-surface-variant">
                            <span>Nomor: 014/TMS-SKM/LAP/{{ now()->format('Y') }}</span>
                            <span>{{ str_replace('Desa ', '', $profil->nama_desa) }}, {{ now()->translatedFormat('d F Y') }}</span>
                        </div>
                        <div class="h-2 w-2/5 rounded bg-surface-container-highest"></div>
                        <div class="h-2 w-full rounded bg-surface-container-highest"></div>
                        <div class="h-2 w-4/5 rounded bg-surface-container-highest"></div>
                    </div>

                    <div class="mt-4 pt-3 flex items-center justify-between text-caption font-caption text-on-surface-variant bg-surface-container-low px-3 py-2 rounded-lg no-print">
                        <span class="flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-secondary">verified_user</span>
                            Format Standar Kemendesa
                        </span>
                        <a class="text-primary hover:underline font-label-sm text-label-sm"
                           href="{{ route('profil-bumdes.cetak-kop') }}"
                           target="_blank">
                            Unduh Template
                        </a>
                    </div>
                </div>
            </div>

            {{-- Informasi Status & Akun Pengelola --}}
            <div class="bg-surface-container-lowest rounded-xl p-6 shadow-sm flex flex-col space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-title-md text-title-md text-on-surface">Informasi Status &amp; Akses Kelola</h2>
                    <span class="w-2.5 h-2.5 rounded-full bg-secondary-container"></span>
                </div>
                <div class="space-y-3">
                    <div class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low">
                        <span class="material-symbols-outlined text-[20px] text-secondary mt-0.5">verified</span>
                        <div class="flex flex-col min-w-0">
                            <span class="font-label-sm text-label-sm text-on-surface-variant">Status Badan Hukum</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface">{{ $profil->status_badan_hukum }}</span>
                            <span class="font-caption text-caption text-secondary mt-0.5">Terdaftar resmi pada data Kemendesa PDTT</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low">
                        <span class="material-symbols-outlined text-[20px] text-primary mt-0.5">fingerprint</span>
                        <div class="flex flex-col min-w-0">
                            <span class="font-label-sm text-label-sm text-on-surface-variant">Nomor Induk Berusaha (NIB)</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface font-mono">{{ $profil->nib }}</span>
                            <span class="font-caption text-caption text-on-surface-variant mt-0.5">Klasifikasi Usaha Baku: {{ $profil->kbli }}</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low">
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant mt-0.5">account_circle</span>
                        <div class="flex flex-col min-w-0">
                            <span class="font-label-sm text-label-sm text-on-surface-variant">Akun Pengelola Utama</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface">{{ $profil->nama_pengelola }}</span>
                            <span class="font-caption text-caption text-on-surface-variant">ID Sistem: {{ $profil->username_pengelola }} ({{ $profil->jabatan_pengelola }})</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low">
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant mt-0.5">history</span>
                        <div class="flex flex-col min-w-0">
                            <span class="font-label-sm text-label-sm text-on-surface-variant">Terakhir Diperbarui</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface">
                                {{ $profil->updated_at ? $profil->updated_at->translatedFormat('d F Y, H:i') . ' WIB' : '14 Januari 2025, 08:30 WIB' }}
                            </span>
                            <span class="font-caption text-caption text-on-surface-variant">Disimpan oleh: {{ $profil->updated_by }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Policy & Compliance Notice --}}
            <div class="bg-primary/5 rounded-xl p-5 shadow-sm flex items-start gap-3.5">
                <span class="material-symbols-outlined text-primary text-[24px] shrink-0 mt-0.5">info</span>
                <div class="flex flex-col space-y-1">
                    <span class="font-title-md text-title-md text-primary">Kepatuhan Regulasi &amp; Kop Laporan</span>
                    <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
                        Data profil ini otomatis dijadikan kepala surat (kop resmi) pada seluruh cetak laporan keuangan berkala, kuitansi transaksi unit usaha, dan pertanggungjawaban Musyawarah Desa (Musdes).
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleEditProfileMode() {
        const formSection = document.getElementById('form-edit-section');
        const editBtnText = document.getElementById('btn-edit-text');

        if (formSection.classList.contains('hidden')) {
            formSection.classList.remove('hidden');
            formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            editBtnText.innerText = 'Tutup Formulir';
        } else {
            formSection.classList.add('hidden');
            editBtnText.innerText = 'Edit Profil';
        }
    }

    function syncLiveKopPreview() {
        const namaBumdes = document.getElementById('input-nama-bumdes').value;
        const desa = document.getElementById('input-desa').value;
        const kecamatan = document.getElementById('input-kecamatan').value;
        const kabupaten = document.getElementById('input-kabupaten').value;
        const alamat = document.getElementById('input-alamat').value;
        const kontak = document.getElementById('input-kontak').value;

        const cleanBumdesName = namaBumdes.replace(/^BUMDes\s+/i, '').toUpperCase();
        document.getElementById('kop-preview-kabupaten').innerText = 'PEMERINTAH ' + kabupaten.toUpperCase();
        document.getElementById('kop-preview-kecamatan-desa').innerText = kecamatan.toUpperCase() + ' - ' + desa.toUpperCase();
        document.getElementById('kop-preview-title').innerText = 'BADAN USAHA MILIK DESA "' + cleanBumdesName + '"';
        document.getElementById('kop-preview-address').innerText = alamat.split(',')[0] + ', ' + desa + ' • Telp: ' + kontak.split('/')[0].trim();
    }

    function triggerKopPreview() {
        window.print();
    }

    function previewFile(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function (e) {
                const mainPreview = document.getElementById('img-logo-preview');
                const formThumb = document.getElementById('form-logo-thumb');
                const formPlaceholder = document.getElementById('form-logo-placeholder');
                const fileNameLabel = document.getElementById('selected-file-name');

                if (mainPreview) {
                    mainPreview.src = e.target.result;
                }
                if (formThumb && formPlaceholder) {
                    formThumb.src = e.target.result;
                    formThumb.classList.remove('hidden');
                    formPlaceholder.classList.add('hidden');
                }
                if (fileNameLabel) {
                    fileNameLabel.innerText = 'Berkas terpilih: ' + file.name;
                }
            };
            reader.readAsDataURL(file);
        }
    }

    // Auto-hide flash notification after 4.5 seconds
    document.addEventListener('DOMContentLoaded', function () {
        const toast = document.getElementById('save-toast');
        if (toast && !toast.classList.contains('hidden')) {
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 4500);
        }
    });
</script>
@endpush
