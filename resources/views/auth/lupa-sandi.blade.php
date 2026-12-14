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
      <h2>Pulihkan Akses<br>ke Portal BUMDes.</h2>
      <p>Verifikasi akun untuk membuat kata sandi baru.</p>
    </div>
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
      <p class="lead">Masukkan username dan email terdaftar untuk melanjutkan.</p>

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
    </form>
  </section>
 </div>
</div>
@endsection
