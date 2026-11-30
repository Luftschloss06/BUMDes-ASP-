@extends('layouts.app-akun')

@section('title', 'Koreksi Transaksi ' . $transaksi->nomor_transaksi)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <a href="{{ route('transaksi-keuangan.show', $transaksi->nomor_transaksi) }}" class="text-sm text-primary">← Kembali ke detail transaksi</a>
        <h1 class="mt-2 text-2xl font-bold text-on-surface">Koreksi Transaksi</h1>
        <p class="text-on-surface-variant">{{ $transaksi->nomor_transaksi }}</p>
    </div>

    @if(session('error'))
        <div class="rounded-lg bg-error-container p-4 text-on-error-container">{{ session('error') }}</div>
    @endif

    <div class="rounded-xl bg-surface-container-lowest p-6 shadow-sm">
        <dl class="grid gap-4 sm:grid-cols-2 text-sm">
            <div><dt class="text-on-surface-variant">Unit usaha</dt><dd class="font-semibold">{{ $transaksi->unitUsaha?->nama_unit ?? '-' }}</dd></div>
            <div><dt class="text-on-surface-variant">Akun</dt><dd class="font-semibold">{{ $transaksi->akunKeuangan?->label_lengkap ?? '-' }}</dd></div>
            <div><dt class="text-on-surface-variant">Nominal saat ini</dt><dd class="font-semibold">{{ $transaksi->nominal_rupiah }}</dd></div>
            <div><dt class="text-on-surface-variant">Status</dt><dd class="font-semibold">{{ $transaksi->status }}</dd></div>
        </dl>
    </div>

    @if($transaksi->status !== 'voided')
    <form action="{{ route('transaksi-keuangan.koreksi.update', $transaksi->nomor_transaksi) }}" method="POST" enctype="multipart/form-data" class="rounded-xl bg-surface-container-lowest p-6 shadow-sm space-y-4">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm">Unit Usaha
                <select name="unit_usaha_id" required class="mt-1 w-full rounded-lg border p-2">
                    @foreach($unitUsahas as $unit)
                        <option value="{{ $unit->id }}" @selected($transaksi->unit_usaha_id === $unit->id)>{{ $unit->nama_unit }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm">Akun Keuangan
                <select name="akun_keuangan_id" required class="mt-1 w-full rounded-lg border p-2">
                    @foreach($akunKeuangans as $akun)
                        <option value="{{ $akun->id }}" @selected($transaksi->akun_keuangan_id === $akun->id)>{{ $akun->label_lengkap }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm">Metode Pembayaran
                <input name="metode_pembayaran" value="{{ old('metode_pembayaran', $transaksi->metode_pembayaran) }}" required class="mt-1 w-full rounded-lg border p-2">
            </label>
            <label class="block text-sm">Nominal
                <input type="number" name="nominal" min="100" value="{{ old('nominal', $transaksi->nominal) }}" required class="mt-1 w-full rounded-lg border p-2">
            </label>
        </div>
        <label class="block text-sm">Nama Pelanggan
            <input name="pelanggan_nama" value="{{ old('pelanggan_nama', $transaksi->pelanggan_nama) }}" class="mt-1 w-full rounded-lg border p-2">
        </label>
        <label class="block text-sm">Uraian
            <textarea name="uraian" required rows="3" class="mt-1 w-full rounded-lg border p-2">{{ old('uraian', $transaksi->uraian) }}</textarea>
        </label>
        <label class="block text-sm">Alasan Koreksi / Berita Acara
            <textarea name="alasan_koreksi" required minlength="10" rows="3" class="mt-1 w-full rounded-lg border p-2">{{ old('alasan_koreksi') }}</textarea>
        </label>
        <label class="block text-sm">Bukti Koreksi
            <input type="file" name="new_evidence" accept="image/jpeg,image/png,application/pdf" class="mt-1 w-full rounded-lg border p-2">
        </label>
        <button class="rounded-lg bg-primary px-5 py-3 font-semibold text-on-primary">Simpan Koreksi</button>
    </form>
    @else
        <div class="rounded-lg bg-error-container p-4 text-on-error-container">Transaksi void tidak dapat dikoreksi.</div>
    @endif
</div>
@endsection
