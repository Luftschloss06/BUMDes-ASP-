<?php
    $totalDist = max(1, array_sum($distribusi));
    $lebar = fn ($n) => round($n / $totalDist * 100, 2);
?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
    <!-- Card 1: Total Pengguna -->
    <div class="bg-surface-container-lowest p-5 rounded-xl shadow-sm hover:shadow-md transition-shadow relative overflow-hidden flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <div class="w-10 h-10 rounded-lg bg-surface-container-high flex items-center justify-center text-primary">
                <span class="material-symbols-outlined text-[22px]">group</span>
            </div>
            <span class="bg-surface-container-high text-on-surface-variant px-2 py-0.5 rounded-full font-caption text-caption font-semibold">
                Tenant Lokal
            </span>
        </div>
        <div class="mt-4">
            <div class="font-metric-lg text-metric-lg text-on-surface font-semibold">
                <?php echo e($stat['total']); ?> <span class="font-body-md text-body-md text-on-surface-variant font-normal">Akun</span>
            </div>
            <div class="font-label-md text-label-md text-on-surface-variant mt-0.5">Total Pengguna Terdaftar</div>
        </div>
        <div class="mt-3 pt-3 flex items-center justify-between text-on-surface-variant font-caption text-caption border-t border-surface-container">
            <span>Kapasitas Tenancy</span>
            <span class="font-body-semibold text-primary">Maks <?php echo e($stat['kapasitas']); ?> Akun</span>
        </div>
    </div>

    <!-- Card 2: Pengguna Aktif -->
    <div class="bg-surface-container-lowest p-5 rounded-xl shadow-sm hover:shadow-md transition-shadow relative overflow-hidden flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <div class="w-10 h-10 rounded-lg bg-secondary-container/50 flex items-center justify-center text-secondary">
                <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;">check_circle</span>
            </div>
            <span class="bg-secondary-container text-on-secondary-container px-2 py-0.5 rounded-full font-caption text-caption font-semibold">
                <?php echo e($stat['persen_aktif']); ?>% Terverifikasi
            </span>
        </div>
        <div class="mt-4">
            <div class="font-metric-lg text-metric-lg text-primary font-semibold">
                <?php echo e($stat['aktif']); ?> <span class="font-body-md text-body-md text-secondary font-normal">Aktif</span>
            </div>
            <div class="font-label-md text-label-md text-on-surface-variant mt-0.5">Dapat Login &amp; Transaksi</div>
        </div>
        <div class="mt-3 pt-3 flex items-center gap-1.5 text-secondary font-caption text-caption border-t border-surface-container">
            <span class="w-2 h-2 rounded-full bg-secondary inline-block"></span>
            <span>Akses operasional normal</span>
        </div>
    </div>

    <!-- Card 3: Pengguna Nonaktif -->
    <div class="bg-surface-container-lowest p-5 rounded-xl shadow-sm hover:shadow-md transition-shadow relative overflow-hidden flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <div class="w-10 h-10 rounded-lg bg-surface-container-highest flex items-center justify-center text-outline">
                <span class="material-symbols-outlined text-[22px]">person_off</span>
            </div>
            <span class="bg-surface-container-highest text-on-surface-variant px-2 py-0.5 rounded-full font-caption text-caption font-semibold">
                <?php echo e($stat['persen_beku']); ?>% Dibekukan
            </span>
        </div>
        <div class="mt-4">
            <div class="font-metric-lg text-metric-lg text-on-surface-variant font-semibold">
                <?php echo e($stat['dibekukan']); ?> <span class="font-body-md text-body-md text-outline font-normal">Akun</span>
            </div>
            <div class="font-label-md text-label-md text-on-surface-variant mt-0.5">Akses Ditangguhkan</div>
        </div>
        <div class="mt-3 pt-3 flex items-center gap-1.5 text-outline font-caption text-caption border-t border-surface-container">
            <span class="w-2 h-2 rounded-full bg-outline inline-block"></span>
            <span>Login ditolak sistem</span>
        </div>
    </div>

    <!-- Card 4: Proporsi Distribusi Role -->
    <div class="bg-surface-container-lowest p-5 rounded-xl shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <div class="w-10 h-10 rounded-lg bg-surface-container-high flex items-center justify-center text-primary-container">
                <span class="material-symbols-outlined text-[22px]">shield_person</span>
            </div>
            <span class="font-caption text-caption text-on-surface-variant font-semibold">3 Entitas Role</span>
        </div>

        <div class="mt-3">
            <div class="flex items-center justify-between font-caption text-caption mb-1">
                <span class="text-on-surface font-semibold">Distribusi Kewenangan</span>
                <span class="text-outline"><?php echo e($stat['total']); ?> Total</span>
            </div>
            <div class="w-full h-3 rounded-full bg-surface-container-highest flex overflow-hidden gap-0.5" role="img" aria-label="<?php echo e($distribusi['unit']); ?> unit, <?php echo e($distribusi['direktur']); ?> direktur, <?php echo e($distribusi['pemdes']); ?> pemdes">
                <div class="h-full bg-primary" style="width: <?php echo e($lebar($distribusi['unit'])); ?>%;" title="Pengelola Unit: <?php echo e($distribusi['unit']); ?> Akun (<?php echo e(round($lebar($distribusi['unit']))); ?>%)"></div>
                <div class="h-full bg-secondary" style="width: <?php echo e($lebar($distribusi['direktur'])); ?>%;" title="Direktur: <?php echo e($distribusi['direktur']); ?> Akun (<?php echo e(round($lebar($distribusi['direktur']))); ?>%)"></div>
                <div class="h-full bg-tertiary-container" style="width: <?php echo e($lebar($distribusi['pemdes'])); ?>%;" title="Pemdes &amp; Pengawas: <?php echo e($distribusi['pemdes']); ?> Akun (<?php echo e(round($lebar($distribusi['pemdes']))); ?>%)"></div>
            </div>
        </div>

        <div class="mt-3 pt-2 grid grid-cols-3 gap-1 text-[11px] text-on-surface-variant leading-tight border-t border-surface-container">
            <div><span class="font-semibold text-primary"><?php echo e($distribusi['unit']); ?></span> Unit</div>
            <div><span class="font-semibold text-secondary"><?php echo e($distribusi['direktur']); ?></span> Direktur</div>
            <div><span class="font-semibold text-tertiary-container"><?php echo e($distribusi['pemdes']); ?></span> Pemdes</div>
        </div>
    </div>
</div>
<?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/akun-peran/_stat-cards.blade.php ENDPATH**/ ?>