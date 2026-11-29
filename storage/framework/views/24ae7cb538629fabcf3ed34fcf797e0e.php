<?php
    $bukaModalTambah = $errors->any() && !$errors->has('kapasitas') && old('_form') === 'tambah';
?>

<div id="modal-tambah-pengguna" class="fixed inset-0 z-50 bg-inverse-surface/40 backdrop-blur-sm flex items-center justify-center p-4 <?php echo e($bukaModalTambah ? '' : 'hidden'); ?>">
    <div class="bg-surface-container-lowest w-full max-w-xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-surface-container-low flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-primary-container text-surface flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">person_add</span>
                </div>
                <div>
                    <h3 class="font-title-md text-title-md text-on-surface font-semibold">Formulir Tambah Pengguna Baru</h3>
                    <p class="font-caption text-caption text-on-surface-variant">BUMDes Tirta Mandiri Sejahtera</p>
                </div>
            </div>
            <button type="button" data-close-tambah class="w-8 h-8 rounded-lg hover:bg-surface-container-highest text-on-surface-variant flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <!-- Modal Body (Scrollable Form) -->
        <form id="form-user-registry" method="POST" action="<?php echo e(route('akun-peran.store')); ?>" class="p-6 overflow-y-auto space-y-space-md">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="_form" value="tambah" />

            <!-- Input Nama Lengkap -->
            <div class="space-y-1.5">
                <label class="block font-label-md text-label-md text-on-surface">Nama Lengkap Pengguna <span class="text-error">*</span></label>
                <input name="nama" value="<?php echo e(old('_form') === 'tambah' ? old('nama') : ''); ?>" type="text" required placeholder="Contoh: Raden Mas Danang Sutrisno, S.T." class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none" />
                <?php if(old('_form') === 'tambah'): ?>
                    <?php $__errorArgs = ['nama'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="font-caption text-caption text-error"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <?php endif; ?>
            </div>

            <!-- Input NIK & Username Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface">Nomor Induk Kependudukan (NIK)</label>
                    <input name="nik" value="<?php echo e(old('_form') === 'tambah' ? old('nik') : ''); ?>" type="text" inputmode="numeric" maxlength="16" placeholder="16 Digit NIK Desa" class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none" />
                    <?php if(old('_form') === 'tambah'): ?>
                        <?php $__errorArgs = ['nik'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="font-caption text-caption text-error"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <?php endif; ?>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="block font-label-md text-label-md text-on-surface">Username Unik <span class="text-error">*</span></label>
                        <span class="text-[11px] font-caption text-secondary font-semibold">Tersedia</span>
                    </div>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-outline font-mono text-[14px]">&#64;</span>
                        <input name="username" value="<?php echo e(old('_form') === 'tambah' ? old('username') : ''); ?>" type="text" required placeholder="nama.unit" class="w-full h-[46px] pl-8 pr-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none" />
                    </div>
                    <?php if(old('_form') === 'tambah'): ?>
                        <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="font-caption text-caption text-error"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Password & Konfirmasi Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface">Kata Sandi <span class="text-error">*</span></label>
                    <input name="password" type="password" required minlength="8" placeholder="Minimal 8 karakter kombinasi" class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none" />
                    <?php if(old('_form') === 'tambah'): ?>
                        <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="font-caption text-caption text-error"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <?php endif; ?>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface">Ulangi Kata Sandi <span class="text-error">*</span></label>
                    <input name="password_confirmation" type="password" required minlength="8" placeholder="Ketik ulang kata sandi" class="w-full h-[46px] px-4 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:bg-surface-container-lowest focus:outline-none" />
                </div>
            </div>

            <!-- Role Selector Option Cards -->
            <div class="space-y-2">
                <label class="block font-label-md text-label-md text-on-surface">Pilih Peran &amp; Hak Otoritas <span class="text-error">*</span></label>
                <div class="grid grid-cols-1 gap-2">
                    <?php
                        $selectedRole = old('_form') === 'tambah' ? old('peran', 'pengelola') : 'pengelola';
                    ?>
                    <?php $__currentLoopData = \App\Models\Pengguna::PERAN; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kode => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <label class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low cursor-pointer hover:bg-surface-container transition-colors">
                            <input type="radio" name="peran" value="<?php echo e($kode); ?>" <?php if($selectedRole === $kode): echo 'checked'; endif; ?> class="mt-1 accent-primary" />
                            <div class="space-y-0.5">
                                <span class="font-body-semibold text-body-semibold text-on-surface"><?php echo e($label); ?></span>
                                <p class="font-caption text-caption text-on-surface-variant"><?php echo e(\App\Models\Pengguna::DESKRIPSI_PERAN[$kode]); ?></p>
                            </div>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>

            <!-- Status Radio Selection -->
            <div class="space-y-2">
                <label class="block font-label-md text-label-md text-on-surface">Status Aktivasi Akun</label>
                <?php
                    $selectedStatus = old('_form') === 'tambah' ? old('status', 'aktif') : 'aktif';
                ?>
                <div class="flex flex-wrap items-center gap-6">
                    <label class="flex items-center gap-2 cursor-pointer font-body-md text-body-md text-on-surface">
                        <input type="radio" name="status" value="aktif" <?php if($selectedStatus === 'aktif'): echo 'checked'; endif; ?> class="accent-secondary" />
                        <span>Aktif (Dapat Login Langsung)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer font-body-md text-body-md text-on-surface-variant">
                        <input type="radio" name="status" value="nonaktif" <?php if($selectedStatus === 'nonaktif'): echo 'checked'; endif; ?> class="accent-outline" />
                        <span>Nonaktif (Tangguhkan)</span>
                    </label>
                </div>
            </div>

            <!-- Validation Notice Box -->
            <div class="p-3 bg-surface-container-high/60 rounded-lg text-[12px] font-caption text-on-surface-variant flex items-start gap-2">
                <span class="material-symbols-outlined text-[16px] text-primary flex-shrink-0 mt-0.5">info</span>
                <span>Akun hanya terikat pada BUMDes Tirta Mandiri. Akun yang dinonaktifkan secara otomatis diblokir dari proses otentikasi login mobile maupun desktop.</span>
            </div>

            <!-- Modal Action Buttons -->
            <div class="pt-4 flex items-center justify-end gap-space-sm">
                <button type="button" data-close-tambah class="h-11 px-5 rounded-lg bg-surface-container-high hover:bg-surface-container-highest text-on-surface font-body-semibold text-body-semibold transition-colors">
                    Batal
                </button>
                <button type="submit" class="h-11 px-6 rounded-lg bg-primary-container text-surface hover:bg-primary font-body-semibold text-body-semibold transition-all shadow-sm">
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>
<?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/akun-peran/_modal-tambah.blade.php ENDPATH**/ ?>