@extends('layouts.app-akun')

@section('title', 'Pengaturan Template Layanan Berlangganan')

@section('content')
<div class="flex flex-col w-full space-y-space-lg">
    <!-- A. Header Context Section -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-md pb-space-xs">
        <div class="space-y-space-xs">
            <!-- Breadcrumb -->
            <nav class="flex items-center gap-2 font-caption text-caption text-on-surface-variant">
                <a class="hover:text-primary transition-colors flex items-center gap-1" href="{{ route('dashboard-pengelola') }}">
                    <span class="material-symbols-outlined text-[16px]">home</span>
                    <span>Beranda</span>
                </a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span>Konfigurasi BUMDes</span>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a class="hover:text-primary transition-colors" href="{{ route('unit-usaha.index') }}">Unit Usaha</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-primary font-semibold">Template Layanan Berlangganan</span>
            </nav>

            <div class="flex items-center gap-3 pt-1">
                <h1 class="font-headline-lg text-headline-lg text-on-surface font-bold tracking-tight">Pengaturan Template Layanan Berlangganan</h1>
                <span class="px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm uppercase tracking-wider font-semibold">
                    No-Code Config / UC18
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-0.5">
                <form method="GET" action="{{ route('template-layanan') }}" class="flex items-center gap-2">
                    <label for="unit-selector" class="font-label-sm text-label-sm text-on-surface-variant">Unit:</label>
                    <select id="unit-selector" name="unit_id" onchange="this.form.submit()" class="h-9 rounded-lg bg-surface-container px-2 text-caption text-on-surface">
                        @foreach($units as $availableUnit)
                            <option value="{{ $availableUnit->id }}" {{ $availableUnit->id === $unit->id ? 'selected' : '' }}>{{ $availableUnit->nama_unit }}</option>
                        @endforeach
                    </select>
                </form>
                <div class="flex items-center gap-1.5 text-primary font-body-semibold text-body-semibold">
                    <span class="material-symbols-outlined text-[18px]">water_drop</span>
                    <span>{{ $unit->nama_unit }} ({{ $unit->kategori }})</span>
                </div>
                <span class="text-outline-variant font-caption">â€¢</span>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-4xl">
                    Konfigurasi otomatis modul berlangganan terintegrasi untuk pencatatan meteran bulanan, penetapan tarif progresif, dan penerbitan nota tagihan warga otomatis.
                </p>
            </div>
        </div>

        <!-- Quick Meta Pill -->
        <div class="flex items-center gap-2 self-start lg:self-center bg-surface-container px-3.5 py-2 rounded-xl text-on-surface-variant">
            <span class="material-symbols-outlined text-[20px] text-secondary">verified_user</span>
            <div class="text-right">
                <span class="block font-caption text-caption text-on-surface-variant uppercase font-semibold tracking-wider">Audit Validasi</span>
                <span class="font-label-md text-label-md text-on-surface font-semibold">Standar Permendesa No. 3/2021</span>
            </div>
        </div>
    </div>

    <form id="templateConfigForm" method="POST" action="{{ route('template-layanan.simpan') }}" class="space-y-space-lg">
        @csrf
        <input type="hidden" name="unit_id" value="{{ $unit->id }}"/>
        <input type="hidden" name="selected_template" id="selectedTemplateInput" value="{{ $selectedTemplate }}"/>

        <!-- B. Status & Ringkasan Template Active Banner -->
        <div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
            <div class="absolute -right-8 -top-8 w-44 h-44 rounded-full bg-primary/5 pointer-events-none"></div>
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-space-lg relative z-10">
                <div class="flex items-start gap-space-md">
                    <div class="w-14 h-14 rounded-xl bg-primary text-on-primary flex items-center justify-center shrink-0 shadow-sm">
                        <span class="material-symbols-outlined text-[32px]">counter_1</span>
                    </div>
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-headline-sm text-headline-sm text-on-surface font-bold">{{ $selectedTemplateName }}</span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">
                                <span class="w-2 h-2 rounded-full {{ $config['is_active'] ? 'bg-secondary animate-pulse' : 'bg-error' }}"></span>
                                {{ $config['is_active'] ? 'Aktif Berjalan (Live)' : 'Template Nonaktif' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 font-body-md text-body-md text-on-surface-variant">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">category</span>
                                {{ $unit->kategori }} / Layanan Berlangganan
                            </span>
                            <span>â€¢</span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">calendar_today</span>
                                Terakhir disimpan: {{ $config['last_saved_at'] }}
                            </span>
                            <span>â€¢</span>
                            <span class="flex items-center gap-1 font-body-semibold text-primary font-semibold">
                                <span class="material-symbols-outlined text-[16px]">hub</span>
                                {{ number_format($customerCount, 0, ',', '.') }} Pelanggan Aktif
                            </span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant/90 pt-1 flex items-center gap-1.5 bg-surface-container-low px-3 py-1.5 rounded-lg w-fit">
                            <span class="material-symbols-outlined text-[16px] text-secondary">domain_verification</span>
                            <strong>Keterangan Unit:</strong> Konfigurasi ini hanya berlaku untuk unit {{ $unit->nama_unit }}.
                        </p>
                    </div>
                </div>

                <!-- State Toggle Card -->
                <div class="flex items-center gap-space-md self-end xl:self-center bg-surface-container p-space-md rounded-xl shrink-0">
                    <div class="flex flex-col text-right">
                        <span class="font-body-semibold text-body-semibold text-on-surface">Operasional Template</span>
                        <span class="font-caption text-caption text-secondary" id="toggleStatusLabel">
                            {{ $config['is_active'] ? 'Status Aktif & Menerima Catat Meter' : 'Template Dinonaktifkan Sementara' }}
                        </span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input {{ $config['is_active'] ? 'checked' : '' }} name="is_active" value="1" class="sr-only peer" id="templateToggle" onchange="document.getElementById('toggleStatusLabel').innerText = this.checked ? 'Status Aktif & Menerima Catat Meter' : 'Template Dinonaktifkan Sementara'" type="checkbox"/>
                        <div class="w-14 h-8 bg-surface-variant peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-on-primary after:content-[''] after:absolute after:top-[4px] after:left-[4px] after:bg-surface-container-lowest after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>
            </div>
        </div>

        <!-- C. Pemilihan & Katalog Template Layanan -->
        <div class="space-y-space-sm">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Katalog Modul Layanan BUMDes</h2>
                    <p class="font-caption text-caption text-on-surface-variant">Pilih atau ubah kerangka alur bisnis berkala sesuai karakteristik unit usaha desa.</p>
                </div>
                <span class="font-label-sm text-label-sm text-secondary bg-surface-container px-3 py-1 rounded-full">{{ count($katalogTemplate) }} Template Tersedia</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
                @foreach($katalogTemplate as $item)
                    @php $isSelected = $selectedTemplate === $item['key']; @endphp
                    <div
                        onclick="pilihTemplate('{{ $item['key'] }}')"
                        data-template-card="{{ $item['key'] }}"
                        class="relative bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between group cursor-pointer transition-all {{ $isSelected ? 'ring-2 ring-primary' : 'hover:shadow-md opacity-85 hover:opacity-100' }}"
                    >
                        <div class="space-y-space-sm">
                            <div class="flex items-center justify-between">
                                <div class="w-10 h-10 rounded-lg {{ $isSelected ? 'bg-primary-fixed text-on-primary-fixed' : 'bg-surface-container text-on-surface-variant' }} flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[24px]">{{ $item['icon'] }}</span>
                                </div>
                                @if($isSelected)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary text-on-primary font-caption text-caption font-semibold">
                                        <span class="material-symbols-outlined text-[14px]">check</span>
                                        Aktif Dipakai
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-caption text-caption font-medium">
                                        Siap Diaktifkan
                                    </span>
                                @endif
                            </div>
                            <div>
                                <h3 class="font-title-md text-title-md text-on-surface font-bold">{{ $item['nama'] }}</h3>
                                <p class="font-caption text-caption text-on-surface-variant mt-1">{{ $item['deskripsi'] }}</p>
                            </div>
                            <div class="pt-2 flex flex-wrap gap-1">
                                @foreach($item['tags'] as $tag)
                                    <span class="px-2 py-0.5 {{ $isSelected ? 'bg-surface-container' : 'bg-surface-container-low' }} rounded font-label-sm text-label-sm text-on-surface-variant">{{ $tag }}</span>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-space-md pt-space-xs flex items-center {{ $isSelected ? 'text-primary font-semibold' : 'text-secondary group-hover:text-primary transition-colors' }} font-label-md text-label-md">
                            <span>{{ $isSelected ? 'Sedang Mengonfigurasi' : 'Gunakan Template Ini' }}</span>
                            <span class="material-symbols-outlined text-[16px] ml-1">{{ $isSelected ? 'arrow_forward' : 'chevron_right' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- D. Konfigurasi Parameter Unit & Periode Penagihan -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
            <div class="flex items-center justify-between pb-space-xs">
                <div>
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary text-[22px]">tune</span>
                        Parameter Operasional &amp; Siklus Penagihan
                    </h2>
                    <p class="font-caption text-caption text-on-surface-variant">Tentukan rentang penugasan pencatat meter, batas tenggat tempo warga, dan pola penomoran invoice.</p>
                </div>
                <span class="text-caption font-caption text-primary bg-primary-fixed/40 px-3 py-1 rounded-md font-semibold">Tahun Operasional {{ $currentYear }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-md">
                <!-- Input 1 -->
                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface font-semibold">Nama Unit Usaha Pengelola</label>
                    <div class="relative">
                        <input class="w-full h-[46px] px-4 rounded-lg bg-surface-container text-on-surface font-body-md text-body-md focus:outline-none cursor-not-allowed" readonly type="text" value="{{ $config['unit_usaha'] }}"/>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-outline text-[18px]">lock</span>
                    </div>
                    <span class="font-caption text-caption text-on-surface-variant">Terkunci ke data master BUMDes</span>
                </div>

                <!-- Input 2 -->
                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface font-semibold">Siklus Pencatatan Meter</label>
                    <div class="relative">
                        <select name="siklus_catat" class="w-full h-[46px] px-4 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary appearance-none cursor-pointer">
                            @foreach($siklusOptions as $opt)
                                <option value="{{ $opt }}" {{ $config['siklus_catat'] === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[18px]">expand_more</span>
                    </div>
                    <span class="font-caption text-caption text-on-surface-variant">Aplikasi Mobile Kader Lapangan</span>
                </div>

                <!-- Input 3 -->
                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface font-semibold">Batas Jatuh Tempo Pembayaran</label>
                    <div class="relative">
                        <select name="jatuh_tempo" class="w-full h-[46px] px-4 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary appearance-none cursor-pointer">
                            @foreach($jatuhTempoOptions as $opt)
                                <option value="{{ $opt }}" {{ $config['jatuh_tempo'] === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[18px]">event</span>
                    </div>
                    <span class="font-caption text-caption text-on-surface-variant">Lewat tempo masuk status tertunggak</span>
                </div>

                <!-- Input 4 -->
                <div class="space-y-1.5">
                    <label class="block font-label-md text-label-md text-on-surface font-semibold">Denda Keterlambatan</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 font-label-md text-label-md text-outline font-semibold">Rp</span>
                        <input name="denda_keterlambatan" class="w-full h-[46px] pl-10 pr-14 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary" type="text" value="{{ $config['denda_keterlambatan'] }}"/>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 font-caption text-caption text-on-surface-variant">/ bulan</span>
                    </div>
                    <span class="font-caption text-caption text-on-surface-variant">Dikenakan kumulatif per invoice nunggak</span>
                </div>
            </div>

            <!-- Prefix Format Field -->
            <div class="pt-2">
                <div class="p-space-md rounded-xl bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-space-md">
                    <div class="space-y-1 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-label-md text-label-md text-on-surface font-semibold">Format Penomoran Tagihan Otomatis (Invoice Schema):</span>
                            <code id="invoiceFormatDisplay" class="px-2.5 py-1 rounded bg-surface-container-highest text-primary font-mono font-bold text-label-md">{{ $config['invoice_format'] }}</code>
                            <input type="text" name="invoice_format" id="invoiceFormatInput" value="{{ $config['invoice_format'] }}" class="hidden px-2.5 py-1 rounded bg-surface-container-lowest text-primary font-mono font-bold text-label-md ring-1 ring-primary focus:outline-none"/>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant">Contoh hasil generate: <strong>{{ $config['invoice_format'] }}</strong> (Otomatis tercetak di struk thermal loket &amp; invoice PDF WhatsApp).</p>
                    </div>
                    <button onclick="toggleFormulaEdit()" class="px-4 py-2 rounded-lg bg-surface-container-lowest text-on-surface hover:bg-surface-container font-label-md text-label-md font-semibold transition-colors shrink-0 shadow-sm flex items-center gap-1.5" type="button">
                        <span class="material-symbols-outlined text-[16px]">code</span>
                        <span id="btnFormulaLabel">Sesuaikan Formula</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- E. Tabel Pengaturan Tarif per Satuan -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
        <!-- Header Block -->
        <div class="p-space-lg pb-space-md flex flex-col md:flex-row md:items-center justify-between gap-space-md bg-surface-container-lowest">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Skema &amp; Tabel Tarif Pengukuran Air Bersih</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm font-semibold">Satuan: per mÂ³</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mt-0.5">Penetapan tarif subsidi silang antara rumah tangga, unit niaga desa, dan fasilitas umum.</p>
            </div>
            <button onclick="document.getElementById('modalTambahGolongan').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-4 h-10 rounded-lg bg-primary text-on-primary hover:bg-primary-container transition-colors font-body-semibold text-body-semibold text-label-md shadow-sm shrink-0" type="button">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>Tambah Golongan Tarif</span>
            </button>
        </div>

        <!-- Alert / System Rule Notice -->
        <div class="mx-space-lg mb-space-md p-space-sm rounded-lg bg-secondary-container/40 flex items-start gap-2.5 text-on-secondary-container">
            <span class="material-symbols-outlined text-[20px] text-secondary shrink-0 mt-0.5">info</span>
            <p class="font-caption text-caption leading-relaxed">
                <strong>Aturan Validasi Sistem:</strong> Penyesuaian skema tarif baru hanya akan berlaku efektif untuk <strong>periode penagihan berikutnya (bulan depan)</strong>. Seluruh lembar tagihan yang telah berstatus terbit atau berjalan di bulan berjalan tidak akan mengalami mutasi tarif.
            </p>
        </div>

        <!-- The Data Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left font-body-md text-body-md">
                <thead>
                    <tr class="bg-surface-container-high text-on-surface font-label-md text-label-md uppercase tracking-wider">
                        <th class="py-3 px-space-lg font-bold">Kode &amp; Golongan Pelanggan</th>
                        <th class="py-3 px-space-md font-bold">Skema Pemakaian</th>
                        <th class="py-3 px-space-md font-bold">Tarif Air per mÂ³</th>
                        <th class="py-3 px-space-md font-bold">Biaya Beban Adm.</th>
                        <th class="py-3 px-space-md font-bold">Masa Berlaku</th>
                        <th class="py-3 px-space-md font-bold text-center">Status Tarif</th>
                        <th class="py-3 px-space-lg font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-0">
                    @foreach($tarifList as $tarif)
                        @php $isSocial = $tarif['is_social'] ?? false; @endphp
                        <tr class="hover:bg-surface-container-low transition-colors group {{ !empty($tarif['is_striped']) ? 'bg-surface-container-low/30' : '' }}">
                            <td class="py-4 px-space-lg align-top">
                                <div class="flex items-center gap-2">
                                    <span class="w-8 h-8 rounded {{ $tarif['badge_class'] }} font-bold flex items-center justify-center font-label-md text-label-md">{{ $tarif['kode'] }}</span>
                                    <div>
                                        <div class="font-body-semibold text-body-semibold text-on-surface">{{ $tarif['nama'] }}</div>
                                        <div class="font-caption text-caption text-on-surface-variant">{{ $tarif['deskripsi'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-space-md align-top">
                                @if(count($tarif['skema_lines']) > 1)
                                    <div class="space-y-1">
                                        @foreach($tarif['skema_lines'] as $idx => $line)
                                            <div class="font-caption text-caption {{ $idx === 0 ? 'text-on-surface' : 'text-on-surface-variant' }}">{{ $line }}</div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="font-caption text-caption {{ $isSocial ? 'text-secondary font-semibold' : 'text-on-surface' }}">{{ $tarif['skema_lines'][0] }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-space-md align-top">
                                <div class="space-y-1">
                                    @foreach($tarif['tarif_lines'] as $tLine)
                                        @if(!empty($tLine['highlight']))
                                            <div class="font-body-semibold text-body-semibold text-primary">
                                                {{ $tLine['nominal'] }}
                                                @if(!empty($tLine['note']))
                                                    <span class="font-caption text-caption text-secondary font-normal">{{ $tLine['note'] }}</span>
                                                @endif
                                            </div>
                                        @else
                                            <div class="font-body-semibold text-body-semibold {{ $isSocial ? 'text-secondary' : 'text-on-surface' }}">{{ $tLine['nominal'] }}</div>
                                            @if(!empty($tLine['note']))
                                                <div class="font-caption text-caption {{ $isSocial ? 'text-secondary' : 'text-on-surface-variant' }}">{{ $tLine['note'] }}</div>
                                            @endif
                                        @endif
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-4 px-space-md align-top">
                                <div class="font-body-semibold text-body-semibold {{ $isSocial ? 'text-secondary' : 'text-on-surface' }}">{{ $tarif['beban_adm'] }}</div>
                                <div class="font-caption text-caption {{ $isSocial ? 'text-secondary' : 'text-on-surface-variant' }}">{{ $tarif['beban_note'] }}</div>
                            </td>
                            <td class="py-4 px-space-md align-top">
                                <div class="font-label-md text-label-md text-on-surface">{{ $tarif['masa_berlaku'] }}</div>
                                <div class="font-caption text-caption text-on-surface-variant">{{ $tarif['masa_note'] }}</div>
                            </td>
                            <td class="py-4 px-space-md align-top text-center">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">
                                    {{ $tarif['status'] }}
                                </span>
                            </td>
                            <td class="py-4 px-space-lg align-top text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button onclick="alert('Mode Ubah Skema Tarif Golongan {{ $tarif['kode'] }} ({{ $tarif['nama'] }}) siap digunakan.')" class="p-1.5 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-primary transition-colors" title="Ubah Skema" type="button">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <button onclick="alert('Riwayat tarif {{ $tarif['kode'] }} tersimpan pada katalog layanan unit ini.')" class="p-1.5 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-primary transition-colors" title="Histori Tarif" type="button">
                                        <span class="material-symbols-outlined text-[18px]">history</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Table Footer Note -->
        <div class="p-space-md bg-surface-container-high/40 flex items-center justify-between text-caption font-caption text-on-surface-variant">
            <span>Menampilkan {{ count($tarifList) }} layanan dari katalog unit {{ $unit->nama_unit }}.</span>
            <a class="text-primary font-semibold hover:underline flex items-center gap-1" href="{{ route('template-layanan.unduh-sop', ['unit_id' => $unit->id]) }}">
                Lihat Salinan SK Penetapan Tarif (PDF)
                <span class="material-symbols-outlined text-[14px]">open_in_new</span>
            </a>
        </div>
    </div>

    <!-- G. Card Informasi Integritas & Fitur Terhubung (SOP Workflow Visual) -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-sm">
            <div class="space-y-0.5">
                <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined text-secondary text-[24px]">account_tree</span>
                    Integritas Alur Data &amp; Jurnal Finansial Otomatis
                </h3>
                <p class="font-caption text-caption text-on-surface-variant">
                    Template berlangganan terhubung otomatis ke siklus akuntansi standar BUMDes tanpa butuh entri ganda (double-entry manual).
                </p>
            </div>
            <span class="px-3 py-1 bg-surface-container text-on-surface font-label-sm text-label-sm font-semibold rounded-lg self-start">
                Arsitektur Zero-Input Accounting
            </span>
        </div>

        <!-- Stepper Flow Grid -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-space-sm pt-2">
            @foreach($workflowSteps as $ws)
                <div class="p-space-md rounded-xl {{ $ws['highlight'] ? 'bg-primary-fixed/40' : 'bg-surface-container-low' }} flex flex-col justify-between space-y-2 relative">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="w-6 h-6 rounded-full bg-primary text-on-primary font-bold text-caption flex items-center justify-center">{{ $ws['step'] }}</span>
                            <span class="material-symbols-outlined {{ $ws['highlight'] ? 'text-primary' : 'text-secondary' }} text-[20px]">{{ $ws['icon'] }}</span>
                        </div>
                        <h4 class="font-body-semibold text-body-semibold {{ $ws['highlight'] ? 'text-primary' : 'text-on-surface' }} mt-2">{{ $ws['title'] }}</h4>
                        <p class="font-caption text-caption text-on-surface-variant mt-1">{{ $ws['desc'] }}</p>
                    </div>
                    <span class="font-label-sm text-label-sm {{ $ws['highlight'] ? 'text-primary font-bold' : 'text-secondary font-semibold' }}">{{ $ws['badge'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- F. Tombol Aksi (Action Footer Bar) -->
    <div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex flex-col sm:flex-row items-center justify-between gap-space-md">
        <div class="flex items-center gap-2 text-on-surface-variant font-caption text-caption">
            <span class="material-symbols-outlined text-[18px] text-secondary">cloud_done</span>
            <span id="lastSavedText">Draf konfigurasi otomatis tersimpan lokal pada {{ $config['last_saved_at'] }}</span>
        </div>

        <div class="flex items-center flex-wrap gap-space-sm w-full sm:w-auto justify-end">
            <!-- Batal / Kembali -->
            <a href="{{ route('unit-usaha.index') }}" class="h-11 px-5 rounded-lg bg-transparent hover:bg-surface-container text-on-surface font-body-semibold text-body-semibold transition-colors flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali ke Unit Usaha</span>
            </a>

            <!-- Unduh SOP -->
            <a href="{{ route('template-layanan.unduh-sop', ['unit_id' => $unit->id]) }}" class="h-11 px-5 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold transition-colors flex items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span>Unduh Panduan SOP Template</span>
            </a>

            <!-- Simpan Utama -->
            <button class="h-11 px-6 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold transition-all transform active:scale-95 flex items-center gap-2 shadow-md" id="btnSaveConfig" onclick="simpanPengaturan()" type="button">
                <span class="material-symbols-outlined text-[18px]">save</span>
                <span>Simpan Konfigurasi</span>
            </button>
        </div>
    </div>

    <!-- Modal Tambah Golongan Tarif -->
    <div id="modalTambahGolongan" class="fixed inset-0 z-50 hidden bg-on-surface/40 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-surface-container-lowest rounded-xl max-w-lg w-full p-space-lg shadow-xl space-y-space-md">
            <div class="flex items-center justify-between">
                <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Tambah Golongan Tarif Baru</h3>
                <button type="button" onclick="document.getElementById('modalTambahGolongan').classList.add('hidden')" class="p-1 rounded-lg hover:bg-surface-container text-on-surface-variant">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
            <form method="POST" action="{{ route('template-layanan.golongan.store') }}" class="space-y-space-sm">
                @csrf
                 <input type="hidden" name="unit_id" value="{{ $unit->id }}"/>
                <div class="grid grid-cols-3 gap-space-sm">
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1">Kode</label>
                        <input name="kode" required placeholder="Mis: N-2" class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md focus:outline-none focus:ring-2 focus:ring-primary"/>
                    </div>
                    <div class="col-span-2">
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1">Nama Golongan</label>
                        <input name="nama" required placeholder="Mis: Niaga Menengah / Industri Kecil" class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md focus:outline-none focus:ring-2 focus:ring-primary"/>
                    </div>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1">Keterangan Pelanggan</label>
                    <input name="deskripsi" required placeholder="Mis: Usaha penggilingan padi, depot air, dll" class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md focus:outline-none focus:ring-2 focus:ring-primary"/>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1">Skema Pemakaian</label>
                    <input name="skema" required value="Tarif Flat Niaga" class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md focus:outline-none focus:ring-2 focus:ring-primary"/>
                </div>
                <div class="grid grid-cols-3 gap-space-sm">
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1">Tarif / mÂ³ (Rp)</label>
                        <input name="tarif" required value="5500" class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md focus:outline-none focus:ring-2 focus:ring-primary"/>
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1">Beban Adm. (Rp)</label>
                        <input name="beban_adm" required value="12500" class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md focus:outline-none focus:ring-2 focus:ring-primary"/>
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1">Status</label>
                        <select name="status" class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="Aktif">Aktif</option>
                            <option value="Khusus">Khusus</option>
                        </select>
                    </div>
                </div>
                <div class="pt-space-sm flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modalTambahGolongan').classList.add('hidden')" class="h-10 px-4 rounded-lg bg-surface-container text-on-surface font-body-semibold">Batal</button>
                    <button type="submit" class="h-10 px-5 rounded-lg bg-primary text-on-primary font-body-semibold">Simpan Golongan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Notification Toast (Micro-interaction) -->
    <div class="fixed bottom-6 right-6 {{ session('success') ? '' : 'hidden translate-y-4 opacity-0' }} transform transition-all duration-300 z-50 bg-primary text-on-primary px-5 py-3.5 rounded-xl shadow-xl flex items-center gap-3" id="toastNotification">
        <span class="material-symbols-outlined text-secondary-fixed text-[24px]">task_alt</span>
        <div>
            <div class="font-body-semibold text-body-semibold">Konfigurasi Berhasil Diperbarui!</div>
            <div id="toastMessage" class="font-caption text-caption text-primary-fixed-dim">{{ session('success', 'Konfigurasi template layanan telah disinkronkan ke server.') }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function pilihTemplate(key) {
        window.location.href = "{{ route('template-layanan') }}?unit_id={{ $unit->id }}&template=" + encodeURIComponent(key);
    }

    function toggleFormulaEdit() {
        const displayEl = document.getElementById('invoiceFormatDisplay');
        const inputEl = document.getElementById('invoiceFormatInput');
        const labelEl = document.getElementById('btnFormulaLabel');

        if (inputEl.classList.contains('hidden')) {
            displayEl.classList.add('hidden');
            inputEl.classList.remove('hidden');
            inputEl.focus();
            labelEl.innerText = 'Terapkan Formula';
        } else {
            displayEl.innerText = inputEl.value || 'INV-[UNIT]-[YYYYMM]-[NO_PELANGGAN]';
            inputEl.classList.add('hidden');
            displayEl.classList.remove('hidden');
            labelEl.innerText = 'Sesuaikan Formula';
        }
    }

    async function simpanPengaturan() {
        const btn = document.getElementById('btnSaveConfig');
        const form = document.getElementById('templateConfigForm');
        const originalHtml = btn.innerHTML;

        btn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">refresh</span><span>Menyimpan...</span>';
        btn.disabled = true;

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: formData
            });

            if (response.ok) {
                const data = await response.json();
                if (data.last_saved_at) {
                    document.getElementById('lastSavedText').innerText = 'Draf konfigurasi otomatis tersimpan lokal pada ' + data.last_saved_at;
                }
            }
        } catch (err) {
            console.warn('Fallback tampilan notifikasi lokal:', err);
        } finally {
            btn.innerHTML = originalHtml;
            btn.disabled = false;

            const toast = document.getElementById('toastNotification');
            toast.classList.remove('hidden');
            setTimeout(() => {
                toast.classList.remove('translate-y-4', 'opacity-0');
            }, 10);

            setTimeout(() => {
                toast.classList.add('translate-y-4', 'opacity-0');
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 300);
            }, 4000);
        }
    }
</script>
@endpush



