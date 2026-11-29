<?php $__env->startSection('title', 'Masuk | Desa Tirta App'); ?>
<?php $__env->startSection('content'); ?>
<div class="auth-wrap">
 <div class="auth-card">
  <section class="auth-left">
    <div>
      <div class="brand">
        <div class="brand-logo" aria-hidden="true">💧</div>
        <div>
          <div class="brand-name">TIRTA MAKMUR <span class="badge-pill">Resmi</span></div>
          <div class="brand-sub">BUMDes Desa Tirta Mandiri</div>
        </div>
      </div>
      <div class="chip"><i></i>Portal Akuntabilitas Desa Terpadu</div>
      <h2>Transparansi Usaha &amp;<br>Kesejahteraan Warga Desa.</h2>
      <p>Digitalisasi operasional Badan Usaha Milik Desa yang adaptif, aman, dan selaras penuh dengan tata kelola Kemendesa PDTT.</p>
      <div class="note">
        <b>Audit Trail Multi-Entitas</b>
        <p>Pencatatan real-time memvalidasi pembukuan kas, inventaris aset lumbung, dan dividen desa tanpa celah manipulasi ledger.</p>
      </div>
    </div>
    <div class="auth-meta"><span>Sistem v3.4.2 Production</span><span>Node Terisolasi Aman</span></div>
  </section>

  <section class="auth-right">
    <form method="POST" action="<?php echo e(route('login.store')); ?>">
      <?php echo csrf_field(); ?>
      <div class="eyebrow"><strong>Autentikasi Akun</strong><span>T.A. <?php echo e(date('Y')); ?> Semester I</span></div>
      <h1>Selamat Datang</h1>
      <p class="lead">Pilih tingkatan wewenang dan masukkan kredensial untuk sinkronisasi konsensus desa.</p>

      <label class="lbl" id="role-label">Wewenang Akses Terverifikasi</label>
      <div class="roles" role="radiogroup" aria-labelledby="role-label">
        <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <input type="radio" name="role" id="role-<?php echo e($key); ?>" value="<?php echo e($key); ?>"
                 data-goal="<?php echo e($r['goal']); ?>" data-desc="<?php echo e($r['desc']); ?>"
                 <?php if(old('role', 'pengelola') === $key): echo 'checked'; endif; ?>>
          <label for="role-<?php echo e($key); ?>"><?php echo e($r['label']); ?></label>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </div>
      <div class="route-pill" aria-live="polite">
        <span>Tujuan Sesi: <b id="goal"></b></span><small id="desc"></small>
      </div>

      <label class="lbl" for="username">NIK Penduduk atau Nama Akun Terdaftar</label>
      <div class="field">
        <input type="text" id="username" name="username" value="<?php echo e(old('username')); ?>"
               placeholder="Contoh: 3507142008920001 atau adm_desa" autocomplete="username" required>
        <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
      </div>

      <div class="field-head"><label class="lbl" for="password" style="margin:0 0 6px">Kata Sandi Portal</label><a href="#">Lupa kata sandi?</a></div>
      <div class="field">
        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi tersertifikasi" autocomplete="current-password" required>
      </div>

      <label class="remember"><input type="checkbox" name="remember" value="1"> Ingat otentikasi di perangkat ini selama 30 hari</label>
      <button type="submit" class="btn-primary">Masuk ke Sistem Desa →</button>

      <div class="assure">🔒 <span><b>Proteksi Terpusat:</b> Setiap riwayat login dienkripsi dan dipetakan ke log IP kantor desa untuk menjaga integritas keuangan publik.</span></div>
    </form>
    <div class="foot">
      <span>© <?php echo e(date('Y')); ?> Desa Tirta • BUMDes Digital Berdaya</span>
      <span><span class="tag">Kemendesa PDTT Ready</span> <span class="tag">SSL 256-Bit</span></span>
    </div>
  </section>
 </div>
</div>
<script>
  // Alur prototipe: memilih wewenang memperbarui "Tujuan Sesi"
  const goal = document.getElementById('goal'), desc = document.getElementById('desc');
  function sync(){ const c = document.querySelector('input[name=role]:checked'); goal.textContent = c.dataset.goal; desc.textContent = c.dataset.desc; }
  document.querySelectorAll('input[name=role]').forEach(i => i.addEventListener('change', sync)); sync();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Adam\Tugas Kuliah\S5\Prot Prot\BUMDes-ASP-\resources\views/auth/login.blade.php ENDPATH**/ ?>