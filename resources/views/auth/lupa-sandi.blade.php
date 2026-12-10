@extends('layouts.guest')
@section('title', 'Lupa Kata Sandi | Desa Tirta App')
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
      <div class="chip"><i></i>Pemulihan Akses Terverifikasi</div>
      <h2>Pulihkan Akses<br>ke Portal BUMDes.</h2>
      <p>Verifikasi identitas akun Anda untuk membuat kata sandi baru tanpa perlu menunggu bantuan admin.</p>
      <div class="auth-steps">
        <div class="auth-step on">
          <span class="num">1</span>
          <div><b>Verifikasi akun</b><p>Cocokkan username dengan email yang terdaftar.</p></div>
        </div>
        <div class="auth-step">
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
    <form method="POST" action="{{ route('password.verify') }}">
      @csrf
      <a class="auth-back" href="{{ route('login') }}">← Kembali ke halaman masuk</a>

      @if (session('status'))
        <div class="notice" role="status">{{ session('status') }}</div>
      @endif
      @if ($errors->any())
        <div class="notice notice-err" role="alert">{{ $errors->first() }}</div>
      @endif

      <div class="eyebrow"><strong>Pemulihan Akses</strong><span>Langkah 1 dari 2</span></div>
      <h1>Lupa Kata Sandi</h1>
      <p class="lead">Masukkan username dan email terdaftar. Kami akan mencocokkan keduanya sebelum Anda membuat kata sandi baru.</p>

      <label class="lbl" for="username">Username Akun</label>
      <div class="field">
        <input type="text" id="username" name="username" value="{{ old('username') }}"
               placeholder="Contoh: pengelola.bd01" autocomplete="username" required autofocus>
        @error('username')<div class="err">{{ $message }}</div>@enderror
      </div>

      <label class="lbl" for="email">Email Terdaftar</label>
      <div class="field">
        <input type="email" id="email" name="email" value="{{ old('email') }}"
               placeholder="nama@desatirta.example.id" autocomplete="email" required>
        <p class="field-hint">Email tercatat pada menu Akun &amp; Peran. Hubungi Admin Platform bila email tidak diketahui.</p>
        @error('email')<div class="err">{{ $message }}</div>@enderror
      </div>

      <button type="submit" class="btn-primary">Verifikasi Akun &amp; Lanjutkan →</button>

      <div class="assure">🔒 <span><b>Verifikasi aman:</b> Percobaan yang gagal berulang kali dibatasi otomatis untuk mencegah penyalahgunaan akun.</span></div>
    </form>
    <div class="foot">
      <span>© {{ date('Y') }} Desa Tirta • BUMDes Digital Berdaya</span>
      <span><span class="tag">Kemendesa PDTT Ready</span> <span class="tag">SSL 256-Bit</span></span>
    </div>
  </section>
 </div>
</div>
@endsection
