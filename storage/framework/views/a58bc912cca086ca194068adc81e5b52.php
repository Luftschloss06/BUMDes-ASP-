<div class="grid grid-cols-1 lg:grid-cols-3 gap-space-md">
    <!-- Left 2 Cols: Role Hierarchy Context -->
    <div class="lg:col-span-2 bg-surface-container-lowest p-6 rounded-xl shadow-sm space-y-space-md">
        <div class="flex items-center justify-between">
            <div class="space-y-0.5">
                <h2 class="font-title-md text-title-md text-on-surface font-semibold">Tingkatan Otoritas &amp; Hak Akses Desa</h2>
                <p class="font-caption text-caption text-on-surface-variant">Ketentuan perizinan modul berdasarkan Anggaran Dasar / Anggaran Rumah Tangga BUMDes.</p>
            </div>
            <span class="material-symbols-outlined text-outline">verified</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-space-sm pt-2">
            <!-- Role Card 1: Pengelola BUMDes -->
            <div class="p-4 rounded-lg bg-surface-container-low flex flex-col justify-between space-y-3">
                <div class="space-y-1.5">
                    <div class="w-8 h-8 rounded-lg bg-surface-container-high text-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">manage_accounts</span>
                    </div>
                    <div class="font-body-semibold text-body-semibold text-on-surface">Pengelola BUMDes</div>
                    <p class="font-caption text-caption text-on-surface-variant">Hak akses modul harian, entri buku kas unit usaha, kasir PAM, dan operasional tiket wisata.</p>
                </div>
                <div class="text-[11px] font-caption text-primary font-semibold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">lock_open</span>
                    Operasional &amp; Transaksi
                </div>
            </div>

            <!-- Role Card 2: Direktur BUMDes -->
            <div class="p-4 rounded-lg bg-secondary-container/40 flex flex-col justify-between space-y-3">
                <div class="space-y-1.5">
                    <div class="w-8 h-8 rounded-lg bg-secondary-container text-on-secondary-container flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">shield</span>
                    </div>
                    <div class="font-body-semibold text-body-semibold text-on-surface">Direktur BUMDes</div>
                    <p class="font-caption text-caption text-on-surface-variant">Approval transaksi besar, pengesahan laporan tutup buku bulanan, dan audit performa seluruh unit.</p>
                </div>
                <div class="text-[11px] font-caption text-secondary font-semibold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">done_all</span>
                    Validasi &amp; Otorisasi Penuh
                </div>
            </div>

            <!-- Role Card 3: Pemerintah Desa -->
            <div class="p-4 rounded-lg bg-surface-container-low flex flex-col justify-between space-y-3">
                <div class="space-y-1.5">
                    <div class="w-8 h-8 rounded-lg bg-tertiary-fixed text-on-tertiary-fixed flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">policy</span>
                    </div>
                    <div class="font-body-semibold text-body-semibold text-on-surface">Pemerintah Desa</div>
                    <p class="font-caption text-caption text-on-surface-variant">Kepala Desa dan Badan Permusyawaratan Desa (BPD) berhak melihat neraca, dividen PADes, dan audit trail.</p>
                </div>
                <div class="text-[11px] font-caption text-tertiary-container font-semibold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]">visibility</span>
                    Pengawasan &amp; Read-Only
                </div>
            </div>
        </div>
    </div>

    <!-- Right 1 Col: Tenant Assurance Visual -->
    <div class="bg-primary-container text-surface p-6 rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden">
        <!-- Decorative Backdrop Element -->
        <div class="absolute -right-6 -bottom-6 w-36 h-36 rounded-full bg-primary/40 pointer-events-none"></div>

        <div class="space-y-3 relative z-10">
            <div class="flex items-center gap-2 text-on-primary-container">
                <span class="material-symbols-outlined text-[20px]">encrypted</span>
                <span class="font-caption text-caption uppercase tracking-wider font-semibold">Tenant Data Isolation</span>
            </div>
            <div class="font-headline-sm text-headline-sm text-surface font-semibold leading-snug">
                Otoritas Berlaku Khusus Desa Tirta Mandiri
            </div>
            <p class="font-caption text-caption text-on-primary-container leading-relaxed">
                Kredensial dan sesi login terisolasi oleh arsitektur Multi-Tenancy. Administrator tidak dapat memindahkan akun lintas BUMDes lain tanpa proses migrasi data resmi.
            </p>
        </div>

        <div class="pt-4 border-t border-primary/50 relative z-10 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-secondary-fixed animate-ping"></span>
                <span class="font-caption text-caption text-surface">2FA Otorisasi Aktif</span>
            </div>
            <button type="button" onclick="alert('Membuka Panduan Keamanan Akun BUMDes...')" class="text-on-primary-container hover:text-surface font-caption text-caption underline">
                Pelajari Regulasi
            </button>
        </div>
    </div>
</div>
<?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/akun-peran/_tingkatan-peran.blade.php ENDPATH**/ ?>