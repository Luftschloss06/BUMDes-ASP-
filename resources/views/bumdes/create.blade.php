@extends('layouts.app-admin')

@section('title', 'Registrasi BUMDes Baru')

@section('content')
<div x-data="bumdesRegistration()" class="space-y-6">
    
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center gap-2 text-xs">
        <span class="text-forest-muted">Beranda</span>
        <span class="text-gray-400">&rsaquo;</span>
        <span class="text-forest-muted">Manajemen BUMDes</span>
        <span class="text-gray-400">&rsaquo;</span>
        <span class="font-semibold text-forest">Registrasi BUMDes Baru</span>
    </nav>

    <!-- Page Header -->
    <div>
        <h1 class="font-heading font-bold text-[26px] text-forest-text tracking-tight">
            Registrasi BUMDes Baru
        </h1>
        <p class="text-[13.5px] text-forest-muted mt-0.5">
            Daftarkan BUMDes untuk mulai menggunakan platform sistem informasi manajemen terintegrasi.
        </p>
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
        
        <!-- Registration Form -->
        <form action="{{ route('bumdes.store') }}" method="POST" class="lg:col-span-8 lg:col-start-3 space-y-6">
            @csrf

            <!-- Card 1: Identitas Entitas BUMDes -->
            <div class="bg-white border border-mint-border rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 bg-mint-surface border-b border-mint-border flex items-center gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-6 h-6 rounded-full bg-forest text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
                        <div>
                            <h2 class="font-heading font-semibold text-[15px] text-forest-text">Identitas Entitas BUMDes</h2>
                            <p class="text-[11.5px] text-forest-muted">Kelengkapan Administrasi Lembaga Desa</p>
                        </div>
                    </div>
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
                <div class="px-6 py-4 bg-mint-surface border-b border-mint-border flex items-center gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-6 h-6 rounded-full bg-forest text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                        <div>
                            <h2 class="font-heading font-semibold text-[15px] text-forest-text">Akun Admin Utama BUMDes</h2>
                        </div>
                    </div>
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
                </div>
            </div>

            <!-- Card 3: Action Bar -->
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
