<div id="modal-edit-pengguna" class="fixed inset-0 z-50 bg-inverse-surface/40 backdrop-blur-sm flex items-center justify-center p-4 hidden">
    <div class="bg-surface-container-lowest w-full max-w-xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-surface-container-low flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-primary-container text-surface flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">admin_panel_settings</span>
                </div>
                <div>
                    <h3 id="modal-edit-title" class="font-title-md text-title-md text-on-surface font-semibold">Edit Data &amp; Otorisasi Pengguna</h3>
                    <p class="font-caption text-caption text-on-surface-variant">BUMDes Tirta Mandiri Sejahtera</p>
                </div>
            </div>
            <button type="button" data-close-edit class="w-8 h-8 rounded-lg hover:bg-surface-container-highest text-on-surface-variant flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <!-- Modal Body -->
        <form id="form-edit-pengguna" method="POST" action="" class="p-6 overflow-y-auto space-y-space-md">
            @csrf
            @method('PUT')

            <div class="space-y-1.5">
                <label class="block font-label-md text-label-md text-on-surface">Nama Lengkap Pengguna <span class="text-error">*</span></label>
                <input id="edit-nama" name="nama" type="text" required class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface">Nomor Induk Kependudukan (NIK)</label>
                    <input id="edit-nik" name="nik" type="text" inputmode="numeric" maxlength="16" class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none" />
                </div>

                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface">Username Unik <span class="text-error">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-outline font-mono text-[14px]">&#64;</span>
                        <input id="edit-username" name="username" type="text" required class="w-full h-[46px] pl-8 pr-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none" />
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface">Label Unit / Peran</label>
                    <input id="edit-label-peran" name="label_peran" type="text" placeholder="Contoh: Pengelola - Air Bersih PAM" class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none" />
                </div>

                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface">Keterangan Kewenangan</label>
                    <input id="edit-jabatan" name="jabatan" type="text" placeholder="Contoh: Entri Transaksi & Kasir" class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none" />
                </div>
            </div>

            @if(auth()->user()->role === 'admin')
            <div class="space-y-1.5">
                <label class="block font-label-md text-label-md text-on-surface" for="edit-bumdes">BUMDes <span class="text-error">*</span></label>
                <select id="edit-bumdes" name="bumdes_id" required class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:bg-surface-container-lowest focus:outline-none">
                    <option value="">Pilih BUMDes</option>
                    @foreach($bumdesList as $bumdes)
                        <option value="{{ $bumdes->bumdes_id }}">{{ $bumdes->kode_bumdes }} - {{ $bumdes->nama_bumdes }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="space-y-2">
                <label class="block font-label-md text-label-md text-on-surface">Tingkat Peran &amp; Hak Otoritas <span class="text-error">*</span></label>
                <div class="grid grid-cols-1 gap-2">
                    @foreach (\App\Models\Pengguna::PERAN as $kode => $label)
                        @continue(auth()->user()->role === 'pengelola' && $kode === 'pengelola')
                        <label class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low cursor-pointer hover:bg-surface-container transition-colors">
                            <input type="radio" name="peran" value="{{ $kode }}" class="mt-1 accent-primary" />
                            <div class="space-y-0.5">
                                <span class="font-body-semibold text-body-semibold text-on-surface">{{ $label }}</span>
                                <p class="font-caption text-caption text-on-surface-variant">{{ \App\Models\Pengguna::DESKRIPSI_PERAN[$kode] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2">
                <label class="block font-label-md text-label-md text-on-surface">Status Aktivasi Akun</label>
                <div class="flex flex-wrap items-center gap-6">
                    <label class="flex items-center gap-2 cursor-pointer font-body-md text-body-md text-on-surface">
                        <input type="radio" name="status" value="aktif" class="accent-secondary" />
                        <span>Aktif (Dapat Login Langsung)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer font-body-md text-body-md text-on-surface-variant">
                        <input type="radio" name="status" value="nonaktif" class="accent-outline" />
                        <span>Nonaktif (Tangguhkan)</span>
                    </label>
                </div>
            </div>

            <div class="pt-4 flex items-center justify-end gap-space-sm">
                <button type="button" data-close-edit class="h-11 px-5 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold transition-colors">
                    Batal
                </button>
                <button type="submit" class="h-11 px-6 rounded-lg bg-primary-container text-surface hover:bg-primary font-body-semibold text-body-semibold transition-all shadow-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
