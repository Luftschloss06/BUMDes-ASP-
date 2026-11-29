<form method="GET" action="<?php echo e(route('akun-peran.index')); ?>" id="form-filter" class="bg-surface-container-lowest p-4 rounded-xl shadow-sm flex flex-col lg:flex-row items-center justify-between gap-space-md">
    <!-- Search Bar -->
    <div class="w-full lg:max-w-md relative">
        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">search</span>
        <input id="search-input" name="q" value="<?php echo e($filter['q'] ?? ''); ?>" type="text" placeholder="Cari nama pengguna, username, atau NIK..." class="w-full h-[44px] pl-10 pr-4 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none transition-colors" />
    </div>

    <!-- Filter Dropdowns & Export Buttons -->
    <div class="w-full lg:w-auto flex flex-wrap items-center gap-space-sm justify-end">
        <!-- Role Filter -->
        <div class="relative min-w-[170px] flex-1 sm:flex-initial">
            <select name="peran" data-autosubmit aria-label="Filter peran" class="w-full h-[44px] px-3.5 pr-8 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface appearance-none focus:outline-none cursor-pointer">
                <option value="">Semua Peran / Role</option>
                <?php $__currentLoopData = \App\Models\Pengguna::PERAN; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kode => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($kode); ?>" <?php if(($filter['peran'] ?? '') === $kode): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">expand_more</span>
        </div>

        <!-- Status Filter -->
        <div class="relative min-w-[140px] flex-1 sm:flex-initial">
            <select name="status" data-autosubmit aria-label="Filter status" class="w-full h-[44px] px-3.5 pr-8 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface appearance-none focus:outline-none cursor-pointer">
                <option value="">Semua Status</option>
                <option value="aktif" <?php if(($filter['status'] ?? '') === 'aktif'): echo 'selected'; endif; ?>>Aktif</option>
                <option value="nonaktif" <?php if(($filter['status'] ?? '') === 'nonaktif'): echo 'selected'; endif; ?>>Nonaktif</option>
            </select>
            <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">expand_more</span>
        </div>

        <!-- Action: Export -->
        <a href="<?php echo e(route('akun-peran.ekspor', $filter)); ?>" class="h-[44px] px-4 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold flex items-center gap-1.5 transition-colors">
            <span class="material-symbols-outlined text-[18px]">download</span>
            <span>Ekspor Data</span>
        </a>

        <!-- Action: Print Audit -->
        <button type="button" onclick="window.print()" title="Cetak Berita Acara Hak Akses" class="h-[44px] px-4 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold flex items-center gap-1.5 transition-colors">
            <span class="material-symbols-outlined text-[18px]">print</span>
            <span class="hidden sm:inline">Cetak Otoritas</span>
        </button>
    </div>
</form>
<?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/akun-peran/_filter.blade.php ENDPATH**/ ?>