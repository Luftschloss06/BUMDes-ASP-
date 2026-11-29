<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
    <!-- Table Header Bar -->
    <div class="px-6 py-4 bg-surface-container-low flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="font-title-md text-title-md text-on-surface font-semibold">Daftar Akun Otorisasi</span>
            <span class="bg-primary/10 text-primary font-caption text-caption font-semibold px-2 py-0.5 rounded-full">
                <?php echo e($penggunas->count()); ?> Ditampilkan
            </span>
        </div>
        <div class="flex items-center gap-2 font-caption text-caption text-on-surface-variant">
            <span class="w-2 h-2 rounded-full bg-secondary inline-block"></span>
            <span>Terakhir sinkron: Hari ini, <?php echo e(now()->timezone('Asia/Jakarta')->format('H:i')); ?> WIB</span>
        </div>
    </div>

    <!-- Responsive Table -->
    <div class="overflow-x-auto w-full">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-surface-container-high/60 text-on-surface font-caption text-caption uppercase tracking-wider font-semibold">
                    <th class="py-3.5 px-4 w-12 text-center">#</th>
                    <th class="py-3.5 px-4 min-w-[220px]">Nama Pengguna &amp; NIK</th>
                    <th class="py-3.5 px-4 min-w-[160px]">Username</th>
                    <th class="py-3.5 px-4 min-w-[240px]">Peran &amp; Kewenangan</th>
                    <th class="py-3.5 px-4 min-w-[120px]">Status Akun</th>
                    <th class="py-3.5 px-4 min-w-[130px]">Tanggal Dibuat</th>
                    <th class="py-3.5 px-4 text-center min-w-[130px] no-print">Aksi Cepat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-surface-container font-body-md text-body-md text-on-surface">
                <?php $__empty_1 = true; $__currentLoopData = $penggunas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $isAktif = $p->status === 'aktif';
                    ?>
                    <tr class="<?php echo \Illuminate\Support\Arr::toCssClasses(['hover:bg-surface-container-low transition-colors group', 'opacity-85' => !$isAktif]); ?>">
                        <td class="py-4 px-4 text-center text-outline font-label-md">
                            <?php echo e(str_pad($penggunas->firstItem() + $i, 2, '0', STR_PAD_LEFT)); ?>

                        </td>

                        <td class="py-4 px-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full <?php echo e($p->kelas_avatar); ?> flex items-center justify-center font-title-md font-semibold flex-shrink-0">
                                    <?php echo e($p->inisial); ?>

                                </div>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-body-semibold text-body-semibold <?php echo e($isAktif ? 'text-on-surface' : 'text-on-surface-variant'); ?> truncate">
                                        <?php echo e($p->nama); ?>

                                    </span>
                                    <span class="font-caption text-caption text-outline">
                                        NIK: <?php echo e($p->nik ?? '-'); ?>

                                    </span>
                                </div>
                            </div>
                        </td>

                        <td class="py-4 px-4 font-mono text-label-md <?php echo e($isAktif ? 'text-on-surface-variant' : 'text-outline'); ?> font-medium">
                            &#64;<?php echo e($p->username); ?>

                        </td>

                        <td class="py-4 px-4">
                            <div class="flex flex-col gap-0.5">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full <?php echo e($p->kelas_chip_peran); ?> font-label-sm text-label-sm font-semibold w-max">
                                    <span class="material-symbols-outlined text-[14px]"><?php echo e($p->ikon); ?></span>
                                    <?php echo e($p->label_peran); ?>

                                </div>
                                <span class="font-caption text-caption text-outline pl-1"><?php echo e($p->jabatan); ?></span>
                            </div>
                        </td>

                        <td class="py-4 px-4">
                            <?php if($isAktif): ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-medium">
                                    <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                                    Aktif
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container-highest text-outline font-label-sm text-label-sm font-medium">
                                    <span class="w-1.5 h-1.5 rounded-full bg-outline"></span>
                                    Nonaktif
                                </span>
                            <?php endif; ?>
                        </td>

                        <td class="py-4 px-4 font-caption text-caption <?php echo e($isAktif ? 'text-on-surface-variant' : 'text-outline'); ?> whitespace-nowrap">
                            <?php echo e($p->tanggal_dibuat->translatedFormat('d M Y')); ?>

                        </td>

                        <td class="py-4 px-4 text-center no-print">
                            <div class="flex items-center justify-center gap-1">
                                <!-- Edit Data Pengguna -->
                                <button type="button"
                                        data-open-edit
                                        data-mode="edit"
                                        data-action="<?php echo e(route('akun-peran.update', array_merge(['pengguna' => $p->id], request()->only(['q', 'peran', 'status', 'page'])))); ?>"
                                        data-nama="<?php echo e($p->nama); ?>"
                                        data-nik="<?php echo e($p->nik); ?>"
                                        data-username="<?php echo e($p->username); ?>"
                                        data-peran="<?php echo e($p->peran); ?>"
                                        data-label-peran="<?php echo e($p->label_peran); ?>"
                                        data-jabatan="<?php echo e($p->jabatan); ?>"
                                        data-status="<?php echo e($p->status); ?>"
                                        class="w-8 h-8 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-primary transition-colors flex items-center justify-center"
                                        title="Edit Data Pengguna">
                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                </button>

                                <!-- Kelola Peran & Hak -->
                                <button type="button"
                                        data-open-edit
                                        data-mode="role"
                                        data-action="<?php echo e(route('akun-peran.update', array_merge(['pengguna' => $p->id], request()->only(['q', 'peran', 'status', 'page'])))); ?>"
                                        data-nama="<?php echo e($p->nama); ?>"
                                        data-nik="<?php echo e($p->nik); ?>"
                                        data-username="<?php echo e($p->username); ?>"
                                        data-peran="<?php echo e($p->peran); ?>"
                                        data-label-peran="<?php echo e($p->label_peran); ?>"
                                        data-jabatan="<?php echo e($p->jabatan); ?>"
                                        data-status="<?php echo e($p->status); ?>"
                                        class="w-8 h-8 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-secondary transition-colors flex items-center justify-center"
                                        title="Kelola Peran &amp; Hak">
                                    <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
                                </button>

                                <!-- Toggle Status Aktif / Nonaktif -->
                                <form method="POST" action="<?php echo e(route('akun-peran.toggle-status', array_merge(['pengguna' => $p->id], request()->only(['q', 'peran', 'status', 'page'])))); ?>" class="inline">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>
                                    <?php if($isAktif): ?>
                                        <button type="submit"
                                                onclick="return confirm('Tangguhkan akses login pengguna <?php echo e(addslashes($p->nama)); ?>?')"
                                                class="w-8 h-8 rounded-lg text-on-surface-variant hover:bg-surface-container-highest hover:text-outline transition-colors flex items-center justify-center"
                                                title="Toggle Status Aktif">
                                            <span class="material-symbols-outlined text-[18px]">toggle_on</span>
                                        </button>
                                    <?php else: ?>
                                        <button type="submit"
                                                onclick="return confirm('Aktifkan kembali akses login pengguna <?php echo e(addslashes($p->nama)); ?>?')"
                                                class="w-8 h-8 rounded-lg text-secondary hover:bg-secondary-container transition-colors flex items-center justify-center"
                                                title="Aktifkan Akun">
                                            <span class="material-symbols-outlined text-[18px]">toggle_off</span>
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="py-12 px-4 text-center font-body-md text-body-md text-on-surface-variant">
                            Tidak ada akun yang cocok dengan kriteria pencarian atau filter saat ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Table Pagination Footer -->
    <div class="px-6 py-3.5 bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm border-t border-surface-container">
        <span class="font-caption text-caption text-on-surface-variant">
            <?php if($penggunas->total()): ?>
                Menampilkan <strong class="text-on-surface"><?php echo e($penggunas->firstItem()); ?> - <?php echo e($penggunas->lastItem()); ?></strong> dari <strong class="text-on-surface"><?php echo e($penggunas->total()); ?></strong> pengguna terdaftar
            <?php else: ?>
                Menampilkan <strong class="text-on-surface">0</strong> pengguna terdaftar
            <?php endif; ?>
        </span>

        <?php if($penggunas->hasPages()): ?>
            <div class="flex items-center gap-1 no-print">
                <?php if($penggunas->onFirstPage()): ?>
                    <button type="button" disabled class="h-8 px-2.5 rounded-md text-outline font-caption text-caption flex items-center justify-center opacity-50 cursor-not-allowed">
                        <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                        <span>Sebelumnya</span>
                    </button>
                <?php else: ?>
                    <a href="<?php echo e($penggunas->previousPageUrl()); ?>" class="h-8 px-2.5 rounded-md text-on-surface hover:bg-surface-container-high font-caption text-caption flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                        <span>Sebelumnya</span>
                    </a>
                <?php endif; ?>

                <?php $__currentLoopData = $penggunas->getUrlRange(1, $penggunas->lastPage()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($page === $penggunas->currentPage()): ?>
                        <span aria-current="page" class="h-8 w-8 rounded-md bg-primary-container text-surface font-body-semibold text-body-semibold text-center flex items-center justify-center">
                            <?php echo e($page); ?>

                        </span>
                    <?php else: ?>
                        <a href="<?php echo e($url); ?>" class="h-8 w-8 rounded-md hover:bg-surface-container-high text-on-surface font-body-md text-body-md text-center flex items-center justify-center transition-colors">
                            <?php echo e($page); ?>

                        </a>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <?php if($penggunas->hasMorePages()): ?>
                    <a href="<?php echo e($penggunas->nextPageUrl()); ?>" class="h-8 px-2.5 rounded-md text-on-surface hover:bg-surface-container-high font-caption text-caption flex items-center justify-center transition-colors">
                        <span>Berikutnya</span>
                        <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                    </a>
                <?php else: ?>
                    <button type="button" disabled class="h-8 px-2.5 rounded-md text-outline font-caption text-caption flex items-center justify-center opacity-50 cursor-not-allowed">
                        <span>Berikutnya</span>
                        <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/akun-peran/_tabel.blade.php ENDPATH**/ ?>