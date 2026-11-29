<header class="fixed top-0 left-[250px] max-lg:left-0 right-0 h-[72px] bg-surface/90 backdrop-blur-xl z-40 shadow-[0_1px_8px_rgba(0,0,0,0.04)] px-margin-desktop flex items-center justify-between gap-space-lg">
    <div class="flex items-center gap-space-md flex-1">
        <!-- Hamburger hanya tampil pada layar <1024px -->
        <button id="btn-toggle-sidebar" type="button" class="lg:hidden p-2 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" aria-label="Buka Navigasi">
            <span class="material-symbols-outlined text-[22px]">menu</span>
        </button>

        <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant">
            <span class="material-symbols-outlined text-[16px]">corporate_fare</span>
            <span>BUMDes Platform</span>
            <span class="text-outline-variant">/</span>
            <span class="font-body-semibold text-body-semibold text-primary">Panel Administrasi</span>
        </div>

        <div class="hidden md:flex items-center w-full max-w-md bg-surface-container-lowest rounded-lg px-space-md py-2 shadow-[0_1px_4px_rgba(0,0,0,0.03)]">
            <span class="material-symbols-outlined text-outline text-[18px] mr-space-sm">search</span>
            <input id="topbar-search-input" class="w-full bg-transparent font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none" placeholder="Cari BUMDes, transaksi, NIK, atau akun..." type="text" value="<?php echo e($filter['q'] ?? ''); ?>" />
        </div>
    </div>

    <div class="flex items-center gap-space-md">
        <button class="relative p-2 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" type="button" title="Notifikasi Sistem">
            <span class="material-symbols-outlined text-[20px]">notifications</span>
            <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-error"></span>
        </button>

        <div class="flex items-center gap-space-sm pl-space-sm">
            <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-on-primary text-[18px]">person</span>
            </div>
            <div class="hidden sm:flex flex-col text-left">
                <span class="font-body-semibold text-body-semibold text-on-surface leading-tight"><?php echo e(auth()->user()->name); ?></span>
                <span class="font-caption text-caption text-on-surface-variant leading-tight"><?php echo e(config('bumdes.roles.'.auth()->user()->role.'.label')); ?></span>
            </div>
        </div>

        <form method="POST" action="<?php echo e(route('logout')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="flex items-center gap-1 p-2 rounded-lg text-on-surface-variant hover:bg-error-container hover:text-on-error-container transition-colors" title="Keluar Aplikasi">
                <span class="material-symbols-outlined text-[20px]">logout</span>
            </button>
        </form>
    </div>
</header>
<?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/partials/topbar.blade.php ENDPATH**/ ?>