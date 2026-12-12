@extends('layouts.app-admin')

@section('title', 'Registrasi BUMDes Baru')

@section('content')
<div x-data="bumdesRegistration()" class="space-y-6">
    
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center gap-2 text-xs">
        <a href="#" class="text-forest-muted hover:text-forest">Beranda</a>
        <span class="text-gray-400">&rsaquo;</span>
        <a href="#" class="text-forest-muted hover:text-forest">Manajemen BUMDes</a>
        <span class="text-gray-400">&rsaquo;</span>
        <span class="font-semibold text-forest">Registrasi BUMDes Baru</span>
    </nav>

    <!-- Page Header & Multi-Tenant Guarantee Badge -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <h1 class="font-heading font-bold text-[26px] text-forest-text tracking-tight">
                Registrasi BUMDes Baru
            </h1>
            <p class="text-[13.5px] text-forest-muted mt-0.5">
                Daftarkan BUMDes untuk mulai menggunakan platform sistem informasi manajemen terintegrasi.
            </p>
        </div>

        <div class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-mint-badge/60 border border-[#B7CDAC]/60 shadow-sm shrink-0">
            <svg class="w-4 h-4 text-forest shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            <span class="text-[11.5px] font-semibold text-[#2A402D] tracking-wide">
                Privasi Data Terjamin: Data setiap BUMDes terpisah dan aman
            </span>
        </div>
    </div>

    <!-- Alert Notifikasi Sukses -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if(session('mail_warning'))
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm font-medium">
            {{ session('mail_warning') }}
        </div>
    @endif

    <!-- Alert Error Validasi Laravel -->
    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-900 text-sm">
            <div class="font-semibold mb-1">Terdapat kesalahan pada isian form:</div>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 2-Column Responsive Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Left Column: Registration Form (7 cols) -->
        <form action="{{ route('bumdes.store') }}" method="POST" class="lg:col-span-7 space-y-6">
            @csrf

            <!-- Card 1: Identitas Entitas BUMDes -->
            <div class="bg-white border border-mint-border rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-mint-surface border-b border-mint-border flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-6 h-6 rounded-full bg-forest text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
                        <div>
                            <h2 class="font-heading font-semibold text-[15px] text-forest-text">Identitas Entitas BUMDes</h2>
                            <p class="text-[11.5px] text-forest-muted">Kelengkapan Administrasi Lembaga Desa</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-mint-badgeLight border border-[#CDE9D5] text-[11px] font-medium text-forest shrink-0">
                        Kompilasi Hukum
                    </span>
                </div>

                <div class="p-6 space-y-4">
                    <!-- Nama Resmi BUMDes -->
                    <div>
                        <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                            Nama Resmi BUMDes <span class="text-[#BA1A1A] font-bold">*</span>
                        </label>
                        <input type="text" name="nama_bumdes" x-model="form.nama_bumdes" required
                               class="w-full h-[44px] px-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                        <p class="mt-1.5 flex items-center gap-1.5 text-[11px] text-forest-muted">
                            <svg class="w-3.5 h-3.5 text-forest-subtle shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/></svg>
                            Wajib sesuai dokumen Peraturan Desa (Perdes) Pembentukan BUMDes yang sah.
                        </p>
                    </div>

                    <!-- Desa & Kecamatan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Nama Desa <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <input type="text" name="desa" x-model="form.desa" required
                                   class="w-full h-[44px] px-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Kecamatan <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <input type="text" name="kecamatan" x-model="form.kecamatan" required
                                   class="w-full h-[44px] px-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                        </div>
                    </div>

                    <!-- Kabupaten & Nama Direktur -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Kabupaten / Kota <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <input type="text" name="kabupaten" x-model="form.kabupaten" required
                                   class="w-full h-[44px] px-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                        </div>
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Nama Direktur BUMDes <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <input type="text" name="nama_direktur" x-model="form.nama_direktur" required
                                   class="w-full h-[44px] px-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                        </div>
                    </div>

                    <!-- No Telepon & Email -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Nomor Kontak Operasional <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <div class="relative">
                                <svg class="w-4 h-4 text-forest-subtle absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <input type="text" name="telepon" x-model="form.telepon" required
                                       class="w-full h-[44px] pl-10 pr-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Email Resmi Lembaga <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <div class="relative">
                                <svg class="w-4 h-4 text-forest-subtle absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <input type="email" name="email" x-model="form.email" required
                                       class="w-full h-[44px] pl-10 pr-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                            </div>
                        </div>
                    </div>

                    <!-- Alamat Lengkap -->
                    <div>
                        <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                            Alamat Lengkap Balai BUMDes <span class="text-[#BA1A1A] font-bold">*</span>
                        </label>
                        <textarea name="alamat" x-model="form.alamat" rows="3" required
                                  class="w-full p-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text leading-relaxed focus:bg-white focus:border-forest focus:outline-none transition"></textarea>
                    </div>
                </div>
            </div>

            <!-- Card 2: Akun Admin Utama BUMDes -->
            <div class="bg-white border border-mint-border rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-mint-surface border-b border-mint-border flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-6 h-6 rounded-full bg-forest text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                        <div>
                            <h2 class="font-heading font-semibold text-[15px] text-forest-text">Akun Admin Utama BUMDes</h2>
                            <p class="text-[11.5px] text-forest-muted">Kredensial Otoritas Operasional Lokal</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-mint-badge text-[11px] font-medium text-[#2A402D] shrink-0">
                        Tingkat Admin BUMDes
                    </span>
                </div>

                <div class="p-6 space-y-4">
                    <!-- Nama Lengkap Admin & Username Admin -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Nama Lengkap Admin <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <input type="text" name="nama_admin" x-model="form.nama_admin" required
                                   class="w-full h-[44px] px-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-[13px] font-medium text-forest-text">
                                    Username Admin <span class="text-[#BA1A1A] font-bold">*</span>
                                </label>
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium transition-colors"
                                      :class="{
                                          'bg-mint-badge text-[#2A402D]': usernameStatus === 'available' || usernameStatus === 'idle',
                                          'bg-amber-50 text-amber-700': usernameStatus === 'invalid' || usernameStatus === 'unknown',
                                          'bg-red-50 text-[#BA1A1A]': usernameStatus === 'taken',
                                          'bg-gray-100 text-gray-600': usernameStatus === 'checking'
                                      }">
                                    <span class="w-1.5 h-1.5 rounded-full"
                                          :class="{
                                              'bg-forest': usernameStatus === 'available' || usernameStatus === 'idle',
                                              'bg-amber-500': usernameStatus === 'invalid' || usernameStatus === 'unknown',
                                              'bg-[#BA1A1A]': usernameStatus === 'taken',
                                              'bg-gray-400 animate-pulse': usernameStatus === 'checking'
                                          }"></span>
                                    <span x-text="usernameStatusText"></span>
                                </span>
                            </div>
                            <div class="relative">
                                <span class="text-forest-subtle text-sm absolute left-3.5 top-1/2 -translate-y-1/2">@</span>
                                <input type="text" name="username" x-model="form.username" required
                                       class="w-full h-[44px] pl-9 pr-3.5 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                            </div>
                        </div>
                    </div>

                    <!-- Password & Konfirmasi Password -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Kata Sandi Awal <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <div class="relative">
                                <input :type="showPass ? 'text' : 'password'" name="password" x-model="form.password" required
                                       class="w-full h-[44px] pl-3.5 pr-10 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                                <button type="button" @click="showPass = !showPass" class="absolute right-3 top-1/2 -translate-y-1/2 text-forest-subtle hover:text-forest">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[13px] font-medium text-forest-text mb-1.5">
                                Konfirmasi Kata Sandi <span class="text-[#BA1A1A] font-bold">*</span>
                            </label>
                            <div class="relative">
                                <input :type="showConfirm ? 'text' : 'password'" name="password_confirmation" x-model="form.password_confirmation" required
                                       class="w-full h-[44px] pl-3.5 pr-10 bg-mint-surface border border-mint-inputBorder rounded-lg text-[13.5px] text-forest-text focus:bg-white focus:border-forest focus:outline-none transition">
                                <button type="button" @click="showConfirm = !showConfirm" class="absolute right-3 top-1/2 -translate-y-1/2 text-forest-subtle hover:text-forest">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password Validation Bar -->
                    <div class="px-3.5 py-2.5 bg-mint-surface border border-mint-border rounded-lg flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2 text-forest-muted">
                            <span :class="isPasswordStrong ? 'bg-forest' : 'bg-gray-300'" class="w-4 h-4 rounded-full text-white flex items-center justify-center text-[10px] transition">&#10003;</span>
                            <span>Min. 8 karakter, kombinasi huruf besar, kecil &amp; angka</span>
                        </div>
                        <div class="flex items-center gap-2 font-medium" :class="isPasswordMatch ? 'text-forest' : 'text-forest-subtle'">
                            <span :class="isPasswordMatch ? 'bg-forest' : 'bg-gray-300'" class="w-4 h-4 rounded-full text-white flex items-center justify-center text-[10px] transition">&#10003;</span>
                            <span x-text="isPasswordMatch ? 'Kata sandi cocok' : 'Kata sandi belum cocok'"></span>
                        </div>
                    </div>

                    <!-- Default Access Role Callout -->
                    <div class="p-4 rounded-lg bg-[#EBF7EB]/70 border border-mint-badge flex items-start gap-3">
                        <svg class="w-4 h-4 text-forest mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <div>
                            <h4 class="text-[13px] font-semibold text-forest-text">Tingkat Hak Akses Default: Admin Pengelola BUMDes</h4>
                            <p class="text-xs text-forest-muted leading-relaxed mt-1">
                                Akun ini memiliki kendali penuh atas manajemen unit usaha lokal, penugasan bendahara, dan katalog transaksi dalam lingkup BUMDes ini secara otomatis.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 3: Klausul Batasan Privasi Platform (Cream Box) -->
            <div class="p-5 bg-mint-cream border border-[#DFE6DC] rounded-xl shadow-sm flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-lg bg-mint-badgeLight border border-mint-badge flex items-center justify-center text-forest font-bold shrink-0">
                    @
                </div>
                <div>
                    <h3 class="font-heading font-semibold text-sm text-forest-text">Klausul Batasan Privasi Platform</h3>
                    <p class="text-[12.5px] text-forest-muted leading-relaxed mt-1">
                        Sesuai regulasi tata kelola <strong class="text-forest-text">data yang terpisah per BUMDes</strong>, Admin Platform tidak memiliki wewenang atau visibilitas untuk memeriksa pembukuan buku besar, arus kas, maupun arsip keuangan internal BUMDes setelah registrasi disahkan. Hak mutlak pencatatan tetap berada di otoritas Pengurus Desa.
                    </p>
                </div>
            </div>

            <!-- Card 4: Action Bar -->
            <div class="p-4 bg-white border border-mint-border rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-4">
                <button type="button" @click="resetForm()" 
                        class="h-[44px] px-4 rounded-lg border border-mint-inputBorder text-[13px] font-semibold text-forest-muted hover:bg-mint-surface transition inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Reset Form
                </button>

                <div class="flex items-center gap-3">
                    <a href="{{ url()->previous() }}" class="h-[44px] px-4 inline-flex items-center justify-center rounded-lg text-[13px] font-semibold text-forest-muted hover:text-forest-text transition">
                        Batal
                    </a>
                    <button type="submit" 
                            class="h-[44px] px-6 rounded-lg bg-forest hover:bg-forest-dark text-white text-[13px] font-semibold shadow-sm inline-flex items-center gap-2 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        Daftarkan Entitas BUMDes
                    </button>
                </div>
            </div>
        </form>

        <!-- Right Column: Live Tenant Preview & Info Cards (5 cols) -->
        <div class="lg:col-span-5 space-y-6">
            
            <!-- Card 1: Tenant Preview -->
            <div class="bg-white border border-mint-border rounded-xl shadow-sm overflow-hidden">
                <!-- Dark Forest Header -->
                <div class="p-5 bg-forest-dark text-white space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded bg-white/15 text-[10px] font-bold uppercase tracking-wider">
                            Pratinjau BUMDes
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-forest-sage">
                            <span class="w-2 h-2 rounded-full bg-forest-sage"></span>
                            Draft Pendaftaran
                        </span>
                    </div>
                    <div>
                        <div class="text-[11px] font-medium text-forest-sage">ID Sistem:</div>
                        <div class="flex items-center justify-between mt-0.5">
                            <span class="font-mono font-bold text-lg tracking-wider">#{{ $nextKodeBumdes }}</span>
                            <button type="button" @click="navigator.clipboard.writeText('{{ $nextKodeBumdes }}')" title="Salin ID Sistem" class="text-forest-sage hover:text-white transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Preview Details -->
                <div class="p-5 space-y-4">
                    <div>
                        <div class="text-[11px] text-forest-muted">Nama Lembaga BUMDes</div>
                        <h3 class="font-heading font-bold text-base text-forest-text tracking-tight mt-0.5" x-text="form.nama_bumdes || '-'"></h3>
                    </div>

                    <div class="pt-3 border-t border-[#F1F5EE] space-y-3">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-forest-subtle mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <div>
                                <div class="text-[11px] text-forest-muted">Wilayah Yurisdiksi</div>
                                <div class="text-[12.5px] font-semibold text-forest-text" x-text="wilayahYurisdiksi"></div>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-forest-subtle mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <div>
                                <div class="text-[11px] text-forest-muted">Direktur BUMDes</div>
                                <div class="text-[12.5px] font-semibold text-forest-text" x-text="form.nama_direktur || '-'"></div>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-forest-subtle mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                            <div>
                                <div class="text-[11px] text-forest-muted">Admin Terdaftar Pertama</div>
                                <div class="text-[12.5px] font-semibold text-forest-text" x-text="form.nama_admin || '-'"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Schema Isolasi Box -->
                    <div class="p-3 bg-mint-surface border border-mint-border rounded-lg flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-forest shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
                            <div>
                                <div class="text-[11px] font-semibold text-forest-text">Schema Isolasi</div>
                                <div class="font-mono text-[10px] text-forest-muted">schema_bumdes_{{ preg_replace('/\D/', '', $nextKodeBumdes) }}</div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 bg-white border border-[#CDE9D5] rounded text-[10.5px] font-semibold text-forest">
                            Ready
                        </span>
                    </div>
                </div>
            </div>

            <!-- Card 2: Skema Partisi Basis Data -->
            <div class="p-5 bg-white border border-mint-border rounded-xl shadow-sm space-y-3">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-forest" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/></svg>
                    <h4 class="font-heading font-semibold text-sm text-forest-text">Penyimpanan Data Terpisah</h4>
                </div>
                <p class="text-xs text-forest-muted leading-relaxed">
                    Setiap BUMDes memiliki ruang penyimpanan data sendiri yang terpisah dan terlindungi. Riwayat transaksi tidak akan bercampur dengan data BUMDes lain.
                </p>
                <div class="p-3 bg-mint-surface border border-mint-border rounded-lg space-y-2">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-forest-muted">Ruang Penyimpanan Awal:</span>
                        <span class="font-semibold text-forest-text">250 MB / 5 GB</span>
                    </div>
                    <div class="w-full h-1.5 bg-mint-border rounded-full overflow-hidden">
                        <div class="h-full bg-forest-progress rounded-full" style="width: 12%"></div>
                    </div>
                    <div class="text-right text-[10.5px] font-medium text-forest-muted">
                        Pencadangan Otomatis Harian (00:00 WIB)
                    </div>
                </div>
            </div>

            <!-- Card 3: Panduan Admin Platform -->
            <div class="p-5 bg-white border border-mint-border rounded-xl shadow-sm space-y-3.5">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-forest" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <h4 class="font-heading font-semibold text-sm text-forest-text">Panduan Admin Platform</h4>
                </div>
                <ul class="space-y-3 text-xs text-forest-muted leading-relaxed">
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-forest mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><strong class="text-forest-text">Validasi SK Perdes:</strong> Pastikan dokumen pendirian BUMDes telah diverifikasi oleh Kantor Dinas PMD sebelum klik submit.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-forest mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><strong class="text-forest-text">Penyerahan Berita Acara:</strong> Kredensial akun awal wajib diserahkan via Berita Acara Serah Terima (BAST) Kredensial Resmi.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-forest mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span><strong class="text-forest-text">Ketentuan Aktivasi:</strong> Admin BUMDes diwajibkan mengganti kata sandi default saat login pertama kali di aplikasi.</span>
                    </li>
                </ul>
            </div>

        </div>
    </div>
</div>

<script>
    function bumdesRegistration() {
        // Form dibuka kosong agar admin bisa langsung mendaftarkan BUMDes baru.
        // Isian hanya dikembalikan saat validasi gagal supaya data yang sudah
        // diketik tidak hilang. Kata sandi sengaja tidak diisi ulang.
        const defaultData = {
            nama_bumdes: @json(old('nama_bumdes', '')),
            desa: @json(old('desa', '')),
            kecamatan: @json(old('kecamatan', '')),
            kabupaten: @json(old('kabupaten', '')),
            nama_direktur: @json(old('nama_direktur', '')),
            telepon: @json(old('telepon', '')),
            email: @json(old('email', '')),
            alamat: @json(old('alamat', '')),
            nama_admin: @json(old('nama_admin', '')),
            username: @json(old('username', '')),
            password: '',
            password_confirmation: ''
        };

        return {
            showPass: false,
            showConfirm: false,
            usernameStatus: 'idle',
            usernameTimer: null,
            form: { ...defaultData },
            init() {
                this.$watch('form.username', (value) => this.queueUsernameCheck(value));
                this.queueUsernameCheck(this.form.username);
            },
            normalizeUsername(value) {
                return (value || '').trim().replace(/^@+/, '').toLowerCase();
            },
            queueUsernameCheck(value) {
                clearTimeout(this.usernameTimer);
                const username = this.normalizeUsername(value);

                if (username === '') {
                    this.usernameStatus = 'idle';
                    return;
                }

                if (!/^[a-zA-Z0-9._-]+$/.test(username) || username.length > 50) {
                    this.usernameStatus = 'invalid';
                    return;
                }

                this.usernameStatus = 'checking';
                this.usernameTimer = setTimeout(() => this.checkUsername(username), 400);
            },
            async checkUsername(username) {
                try {
                    const response = await fetch(
                        @json(route('bumdes.check-username')) + '?username=' + encodeURIComponent(username),
                        { headers: { 'Accept': 'application/json' } }
                    );

                    if (!response.ok) {
                        this.usernameStatus = 'unknown';
                        return;
                    }

                    const data = await response.json();

                    // Abaikan hasil lama bila isian username sudah berubah lagi.
                    if (this.normalizeUsername(this.form.username) !== data.username) {
                        return;
                    }

                    this.usernameStatus = data.valid
                        ? (data.available ? 'available' : 'taken')
                        : 'invalid';
                } catch (error) {
                    this.usernameStatus = 'unknown';
                }
            },
            get usernameStatusText() {
                return {
                    idle: 'Belum diisi',
                    checking: 'Memeriksa...',
                    available: 'Tersedia',
                    taken: 'Sudah dipakai',
                    invalid: 'Format tidak valid',
                    unknown: 'Gagal dicek',
                }[this.usernameStatus] || 'Belum diisi';
            },
            get wilayahYurisdiksi() {
                const kec = this.form.kecamatan.replace(/^Kecamatan\s+/i, 'Kec. ');
                const kab = this.form.kabupaten.replace(/^Kabupaten\s+/i, 'Kab. ');
                return [this.form.desa, kec, kab].filter(Boolean).join(', ') || '-';
            },
            get isPasswordStrong() {
                return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(this.form.password);
            },
            get isPasswordMatch() {
                return this.form.password.length > 0 && this.form.password === this.form.password_confirmation;
            },
            resetForm() {
                this.form = {
                    nama_bumdes: '', desa: '', kecamatan: '', kabupaten: '',
                    nama_direktur: '', telepon: '', email: '', alamat: '',
                    nama_admin: '', username: '', password: '', password_confirmation: ''
                };
                this.usernameStatus = 'idle';
            }
        }
    }
</script>
@endsection
