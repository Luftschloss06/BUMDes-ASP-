@extends('layouts.app-akun')

@section('title', "Detail Transaksi {$transaksi->nomor_transaksi} — Desa Tirta App")

@section('content')
@php
    $isVoided = $transaksi->status === 'voided';
    $isIncome = $transaksi->jenis_arus === 'in';
@endphp

<div class="flex flex-col w-full space-y-space-lg">
    <!-- Flash Notifications -->
    @if(session('success'))
        <div class="no-print rounded-xl bg-secondary-container text-on-secondary-fixed px-4 py-3 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[20px]">check_circle</span>
                <span class="font-body-semibold text-body-semibold">{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-on-surface-variant hover:text-on-surface" type="button">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="no-print rounded-xl bg-error-container text-on-error-container px-4 py-3 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-error text-[20px]">error</span>
                <span class="font-body-semibold text-body-semibold">
                    {{ session('error') ?? $errors->first() }}
                </span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-on-error-container hover:opacity-75" type="button">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    <!-- A. Header Section -->
    <header class="flex flex-col gap-space-md">
        <!-- Breadcrumb & Navigation Info -->
        <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant flex-wrap">
            <a class="hover:text-primary transition-colors flex items-center gap-1" href="{{ route('transaksi-keuangan.index') }}">
                <span class="material-symbols-outlined text-[15px]">home</span>
                <span>Beranda</span>
            </a>
            <span class="text-outline-variant">/</span>
            <span>Operasional</span>
            <span class="text-outline-variant">/</span>
            <a class="hover:text-primary transition-colors" href="{{ route('transaksi-keuangan.index') }}">Transaksi Keuangan</a>
            <span class="text-outline-variant">/</span>
            <span class="font-body-semibold text-primary">Detail Transaksi #{{ $transaksi->nomor_transaksi }}</span>
        </div>

        <!-- Title and Actions Toolbar -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
            <div class="space-y-1">
                <div class="flex items-center gap-space-sm flex-wrap">
                    <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">
                        Detail Transaksi {{ $transaksi->nomor_transaksi }}
                    </h1>

                    <!-- Vibrant Status Badge -->
                    @if($isVoided)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-error-container text-error font-label-sm text-label-sm font-semibold">
                            <span class="w-2 h-2 rounded-full bg-error"></span>
                            Dibatalkan (Voided)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">
                            <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                            Selesai (Tervalidasi)
                        </span>
                    @endif

                    <!-- Cash Flow Type Badge -->
                    @if($isIncome)
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container-high text-primary font-label-sm text-label-sm">
                            <span class="material-symbols-outlined text-[16px] text-primary">arrow_downward_alt</span>
                            Pemasukan Kas
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-tertiary-fixed text-tertiary font-label-sm text-label-sm">
                            <span class="material-symbols-outlined text-[16px] text-tertiary">arrow_upward_alt</span>
                            Pengeluaran Kas
                        </span>
                    @endif
                </div>

                <p class="font-caption text-caption text-on-surface-variant">
                    Pencatatan {{ $isIncome ? 'kas masuk' : 'kas keluar' }} operasional {{ $transaksi->unitUsaha->nama_unit ?? 'Unit Usaha' }} terhubung ke Buku Besar Akuntansi BUMDes.
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="no-print flex items-center gap-space-sm flex-wrap shrink-0">
                <a class="inline-flex items-center gap-1.5 h-11 px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-semibold text-body-semibold shadow-sm hover:bg-surface-container transition-colors"
                   href="{{ route('transaksi-keuangan.index') }}">
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    <span>Kembali</span>
                </a>

                <a class="inline-flex items-center gap-1.5 h-11 px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-semibold text-body-semibold shadow-sm hover:bg-surface-container transition-colors"
                   href="{{ route('transaksi-keuangan.kuitansi', $transaksi->nomor_transaksi) }}"
                   target="_blank">
                    <span class="material-symbols-outlined text-[18px]">print</span>
                    <span>Cetak Bukti Kuitansi</span>
                </a>

                @if(!$isVoided && in_array(auth()->user()->role, ['pengelola', 'admin']))
                    <a href="{{ route('transaksi-keuangan.koreksi.edit', $transaksi->nomor_transaksi) }}"
                       class="inline-flex items-center gap-1.5 h-11 px-4 rounded-lg bg-primary text-on-primary font-body-semibold text-body-semibold shadow-sm hover:bg-primary-container transition-colors active:scale-95">
                        <span class="material-symbols-outlined text-[18px]">edit_note</span>
                        <span>Koreksi Transaksi</span>
                    </a>
                    <button onclick="openModal('modal-edit')"
                            class="hidden inline-flex items-center gap-1.5 h-11 px-4 rounded-lg bg-primary text-on-primary font-body-semibold text-body-semibold shadow-sm hover:bg-primary-container transition-colors active:scale-95"
                            type="button">
                        <span class="material-symbols-outlined text-[18px]">edit_note</span>
                        <span>Edit / Koreksi</span>
                    </button>

                    <button onclick="openModal('modal-void')"
                            class="inline-flex items-center gap-1.5 h-11 px-4 rounded-lg bg-error-container text-on-error-container font-body-semibold text-body-semibold shadow-sm hover:bg-error hover:text-on-error transition-colors active:scale-95"
                            type="button">
                        <span class="material-symbols-outlined text-[18px]">cancel</span>
                        <span>Batalkan</span>
                    </button>
                @endif
            </div>
        </div>
    </header>

    <!-- B. 2-Column Content Layout (7:5 Split) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop items-start">
        <!-- LEFT COLUMN (7 Cols): Informasi Utama & Rincian Transaksi -->
        <div class="lg:col-span-7 space-y-space-lg">
            <!-- 1. Ringkasan Nominal & Metadata Card -->
            <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden">
                <!-- Prominent Banner Header -->
                <div class="p-space-lg bg-gradient-to-r from-primary-container/10 via-primary-container/5 to-transparent flex flex-col md:flex-row md:items-end justify-between gap-space-md">
                    <div class="space-y-1">
                        <span class="font-caption text-caption uppercase tracking-wider text-on-surface-variant font-medium">
                            {{ $isIncome ? 'Nominal Transaksi Masuk' : 'Nominal Transaksi Keluar' }}
                        </span>
                        <div class="flex items-baseline gap-space-xs">
                            <span class="font-metric-lg text-metric-lg {{ $isVoided ? 'text-error line-through' : ($isIncome ? 'text-primary' : 'text-tertiary') }} font-bold tracking-tight">
                                {{ $transaksi->nominal_rupiah }}
                            </span>
                            <span class="font-caption text-caption text-secondary font-semibold">IDR</span>
                        </div>

                        @if($isVoided)
                            <div class="flex items-center gap-1 text-error text-body-semibold">
                                <span class="material-symbols-outlined text-[16px]">cancel</span>
                                <span class="font-label-sm text-label-sm">Transaksi Dibatalkan — Dikecualikan dari Saldo Kas</span>
                            </div>
                        @else
                            <div class="flex items-center gap-1 text-primary text-body-semibold">
                                <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                <span class="font-label-sm text-label-sm">
                                    {{ $isIncome ? 'Sudah Diterima di Rekening Kasir Balai Desa' : 'Sudah Dibayarkan dari Kasir Balai Desa' }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="bg-surface-container-lowest px-space-md py-space-sm rounded-lg shadow-sm flex items-center gap-2">
                        <span class="material-symbols-outlined {{ $transaksi->unitUsaha->warna_ikon ?? 'text-primary' }} text-[20px]">
                            {{ $transaksi->unitUsaha->ikon ?? 'water_drop' }}
                        </span>
                        <div class="flex flex-col text-left">
                            <span class="font-caption text-caption text-on-surface-variant leading-none">Unit Usaha BUMDes</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface leading-tight mt-0.5">
                                {{ $transaksi->unitUsaha->nama_unit ?? '-' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Metadata Grid -->
                <div class="p-space-lg space-y-space-md">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-gutter-desktop gap-y-space-md">
                        <div>
                            <span class="font-caption text-caption text-on-surface-variant block mb-1">Tanggal &amp; Waktu Transaksi</span>
                            <div class="flex items-center gap-2 text-on-surface font-body-semibold text-body-semibold">
                                <span class="material-symbols-outlined text-outline text-[18px]">calendar_today</span>
                                <span>{{ $transaksi->tanggal_transaksi->translatedFormat('l, d M Y') }}</span>
                                <span class="text-outline-variant">•</span>
                                <span class="text-on-surface-variant">{{ $transaksi->tanggal_transaksi->format('H:i:s') }} WIB</span>
                            </div>
                        </div>

                        <div>
                            <span class="font-caption text-caption text-on-surface-variant block mb-1">Metode Pembayaran</span>
                            <div class="flex items-center gap-2 text-on-surface font-body-semibold text-body-semibold">
                                <span class="material-symbols-outlined text-outline text-[18px]">point_of_sale</span>
                                <span>{{ $transaksi->metode_pembayaran }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="font-caption text-caption text-on-surface-variant block mb-1">Kategori Akun Akuntansi</span>
                            <div class="flex items-center gap-2 text-on-surface font-body-semibold text-body-semibold">
                                <span class="px-2 py-0.5 rounded bg-surface-container text-primary font-mono text-[12px]">
                                    {{ $transaksi->akunKeuangan->kode_akun ?? '-' }}
                                </span>
                                <span class="truncate">{{ $transaksi->akunKeuangan->nama_akun ?? '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="font-caption text-caption text-on-surface-variant block mb-1">Entitas Pelanggan / Warga</span>
                            <div class="flex items-center gap-2 text-on-surface font-body-semibold text-body-semibold">
                                <span class="material-symbols-outlined text-outline text-[18px]">group</span>
                                <span class="truncate">{{ $transaksi->pelanggan_nama ?? '-' }}</span>
                                @if($transaksi->pelanggan_kode)
                                    <span class="text-caption text-outline font-normal">({{ $transaksi->pelanggan_kode }})</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Keterangan Transaksi -->
                    <div class="pt-space-sm">
                        <span class="font-caption text-caption text-on-surface-variant block mb-1">Keterangan / Catatan Transaksi</span>
                        <div class="p-space-md rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md leading-relaxed">
                            "{{ $transaksi->uraian }}"
                        </div>
                    </div>

                    <!-- Alasan Pembatalan (jika Void) -->
                    @if($isVoided && $transaksi->alasan_pembatalan)
                        <div class="p-space-md rounded-lg bg-error-container/60 text-on-error-container">
                            <div class="flex items-center gap-1.5 font-body-semibold text-body-semibold">
                                <span class="material-symbols-outlined text-[18px] text-error">report</span>
                                <span>Berita Acara Pembatalan (Void)</span>
                            </div>
                            <p class="font-body-md text-body-md mt-1">{{ $transaksi->alasan_pembatalan }}</p>
                            <span class="font-caption text-caption block mt-1 opacity-80">
                                Dibatalkan oleh {{ $transaksi->dibatalkan_oleh }} pada {{ optional($transaksi->dibatalkan_pada)->format('d M Y, H:i') }} WIB
                            </span>
                        </div>
                    @endif

                    <!-- Lampiran / Bukti Fisik -->
                    <div class="pt-space-sm">
                        <span class="font-caption text-caption text-on-surface-variant block mb-2">Lampiran Berkas &amp; Bukti Fisik</span>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between p-space-md rounded-lg bg-surface-container gap-space-md">
                            <div class="flex items-center gap-space-md min-w-0">
                                <button onclick="openModal('modal-attachment')"
                                        type="button"
                                        class="w-16 h-16 rounded-lg overflow-hidden shrink-0 shadow-sm relative group bg-surface-container-highest cursor-pointer">
                                    <img alt="Official paper receipt slip with stamp printed by village office thermal terminal"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform"
                                         src="{{ asset($transaksi->lampiran_path ?? 'images/struk-pam-sample.svg') }}"/>
                                    <div class="absolute inset-0 bg-primary/20 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <span class="material-symbols-outlined text-on-primary text-[20px]">zoom_in</span>
                                    </div>
                                </button>
                                <div class="flex flex-col truncate">
                                    <span class="font-body-semibold text-body-semibold text-on-surface truncate">
                                        {{ $transaksi->lampiran_nama ?? 'STRUK-PAM-20241024-001.jpg' }}
                                    </span>
                                    <span class="font-caption text-caption text-on-surface-variant">
                                        {{ $transaksi->lampiran_keterangan ?? 'Struk Cetak Thermal Loket • 342 KB • JPG' }}
                                    </span>
                                    <span class="font-caption text-caption text-secondary font-medium">
                                        {{ $transaksi->lampiran_validasi ?? 'Tanda Tangan & Cap Valid' }}
                                    </span>
                                </div>
                            </div>

                            <div class="no-print flex items-center gap-space-xs shrink-0">
                                <button onclick="openModal('modal-attachment')"
                                        class="inline-flex items-center gap-1 px-3 py-2 rounded-lg bg-surface-container-lowest text-primary hover:bg-surface-container-high transition-colors font-body-semibold text-body-semibold shadow-sm"
                                        type="button">
                                    <span class="material-symbols-outlined text-[18px]">visibility</span>
                                    <span>Lihat Berkas</span>
                                </button>
                                <a href="{{ route('transaksi-keuangan.lampiran.download', $transaksi->nomor_transaksi) }}"
                                   class="p-2 rounded-lg bg-surface-container-lowest text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-colors shadow-sm inline-flex items-center justify-center"
                                   title="Unduh File">
                                    <span class="material-symbols-outlined text-[18px]">download</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Rincian Informasi Akuntansi & Jurnal Otomatis (UC11) -->
            <div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg space-y-space-md">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-[22px]">account_balance_wallet</span>
                            <h2 class="font-title-md text-title-md text-on-surface">Pencatatan Buku Jurnal Otomatis</h2>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant mt-0.5">
                            Sistem double-entry pembukuan standar keuangan desa (SAK-ETAP BUMDes)
                        </p>
                    </div>
                    <div class="flex items-center gap-space-sm">
                        <span class="font-caption text-caption text-on-surface-variant">No. Jurnal:</span>
                        <span class="font-mono font-semibold text-primary bg-primary-fixed/40 px-2 py-1 rounded text-[13px]">
                            {{ $transaksi->nomor_jurnal }}
                        </span>
                    </div>
                </div>

                <!-- Balance Indicator Pill -->
                @if($isVoided)
                    <div class="px-space-md py-2.5 rounded-lg bg-error-container/50 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-error font-body-semibold text-body-semibold">
                            <span class="material-symbols-outlined text-[18px]">block</span>
                            <span>Status Jurnal: Dibatalkan (Void Ledger)</span>
                        </div>
                        <span class="font-caption text-caption text-error">Tidak Diposting ke Laba Rugi</span>
                    </div>
                @else
                    <div class="px-space-md py-2.5 rounded-lg bg-secondary-container/50 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-on-secondary-container font-body-semibold text-body-semibold">
                            <span class="material-symbols-outlined text-[18px]">verified</span>
                            <span>Status Keseimbangan: {{ $transaksi->is_seimbang ? 'Seimbang (Debit = Kredit)' : 'Tidak Seimbang' }}</span>
                        </div>
                        <span class="font-caption text-caption text-on-secondary-container">
                            Selisih: Rp {{ number_format(abs($transaksi->total_debit - $transaksi->total_kredit), 2, ',', '.') }}
                        </span>
                    </div>
                @endif

                <!-- Double-entry Accounting Table -->
                <div class="overflow-x-auto rounded-lg bg-surface-container-low shadow-sm">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface-container font-caption text-caption text-on-surface uppercase tracking-wider">
                                <th class="py-3 px-space-md font-semibold">Kode &amp; Nama Akun</th>
                                <th class="py-3 px-space-md font-semibold text-right">Debit (Dr)</th>
                                <th class="py-3 px-space-md font-semibold text-right">Kredit (Cr)</th>
                            </tr>
                        </thead>
                        <tbody class="font-body-md text-body-md text-on-surface">
                            @foreach($transaksi->jurnals as $jurnal)
                                @php $isCredit = $jurnal->posisi === 'kredit'; @endphp
                                <tr class="hover:bg-surface-container-lowest transition-colors {{ $isVoided ? 'opacity-60 line-through' : '' }}">
                                    <td class="py-3.5 px-space-md">
                                        <div class="flex items-center gap-2 {{ $isCredit ? 'pl-6' : '' }}">
                                            <span class="font-mono {{ $isCredit ? 'text-secondary' : 'text-primary' }} font-semibold text-caption bg-surface-container-highest px-1.5 py-0.5 rounded">
                                                {{ $jurnal->kode_akun }}
                                            </span>
                                            <span class="font-body-semibold text-body-semibold">{{ $jurnal->nama_akun }}</span>
                                        </div>
                                        @if($jurnal->sub_keterangan)
                                            <span class="font-caption text-caption text-on-surface-variant {{ $isCredit ? 'pl-[72px]' : 'pl-12' }} block">
                                                {{ $jurnal->sub_keterangan }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-space-md text-right {{ (float) $jurnal->debit > 0 ? 'font-body-semibold text-body-semibold text-primary' : 'text-outline-variant font-mono' }}">
                                        Rp {{ number_format((float) $jurnal->debit, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-space-md text-right {{ (float) $jurnal->kredit > 0 ? 'font-body-semibold text-body-semibold text-secondary' : 'text-outline-variant font-mono' }}">
                                        Rp {{ number_format((float) $jurnal->kredit, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-surface-container font-body-semibold text-body-semibold text-on-surface">
                                <td class="py-3 px-space-md uppercase font-title-md text-[13px]">Total Keseimbangan Jurnal</td>
                                <td class="py-3 px-space-md text-right text-primary font-bold">
                                    Rp {{ number_format($transaksi->total_debit, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-space-md text-right text-secondary font-bold">
                                    Rp {{ number_format($transaksi->total_kredit, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="flex items-center gap-2 font-caption text-caption text-on-surface-variant bg-surface-container-lowest p-space-sm rounded">
                    <span class="material-symbols-outlined text-[16px] text-primary">sync_alt</span>
                    <span>
                        Diposting otomatis ke Buku Besar &amp; Laporan Laba Rugi {{ $transaksi->unitUsaha->nama_unit ?? 'Unit Usaha' }} Periode {{ $transaksi->tanggal_transaksi->translatedFormat('F Y') }}.
                    </span>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN (5 Cols): Informasi Pencatatan, Hak Akses & Riwayat Perubahan UC12 -->
        <div class="lg:col-span-5 space-y-space-lg">
            <!-- 1. Kartu Informasi Pencatatan & Otoritas -->
            <div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg space-y-space-md">
                <div class="flex items-center justify-between">
                    <h2 class="font-title-md text-title-md text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[20px]">admin_panel_settings</span>
                        Informasi Otoritas &amp; Penginput
                    </h2>
                    <span class="material-symbols-outlined text-outline text-[18px]">verified_user</span>
                </div>

                <!-- Creator Profile Card -->
                <div class="p-space-md rounded-lg bg-surface-container-low flex items-center gap-space-md">
                    <div class="w-12 h-12 rounded-full bg-primary flex items-center justify-center shrink-0 shadow-sm">
                        <span class="material-symbols-outlined text-on-primary text-[24px]">person</span>
                    </div>
                    <div class="flex flex-col truncate min-w-0">
                        <span class="font-body-semibold text-body-semibold text-on-surface truncate">{{ $transaksi->pencatat_nama }}</span>
                        <span class="font-caption text-caption text-primary font-medium truncate">{{ $transaksi->pencatat_jabatan }}</span>
                        <span class="font-caption text-caption text-on-surface-variant truncate">
                            ID: {{ $transaksi->pencatat_kode }} • {{ $transaksi->pencatat_lokasi }}
                        </span>
                    </div>
                </div>

                <div class="space-y-space-sm text-caption">
                    <div class="flex items-center justify-between py-1.5 bg-surface-container-lowest">
                        <span class="text-on-surface-variant">Waktu Input Pertama</span>
                        <span class="font-body-semibold text-on-surface">
                            {{ $transaksi->tanggal_transaksi->translatedFormat('d M Y, H:i') }} WIB
                        </span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 bg-surface-container-lowest">
                        <span class="text-on-surface-variant">Badan Usaha</span>
                        <span class="font-body-semibold text-on-surface">{{ $transaksi->badan_usaha }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 bg-surface-container-lowest">
                        <span class="text-on-surface-variant">Hak Akses Sesi Ini</span>
                        <span class="inline-flex items-center gap-1 font-body-semibold text-primary">
                            <span class="w-2 h-2 rounded-full bg-primary"></span>
                            Pengelola (Akses Penuh)
                        </span>
                    </div>
                </div>

                <!-- Policy Note Box -->
                <div class="p-space-md rounded-lg bg-surface-container text-on-surface-variant text-caption space-y-1">
                    <div class="flex items-center gap-1.5 text-on-surface font-body-semibold text-body-semibold">
                        <span class="material-symbols-outlined text-[16px] text-tertiary">policy</span>
                        <span>Ketentuan Kebijakan Audit Transparansi</span>
                    </div>
                    <p class="leading-relaxed">
                        Direktur BUMDes hanya memiliki hak peninjauan (read-only). Tidak ada opsi penghapusan permanen (<em class="font-medium text-on-surface">hard delete</em>). Pembatalan hanya menandai status batal pada jurnal.
                    </p>
                </div>
            </div>

            <!-- 2. Timeline Riwayat Perubahan & Audit Trail (UC12) -->
            <div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg space-y-space-md">
                <div class="flex items-center justify-between">
                    <h2 class="font-title-md text-title-md text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[20px]">history_edu</span>
                        Jejak Audit &amp; Riwayat
                    </h2>
                    <span class="text-caption text-on-surface-variant font-mono">{{ $transaksi->auditLogs->count() }} Entri</span>
                </div>

                <div class="relative pl-6 space-y-space-lg before:content-[''] before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-surface-container-highest">
                    @foreach($transaksi->auditLogs as $log)
                        @php
                            $dotBg = match($log->warna_badge) {
                                'primary' => 'bg-primary text-on-primary',
                                'secondary' => 'bg-secondary text-on-secondary',
                                'error' => 'bg-error text-on-error',
                                default => 'bg-surface-container-highest text-on-surface-variant',
                            };
                        @endphp
                        <div class="relative group">
                            <div class="absolute -left-6 top-1 w-5 h-5 rounded-full {{ $dotBg }} flex items-center justify-center ring-4 ring-surface-container-lowest">
                                <span class="material-symbols-outlined text-[12px]">{{ $log->ikon }}</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-caption text-caption text-outline">
                                    {{ $log->waktu_kejadian->translatedFormat('d M Y, H:i') }} WIB
                                </span>
                                <span class="font-body-semibold text-body-semibold text-on-surface">
                                    {{ $log->judul }}
                                </span>
                                @if($log->catatan)
                                    <span class="font-caption text-caption text-on-surface-variant mt-0.5">
                                        {{ $log->catatan }}
                                    </span>
                                @endif
                                @if($log->status_label)
                                    <div class="mt-1 inline-flex items-center gap-1 text-[11px] {{ $log->warna_badge === 'error' ? 'text-error' : 'text-primary' }} font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $log->warna_badge === 'error' ? 'bg-error' : 'bg-primary' }}"></span>
                                        {{ $log->status_label }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <button onclick="openModal('modal-audit-log')"
                        class="no-print w-full py-2.5 rounded-lg bg-surface-container text-on-surface font-body-semibold text-caption hover:bg-surface-container-high transition-colors flex items-center justify-center gap-1.5"
                        type="button">
                    <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                    <span>Buka Audit Log Lengkap Transaksi</span>
                </button>
            </div>
        </div>
    </div>

    <!-- C. Footer Action Notice -->
    <footer class="rounded-xl bg-surface-container-high p-space-md shadow-sm">
        <div class="flex items-start md:items-center gap-space-md">
            <div class="w-10 h-10 rounded-lg bg-tertiary text-on-tertiary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[20px]">shield</span>
            </div>
            <div class="flex-1 min-w-0">
                <span class="font-body-semibold text-body-semibold text-on-surface block leading-tight">
                    Protokol Pencegahan Manipulasi Data Desa
                </span>
                <p class="font-caption text-caption text-on-surface-variant mt-0.5 leading-relaxed">
                    Setiap tindakan koreksi nominal, penyesuaian akun, atau pembatalan transaksi secara otomatis disematkan ke dalam audit log abadi tidak terhapus (<em>immutable ledger</em>) dan mewajibkan pengisian berita acara alasan perubahan untuk transparansi akuntabilitas desa.
                </p>
            </div>
            <div class="hidden sm:flex items-center gap-1 font-caption text-caption text-primary shrink-0">
                <span class="material-symbols-outlined text-[16px]">lock</span>
                <span class="font-semibold">Sistem Terkunci</span>
            </div>
        </div>
    </footer>
</div>

<!-- Modals -->
@if(in_array(auth()->user()->role, ['pengelola', 'admin']))
@include('transaksi-keuangan.partials.modal-edit')
@include('transaksi-keuangan.partials.modal-void')
@endif
@include('transaksi-keuangan.partials.modal-attachment')
@include('transaksi-keuangan.partials.modal-audit-log')
@endsection

@push('scripts')
<script>
    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            ['modal-edit', 'modal-void', 'modal-attachment', 'modal-audit-log'].forEach(closeModal);
        }
    });
</script>
@endpush
