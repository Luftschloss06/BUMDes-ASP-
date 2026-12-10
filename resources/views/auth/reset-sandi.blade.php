@extends('layouts.guest')
@section('title', 'Reset Kata Sandi | Desa Tirta App')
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
      <div class="chip"><i></i>Identitas Akun Terverifikasi</div>
      <h2>Amankan Kembali<br>Akun Anda.</h2>
      <p>Buat kata sandi baru yang kuat agar akses ke data keuangan BUMDes tetap terlindungi.</p>
      <div class="auth-steps">
        <div class="auth-step">
          <span class="num">1</span>
          <div><b>Verifikasi akun</b><p>Username dan email terdaftar telah cocok.</p></div>
        </div>
        <div class="auth-step on">
          <span class="num">2</span>
          <div><b>Buat kata sandi baru</b><p>Minimal 8 karakter dengan kombinasi huruf dan angka.</p></div>
        </div>
        <div class="auth-step">
          <span class="num">3</span>
          <div><b>Masuk kembali</b><p>Gunakan kata sandi baru untuk mengakses portal.</p></div>
        </div>
      </div>
    </div>
    <div class="auth-meta"><span>Bantuan: Admin Platform</span><span>Sesi Aman • SSL 256-Bit</span></div>
  </section>

  <section class="auth-right">
    <form method="POST" action="{{ route('password.update') }}">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <a class="auth-back" href="{{ route('password.request') }}">← Batalkan dan verifikasi ulang</a>

      @if ($errors->any())
        <div class="notice notice-err" role="alert">{{ $errors->first() }}</div>
      @endif

      <div class="eyebrow"><strong>Pemulihan Akses</strong><span>Langkah 2 dari 2</span></div>
      <h1>Buat Kata Sandi Baru</h1>
      <p class="lead">Akun <b>{{ $username }}</b> terverifikasi. Tentukan kata sandi baru, lalu masuk kembali ke portal.</p>

      <label class="lbl" for="password">Kata Sandi Baru</label>
      <div class="field">
        <div class="pw-wrap">
          <input type="password" id="password" name="password" placeholder="Minimal 8 karakter"
                 autocomplete="new-password" minlength="8" required autofocus>
          <button type="button" class="pw-toggle" data-target="password" aria-pressed="false">Lihat</button>
        </div>
        <div class="strength" id="strength" data-level="0" aria-hidden="true">
          <span></span><span></span><span></span><span></span>
        </div>
        <div class="strength-label" id="strength-label" aria-live="polite">Kekuatan kata sandi: belum diisi</div>
        <ul class="pw-checks">
          <li id="cek-panjang">Minimal 8 karakter</li>
          <li id="cek-huruf">Mengandung huruf</li>
          <li id="cek-angka">Mengandung angka</li>
        </ul>
        @error('password')<div class="err">{{ $message }}</div>@enderror
      </div>

      <label class="lbl" for="password_confirmation">Ulangi Kata Sandi Baru</label>
      <div class="field">
        <div class="pw-wrap">
          <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ketik ulang kata sandi baru"
                 autocomplete="new-password" minlength="8" required>
          <button type="button" class="pw-toggle" data-target="password_confirmation" aria-pressed="false">Lihat</button>
        </div>
        <p class="field-hint" id="match-hint">Ketik ulang kata sandi yang sama.</p>
      </div>

      <button type="submit" class="btn-primary">Simpan Kata Sandi Baru →</button>

      <div class="assure">⏳ <span><b>Sesi pemulihan {{ $menit }} menit:</b> Selesaikan sebelum waktu habis. Jika kedaluwarsa, ulangi verifikasi dari awal.</span></div>
    </form>
    <div class="foot">
      <span>© {{ date('Y') }} Desa Tirta • BUMDes Digital Berdaya</span>
      <span><span class="tag">Kemendesa PDTT Ready</span> <span class="tag">SSL 256-Bit</span></span>
    </div>
  </section>
 </div>
</div>
<script>
  const pw = document.getElementById('password');
  const pw2 = document.getElementById('password_confirmation');
  const bars = document.querySelectorAll('#strength span');
  const strengthBox = document.getElementById('strength');
  const strengthLabel = document.getElementById('strength-label');
  const cekPanjang = document.getElementById('cek-panjang');
  const cekHuruf = document.getElementById('cek-huruf');
  const cekAngka = document.getElementById('cek-angka');
  const matchHint = document.getElementById('match-hint');
  const labelKekuatan = ['belum diisi', 'lemah', 'cukup', 'kuat', 'sangat kuat'];

  function skorKekuatan(nilai) {
    if (!nilai) return 0;
    let skor = 0;
    if (nilai.length >= 8) skor++;
    if (/[a-z]/.test(nilai) && /[A-Z]/.test(nilai)) skor++;
    if (/\d/.test(nilai)) skor++;
    if (/[^A-Za-z0-9]/.test(nilai) || nilai.length >= 12) skor++;
    return Math.min(4, Math.max(1, skor));
  }

  function syncPassword() {
    const nilai = pw.value;
    const level = skorKekuatan(nilai);
    strengthBox.dataset.level = String(level);
    bars.forEach((bar, i) => bar.classList.toggle('on', i < level));
    strengthLabel.textContent = 'Kekuatan kata sandi: ' + labelKekuatan[level];

    cekPanjang.classList.toggle('ok', nilai.length >= 8);
    cekHuruf.classList.toggle('ok', /[A-Za-z]/.test(nilai));
    cekAngka.classList.toggle('ok', /\d/.test(nilai));

    const cocok = pw2.value.length > 0 && pw2.value === nilai;
    matchHint.textContent = pw2.value.length === 0
      ? 'Ketik ulang kata sandi yang sama.'
      : (cocok ? 'Kata sandi cocok.' : 'Kata sandi belum cocok.');
    matchHint.classList.toggle('ok', cocok);
  }

  pw.addEventListener('input', syncPassword);
  pw2.addEventListener('input', syncPassword);

  document.querySelectorAll('.pw-toggle').forEach((tombol) => {
    tombol.addEventListener('click', () => {
      const input = document.getElementById(tombol.dataset.target);
      const tampil = input.type === 'password';
      input.type = tampil ? 'text' : 'password';
      tombol.textContent = tampil ? 'Sembunyikan' : 'Lihat';
      tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
    });
  });

  syncPassword();
</script>
@endsection
