@extends('layouts.guest')
@section('title', 'Masuk | Desa Tirta App')
@section('content')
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
      <h2>Transparansi Usaha &amp;<br>Kesejahteraan Warga Desa.</h2>
      <p>Pengelolaan keuangan, layanan air, dan aset BUMDes dalam satu sistem.</p>
    </div>
  </section>

  <section class="auth-right">
    <form method="POST" action="{{ route('login.store') }}">
      @csrf
      @if (session('sukses'))
        <div class="notice notice-ok" role="status">{{ session('sukses') }}</div>
      @endif
      @if (session('status'))
        <div class="notice" role="alert">{{ session('status') }}</div>
      @endif
      <div class="eyebrow"><strong>Autentikasi Akun</strong></div>
      <h1>Selamat Datang</h1>
      <p class="lead">Masukkan akun dan kata sandi untuk melanjutkan.</p>

      <label class="lbl" id="role-label">Wewenang Akses Terverifikasi</label>
      <div class="roles" role="radiogroup" aria-labelledby="role-label">
        @foreach ($roles as $key => $r)
          <input type="radio" name="role" id="role-{{ $key }}" value="{{ $key }}"
                 data-goal="{{ $r['goal'] }}" data-desc="{{ $r['desc'] }}"
                 @checked(old('role', 'pengelola') === $key)>
          <label for="role-{{ $key }}">{{ $r['label'] }}</label>
        @endforeach
      </div>
      <div class="route-pill" aria-live="polite">
        <span>Tujuan Sesi: <b id="goal"></b></span><small id="desc"></small>
      </div>

      <label class="lbl" for="username">NIK Penduduk atau Nama Akun Terdaftar</label>
      <div class="field">
        <input type="text" id="username" name="username" value="{{ old('username') }}"
               placeholder="Contoh: 3507142008920001 atau adm_desa" autocomplete="username" required>
        @error('username')<div class="err">{{ $message }}</div>@enderror
      </div>

      <div class="field-head"><label class="lbl" for="password" style="margin:0 0 6px">Kata Sandi Portal</label><a href="{{ route('password.request') }}">Lupa kata sandi?</a></div>
      <div class="field">
        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi tersertifikasi" autocomplete="current-password" required>
      </div>

      <label class="remember"><input type="checkbox" name="remember" value="1"> Ingat otentikasi di perangkat ini selama 30 hari</label>
      <button type="submit" class="btn-primary">Masuk ke Sistem Desa →</button>
    </form>
  </section>
 </div>
</div>
<script>
  // Jika halaman dipulihkan dari bfcache (mis. tombol Back setelah logout),
  // muat ulang agar token CSRF yang ditampilkan selalu yang terbaru.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted) window.location.reload();
  });

  // Alur prototipe: memilih wewenang memperbarui "Tujuan Sesi"
  const goal = document.getElementById('goal'), desc = document.getElementById('desc');
  function sync(){ const c = document.querySelector('input[name=role]:checked'); goal.textContent = c.dataset.goal; desc.textContent = c.dataset.desc; }
  document.querySelectorAll('input[name=role]').forEach(i => i.addEventListener('change', sync)); sync();
</script>
@endsection
