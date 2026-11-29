<?php $__env->startSection('title', 'Manajemen Pengguna & Hak Akses — Desa Tirta App'); ?>

<?php $__env->startSection('content'); ?>
    <!-- Page Header & Action Bar -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md">
        <div class="space-y-space-xs max-w-2xl">
            <div class="flex flex-wrap items-center gap-space-sm">
                <span class="font-caption text-caption text-on-surface-variant flex items-center gap-1">
                    <span>Beranda</span>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span>Administrasi</span>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="text-primary font-body-semibold">Manajemen Akun &amp; Peran</span>
                </span>
                <span class="bg-secondary-container/60 text-on-secondary-container px-2.5 py-0.5 rounded-full font-label-sm text-label-sm font-semibold flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">assured_workload</span>
                    BUMDes Tirta Mandiri
                </span>
            </div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Manajemen Pengguna &amp; Hak Akses</h1>
            <p class="font-body-md text-body-md text-on-surface-variant">
                Kelola akun dan otorisasi operasional BUMDes Tirta Mandiri Sejahtera. Pengaturan hak akses berlaku eksklusif pada tingkat entitas desa bersangkutan.
            </p>
        </div>

        <!-- Main CTA Button -->
        <div class="flex items-center gap-space-sm flex-shrink-0">
            <button id="btn-open-modal" type="button" data-open-tambah class="h-11 px-5 rounded-lg bg-primary-container text-surface hover:bg-primary transition-all duration-150 flex items-center gap-space-sm font-body-semibold text-body-semibold shadow-sm hover:shadow active:scale-[0.98]">
                <span class="material-symbols-outlined text-[20px]">person_add</span>
                <span>+ Tambah Pengguna Baru</span>
            </button>
        </div>
    </div>

    <!-- Flash Notifications -->
    <?php if(session('sukses')): ?>
        <div class="p-4 rounded-xl bg-secondary-container text-on-secondary-fixed font-body-semibold text-body-semibold flex items-center justify-between gap-3" role="status">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-[20px] text-primary" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                <span><?php echo e(session('sukses')); ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="p-1 rounded-lg hover:bg-primary/10">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if($errors->has('kapasitas')): ?>
        <div class="p-4 rounded-xl bg-error-container text-on-error-container font-body-semibold text-body-semibold flex items-center gap-2.5" role="alert">
            <span class="material-symbols-outlined text-[20px]">error</span>
            <span><?php echo e($errors->first('kapasitas')); ?></span>
        </div>
    <?php endif; ?>

    <!-- Summary Metric Bento Grid (4 Columns) -->
    <?php echo $__env->make('akun-peran._stat-cards', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <!-- Search, Filter & Quick Action Row -->
    <?php echo $__env->make('akun-peran._filter', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <!-- Primary User Management Table Card -->
    <?php echo $__env->make('akun-peran._tabel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <!-- Role Matrix Preview & Village Context Split Section -->
    <?php echo $__env->make('akun-peran._tingkatan-peran', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <!-- Mandatory Footer Info Callout -->
    <div class="p-4 rounded-xl bg-surface-container-high/70 flex items-start gap-3">
        <div class="w-7 h-7 rounded-lg bg-surface-container-highest flex items-center justify-center text-primary flex-shrink-0 mt-0.5">
            <span class="material-symbols-outlined text-[18px]">verified_user</span>
        </div>
        <div class="space-y-1">
            <div class="font-body-semibold text-body-semibold text-on-surface">Kebijakan Akun &amp; Audit Akses BUMDes</div>
            <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
                Semua pembuatan akun, perubahan peran, dan penangguhan akses terekam otomatis dalam <strong class="text-on-surface">Audit Log Transaksi Desa</strong> untuk transparansi Musyawarah Desa (Musdes). Pembekuan akun segera memutuskan sesi pengguna aktif dalam tempo kurang dari 60 detik.
            </p>
        </div>
    </div>

    <!-- Modals -->
    <?php echo $__env->make('akun-peran._modal-tambah', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('akun-peran._modal-edit', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app-akun', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/akun-peran/index.blade.php ENDPATH**/ ?>