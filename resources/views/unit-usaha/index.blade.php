@extends('layouts.app-akun')

@section('title', 'Unit Usaha BUMDes')
@section('header_section', 'Konfigurasi & Usaha')

@section('content')
<div class="flex flex-col w-full">
    {{-- Top Meta & Title Banner --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col">
            <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant mb-1">
                <span class="hover:text-primary transition-colors cursor-pointer">Beranda</span>
                <span class="text-outline-variant">/</span>
                <span class="hover:text-primary transition-colors cursor-pointer">Konfigurasi BUMDes</span>
                <span class="text-outline-variant">/</span>
                <span class="font-body-semibold text-primary">Unit Usaha</span>
            </div>
            <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Unit Usaha BUMDes</h1>
            <p class="font-body-md text-body-md text-on-surface-variant mt-0.5 max-w-2xl">
                Kelola seluruh unit usaha yang dimiliki BUMDes Tirta Mandiri Sejahtera secara fleksibel tanpa coding.
            </p>
        </div>

        {{-- Primary Action Button --}}
        <div class="flex items-center gap-space-sm shrink-0">
            <a class="h-11 px-5 bg-primary hover:bg-primary-container active:scale-[0.98] text-on-primary rounded-lg font-body-semibold text-body-semibold flex items-center gap-2 shadow-sm transition-all"
               href="{{ route('unit-usaha.create') }}">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>+ Tambah Unit Usaha</span>
            </a>
        </div>
    </div>

    {{-- Validation Error Alert --}}
    @if ($errors->any())
        <div class="mb-space-md bg-error-container text-on-error-container p-space-md rounded-xl flex items-start justify-between shadow-sm">
            <div class="flex items-start gap-space-sm">
                <span class="material-symbols-outlined text-error text-[22px] mt-0.5">error</span>
                <div>
                    <p class="font-body-semibold text-body-semibold">Gagal menyimpan konfigurasi unit usaha:</p>
                    <ul class="list-disc list-inside font-caption text-caption mt-1 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- Summary Metric Cards (4 Bento Panels) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md mb-space-lg">
        {{-- Card 1: Total Unit --}}
        <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden group">
            <div class="absolute -right-3 -top-3 w-16 h-16 bg-surface-container-high rounded-full opacity-40 group-hover:scale-125 transition-transform duration-500 pointer-events-none"></div>
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wide">Total Terdaftar</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[18px]">corporate_fare</span>
                </div>
            </div>
            <div class="mt-3">
                <div class="font-metric-lg text-metric-lg text-on-surface tracking-tight">{{ $totalUnits }} Unit</div>
                <p class="font-caption text-caption text-on-surface-variant mt-1">Multi-lini usaha desa berjalan</p>
            </div>
        </div>

        {{-- Card 2: Unit Aktif --}}
        <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden group">
            <div class="absolute -right-3 -top-3 w-16 h-16 bg-secondary-container/30 rounded-full opacity-50 group-hover:scale-125 transition-transform duration-500 pointer-events-none"></div>
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-secondary uppercase tracking-wide">Unit Aktif</span>
                <span class="px-2 py-0.5 rounded-full bg-surface-container-low text-secondary font-label-sm text-label-sm">Siap Transaksi</span>
            </div>
            <div class="mt-3">
                <div class="flex items-baseline gap-2">
                    <span class="font-metric-lg text-metric-lg text-primary tracking-tight">{{ $activeUnits }} Unit</span>
                    <span class="font-caption text-caption text-secondary flex items-center gap-0.5">
                        <span class="material-symbols-outlined text-[14px]">arrow_upward</span> {{ $activePercentage }}%
                    </span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mt-1">Terhubung ke POS &amp; Kas Kasir</p>
            </div>
        </div>

        {{-- Card 3: Unit Nonaktif / Arsip --}}
        <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden group">
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-outline uppercase tracking-wide">Ditangguhkan</span>
                <span class="px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm">Arsip Riwayat</span>
            </div>
            <div class="mt-3">
                <div class="font-metric-lg text-metric-lg text-outline tracking-tight">{{ $inactiveUnits }} Unit</div>
                <p class="font-caption text-caption text-on-surface-variant mt-1">Transaksi dibekukan sementara</p>
            </div>
        </div>

        {{-- Card 4: Kategori Usaha Terdistribusi --}}
        <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wide">Distribusi Sektor</span>
                <span class="material-symbols-outlined text-outline text-[18px]">pie_chart</span>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                <span class="px-2 py-0.5 rounded bg-surface-container-high font-caption text-caption text-on-surface">Air ({{ $sectorCounts['Air'] }})</span>
                <span class="px-2 py-0.5 rounded bg-surface-container-high font-caption text-caption text-on-surface">Niaga ({{ $sectorCounts['Niaga'] }})</span>
                <span class="px-2 py-0.5 rounded bg-surface-container-high font-caption text-caption text-on-surface">Wisata ({{ $sectorCounts['Wisata'] }})</span>
                <span class="px-2 py-0.5 rounded bg-surface-container-high font-caption text-caption text-on-surface">Sewa ({{ $sectorCounts['Sewa'] }})</span>
                <span class="px-2 py-0.5 rounded bg-surface-container-high font-caption text-caption text-on-surface">Tani ({{ $sectorCounts['Tani'] }})</span>
                @if (($sectorCounts['Lainnya'] ?? 0) > 0)
                    <span class="px-2 py-0.5 rounded bg-surface-container-high font-caption text-caption text-on-surface">Lain ({{ $sectorCounts['Lainnya'] }})</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Search & Filter Controls --}}
    <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm mb-space-md flex flex-col md:flex-row items-center justify-between gap-space-md">
        <div class="relative w-full md:max-w-md">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">search</span>
            <input class="w-full h-11 pl-11 pr-4 bg-surface-container-low text-on-surface placeholder:text-outline font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest transition-all"
                   id="unitSearchInput"
                   onkeyup="filterTable()"
                   placeholder="Cari nama unit usaha atau penanggung jawab..."
                   type="text"/>
        </div>

        <div class="flex flex-wrap items-center gap-space-sm w-full md:w-auto">
            <div class="relative flex-1 md:flex-none">
                <select class="w-full md:w-44 h-11 px-3 bg-surface-container-low font-body-md text-body-md text-on-surface rounded-lg appearance-none cursor-pointer pr-9 focus:outline-none focus:bg-surface-container-lowest transition-all"
                        id="categoryFilter"
                        data-filter-select
                        onchange="filterTable()">
                    <option value="all">Semua Kategori Usaha</option>
                    <option value="Air Bersih">Air Bersih</option>
                    <option value="Perdagangan">Perdagangan</option>
                    <option value="Pariwisata">Pariwisata</option>
                    <option value="Penyewaan">Penyewaan</option>
                    <option value="Pertanian">Pertanian</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
                <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">expand_more</span>
            </div>

            <div class="relative flex-1 md:flex-none">
                <select class="w-full md:w-40 h-11 px-3 bg-surface-container-low font-body-md text-body-md text-on-surface rounded-lg appearance-none cursor-pointer pr-9 focus:outline-none focus:bg-surface-container-lowest transition-all"
                        id="statusFilter"
                        data-filter-select
                        onchange="filterTable()">
                    <option value="all">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
                <span class="material-symbols-outlined pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">expand_more</span>
            </div>

            <button class="h-11 px-3 bg-surface-container hover:bg-surface-container-high rounded-lg text-on-surface-variant flex items-center justify-center transition-colors"
                    onclick="resetFilters()"
                    title="Reset Filter"
                    type="button">
                <span class="material-symbols-outlined text-[20px]">refresh</span>
            </button>
        </div>
    </div>

    {{-- Main Table Section --}}
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-lg">
        <div class="overflow-x-auto">
            <table class="w-full text-left" id="unitTable">
                <thead class="bg-surface-container-high text-on-surface font-label-md text-label-md uppercase tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4 w-12 text-center">#</th>
                        <th class="py-3.5 px-4">Nama Unit Usaha</th>
                        <th class="py-3.5 px-4">Jenis Usaha</th>
                        <th class="py-3.5 px-4">Penanggung Jawab</th>
                        <th class="py-3.5 px-4">Tanggal Dibuat</th>
                        <th class="py-3.5 px-4">Status &amp; Operasional</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container font-body-md text-body-md text-on-surface">
                    @forelse ($units as $index => $unit)
                        @php
                            $isAktif = $unit->status === 'aktif';
                            $badgeTextColor = match ($unit->kategori) {
                                'Air Bersih', 'Pariwisata' => $isAktif ? 'text-primary' : 'text-on-surface-variant',
                                default => $isAktif ? 'text-on-surface' : 'text-on-surface-variant',
                            };
                        @endphp
                        <tr class="hover:bg-surface-container-low/60 transition-colors unit-row {{ $isAktif ? '' : 'opacity-80' }}"
                            data-category="{{ $unit->kategori }}"
                            data-status="{{ $unit->status }}">
                            <td class="py-4 px-4 text-center font-caption text-caption text-outline">
                                {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-space-sm min-w-0">
                                    <div class="w-9 h-9 rounded-lg {{ $isAktif ? 'bg-surface-container text-primary' : 'bg-surface-container-high text-outline' }} flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">{{ $unit->ikon }}</span>
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-body-semibold text-body-semibold {{ $isAktif ? 'text-on-surface' : 'text-on-surface-variant line-through decoration-outline' }} leading-tight truncate">
                                            {{ $unit->nama_unit }}
                                        </span>
                                        <span class="font-caption text-caption {{ $isAktif ? 'text-on-surface-variant' : 'text-outline' }} mt-0.5 truncate">
                                            ID: {{ $unit->kode_unit }} @if($unit->keterangan_singkat) &bull; {{ $unit->keterangan_singkat }} @endif
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-surface-container-high {{ $badgeTextColor }} font-label-sm text-label-sm">
                                    {{ $unit->kategori }}
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex flex-col">
                                    <span class="font-body-semibold text-body-semibold {{ $isAktif ? '' : 'text-on-surface-variant' }}">
                                        {{ $unit->penanggung_jawab }}
                                    </span>
                                    <span class="font-caption text-caption text-outline">{{ $unit->jabatan_pj }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-4 {{ $isAktif ? 'text-on-surface-variant' : 'text-outline' }} font-caption text-caption">
                                {{ $unit->tanggal_dibuat_formatted }}
                            </td>
                            <td class="py-4 px-4">
                                @if ($isAktif)
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-surface-container-low text-secondary font-label-sm text-label-sm font-semibold">
                                            Aktif
                                        </span>
                                    </div>
                                @else
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-outline"></span>
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm font-semibold">
                                            Nonaktif
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <button class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors"
                                            onclick='viewUnitDetail(@json($unit->nama_unit), @json($unit->kategori), @json($unit->penanggung_jawab), @json($isAktif ? "Aktif" : "Nonaktif"), @json($unit->tanggal_dibuat_formatted))'
                                            title="Lihat Detail"
                                            type="button">
                                        <span class="material-symbols-outlined text-[18px]">visibility</span>
                                    </button>
                                    <button class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors"
                                            onclick='openEditUnit({{ $unit->id }}, @json($unit->nama_unit), @json($unit->kategori), @json($unit->penanggung_jawab), {{ $isAktif ? "true" : "false" }})'
                                            title="Edit Unit"
                                            type="button">
                                        <span class="material-symbols-outlined text-[18px]">edit_note</span>
                                    </button>

                                    <form action="{{ route('unit-usaha.toggle-status', $unit->id) }}"
                                          class="inline"
                                          method="POST"
                                          onsubmit='return confirmToggleStatus(@json($unit->nama_unit), @json($isAktif ? "nonaktif" : "aktif"))'>
                                        @csrf
                                        @method('PATCH')
                                        @if ($isAktif)
                                            <button class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-error transition-colors"
                                                    title="Nonaktifkan Unit"
                                                    type="submit">
                                                <span class="material-symbols-outlined text-[18px]">pause_circle</span>
                                            </button>
                                        @else
                                            <button class="p-1.5 rounded-lg text-secondary hover:bg-surface-container-low transition-colors"
                                                    title="Aktifkan Kembali Unit"
                                                    type="submit">
                                                <span class="material-symbols-outlined text-[18px]">play_circle</span>
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 px-4 text-center font-body-md text-body-md text-on-surface-variant">
                                Belum ada unit usaha terdaftar. Klik tombol <strong>+ Tambah Unit Usaha</strong> untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Table Footer / Pagination Metadata --}}
        <div class="p-space-md bg-surface-container-lowest flex flex-col sm:flex-row items-center justify-between gap-space-sm">
            <span class="font-caption text-caption text-on-surface-variant" id="tableRecordInfo">
                Menampilkan {{ $totalUnits }} dari {{ $totalUnits }} unit usaha terdaftar
            </span>
            <div class="flex items-center gap-1">
                <button class="px-3 py-1.5 rounded-lg bg-surface-container font-label-sm text-label-sm text-outline cursor-not-allowed opacity-50" disabled type="button">Sebelumnya</button>
                <button class="px-3 py-1.5 rounded-lg bg-primary text-on-primary font-label-sm text-label-sm" type="button">1</button>
                <button class="px-3 py-1.5 rounded-lg bg-surface-container font-label-sm text-label-sm text-outline cursor-not-allowed opacity-50" disabled type="button">Selanjutnya</button>
            </div>
        </div>
    </div>

    {{-- Operational Guide & System Rules Banner --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-space-md mb-space-lg">
        <div class="lg:col-span-2 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm">
            <div class="flex items-center gap-space-sm mb-3">
                <div class="w-8 h-8 rounded-lg bg-surface-container-low flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[20px]">verified_user</span>
                </div>
                <h3 class="font-title-md text-title-md text-on-surface">Aturan Sistem &amp; Kebijakan Unit Usaha</h3>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant mb-4">
                Prinsip integritas data multi-tenant dan isolasi operasional BUMDes menjamin kepatuhan audit pembukuan desa.
            </p>
            <div class="space-y-3">
                <div class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low/60">
                    <span class="material-symbols-outlined text-secondary text-[20px] shrink-0 mt-0.5">check_circle</span>
                    <div class="flex flex-col">
                        <span class="font-body-semibold text-body-semibold text-on-surface">Isolasi Nama Unit Unik</span>
                        <span class="font-caption text-caption text-on-surface-variant">Nama unit unik dalam satu BUMDes (terisolasi per tenant) guna mencegah tumpang tindih pembukuan jurnal umum dan pembebanan anggaran.</span>
                    </div>
                </div>
                <div class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low/60">
                    <span class="material-symbols-outlined text-secondary text-[20px] shrink-0 mt-0.5">check_circle</span>
                    <div class="flex flex-col">
                        <span class="font-body-semibold text-body-semibold text-on-surface">Integritas Audit Log Tanpa Hard Delete</span>
                        <span class="font-caption text-caption text-on-surface-variant">Unit nonaktif tidak muncul pada pilihan transaksi kas baru, namun riwayat transaksi masa lalu tetap utuh dan tersimpan aman di audit log.</span>
                    </div>
                </div>
                <div class="flex items-start gap-3 p-3 rounded-lg bg-surface-container-low/60">
                    <span class="material-symbols-outlined text-secondary text-[20px] shrink-0 mt-0.5">check_circle</span>
                    <div class="flex flex-col">
                        <span class="font-body-semibold text-body-semibold text-on-surface">Otomasi Sinkronisasi Finansial</span>
                        <span class="font-caption text-caption text-on-surface-variant">Unit yang berhasil dibuat langsung otomatis tersedia pada form transaksi keuangan kasir &amp; buku besar tanpa perlu konfigurasi teknis lanjutan.</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Quick Info / Village Spotlight Card --}}
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <span class="font-label-md text-label-md uppercase tracking-wider text-on-surface-variant">Profil Operasional</span>
                    <span class="material-symbols-outlined text-primary text-[20px]">analytics</span>
                </div>
                <div class="font-headline-sm text-headline-sm text-on-surface">BUMDes Tirta Mandiri</div>
                <p class="font-caption text-caption text-on-surface-variant mt-1">
                    Desa Tirta, Kec. Ngemplak &bull; Badan Hukum Resmi No. AHU-00129.AH.01.04.Tahun 2021
                </p>
                <div class="mt-4 p-3 rounded-lg bg-surface-container">
                    <div class="flex justify-between items-center mb-1">
                        <span class="font-caption text-caption text-on-surface-variant">Kapasitas Portofolio Unit</span>
                        <span class="font-label-sm text-label-sm font-semibold text-primary">{{ $totalUnits }} / {{ $maxCapacity }} Unit Aktif</span>
                    </div>
                    <div class="w-full bg-surface-container-high h-2 rounded-full overflow-hidden">
                        <div class="bg-primary h-full rounded-full" style="width: {{ $capacityPercentage }}%"></div>
                    </div>
                </div>
            </div>
            <div class="mt-6 pt-4 flex items-center justify-between">
                <span class="font-caption text-caption text-on-surface-variant">Perlu unit baru?</span>
                <button class="font-body-semibold text-body-semibold text-primary hover:underline flex items-center gap-1 text-sm"
                        onclick="toggleModal(true)"
                        type="button">
                    Form Pendaftaran <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Modal / Slide-over Dialog: Form Tambah/Edit Unit Usaha --}}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-primary-container/45 backdrop-blur-sm {{ $errors->any() ? '' : 'hidden' }} transition-opacity"
         id="unitModal">
        <div class="bg-surface-container-lowest rounded-2xl w-full max-w-lg shadow-xl overflow-hidden flex flex-col transform transition-all">
            {{-- Modal Header --}}
            <div class="px-6 py-5 bg-surface-container flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-surface-container-lowest flex items-center justify-center text-primary shadow-sm">
                        <span class="material-symbols-outlined text-[20px]" id="modalIcon">add_business</span>
                    </div>
                    <div>
                        <h2 class="font-title-md text-title-md text-on-surface" id="modalTitle">Tambah Unit Usaha Baru</h2>
                        <p class="font-caption text-caption text-on-surface-variant">Konfigurasi entitas bisnis internal BUMDes</p>
                    </div>
                </div>
                <button class="w-8 h-8 rounded-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface flex items-center justify-center transition-colors"
                        onclick="toggleModal(false)"
                        type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            {{-- Modal Body (Form) --}}
            <form action="{{ route('unit-usaha.store') }}" class="p-6 space-y-4" id="unitForm" method="POST">
                @csrf
                <input id="formMethodInput" name="_method" type="hidden" value="POST"/>
                <input id="editUnitId" type="hidden" value=""/>

                {{-- Nama Unit Usaha --}}
                <div>
                    <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="inputUnitName">
                        Nama Unit Usaha <span class="text-error">*</span>
                    </label>
                    <div class="relative">
                        <input class="w-full h-11 px-3.5 bg-surface-container-low text-on-surface placeholder:text-outline font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest transition-all"
                               id="inputUnitName"
                               name="nama_unit"
                               placeholder="Contoh: Pengolahan Pupuk Organik Desa"
                               required
                               type="text"
                               value="{{ old('nama_unit') }}"/>
                    </div>
                    <span class="font-caption text-caption text-on-surface-variant mt-1 block">Pastikan nama spesifik dan belum pernah didaftarkan.</span>
                </div>

                {{-- Jenis Usaha Dropdown --}}
                <div>
                    <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="selectUnitCategory">
                        Jenis Usaha <span class="text-error">*</span>
                    </label>
                    <div class="relative">
                        <select class="w-full h-11 px-3.5 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg appearance-none cursor-pointer pr-10 focus:outline-none focus:bg-surface-container-lowest transition-all"
                                id="selectUnitCategory"
                                name="kategori"
                                required>
                            <option disabled {{ old('kategori') ? '' : 'selected' }} value="">Pilih jenis klasifikasi usaha...</option>
                            <option value="Air Bersih" {{ old('kategori') === 'Air Bersih' ? 'selected' : '' }}>Air Bersih (HIPPAM / PAMSIMAS)</option>
                            <option value="Perdagangan" {{ old('kategori') === 'Perdagangan' ? 'selected' : '' }}>Perdagangan / Toko Sembako</option>
                            <option value="Pariwisata" {{ old('kategori') === 'Pariwisata' ? 'selected' : '' }}>Pariwisata / Desa Wisata</option>
                            <option value="Pertanian" {{ old('kategori') === 'Pertanian' ? 'selected' : '' }}>Pertanian &amp; Ketahanan Pangan</option>
                            <option value="Penyewaan" {{ old('kategori') === 'Penyewaan' ? 'selected' : '' }}>Penyewaan Alat &amp; Gedung</option>
                            <option value="Lainnya" {{ old('kategori') === 'Lainnya' ? 'selected' : '' }}>Lainnya / Jasa Keuangan Mikro</option>
                        </select>
                        <span class="material-symbols-outlined pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-outline text-[20px]">expand_more</span>
                    </div>
                </div>

                {{-- Penanggung Jawab Unit --}}
                <div>
                    <label class="block font-label-md text-label-md text-on-surface mb-1.5" for="inputUnitManager">
                        Penanggung Jawab / Manajer Unit <span class="text-error">*</span>
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">person</span>
                        <input class="w-full h-11 pl-10 pr-3.5 bg-surface-container-low text-on-surface placeholder:text-outline font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest transition-all"
                               id="inputUnitManager"
                               name="penanggung_jawab"
                               placeholder="Nama pengelola / kepala unit"
                               required
                               type="text"
                               value="{{ old('penanggung_jawab') }}"/>
                    </div>
                </div>

                {{-- Status Toggle --}}
                <div class="pt-2">
                    <label class="block font-label-md text-label-md text-on-surface mb-2">Status Operasional Awal</label>
                    <div class="flex items-center justify-between p-3.5 rounded-xl bg-surface-container-low">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-secondary">
                                <span class="material-symbols-outlined text-[18px]">toggle_on</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="font-body-semibold text-body-semibold text-on-surface" id="statusLabel">Status Unit: Aktif</span>
                                <span class="font-caption text-caption text-on-surface-variant">Siap mencatat arus kas &amp; transaksi kasir</span>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input checked
                                   class="sr-only peer"
                                   id="toggleStatusInput"
                                   name="is_active"
                                   onchange="updateToggleText(this)"
                                   type="checkbox"
                                   value="1"/>
                            <div class="w-11 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-surface-container-lowest after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-container-lowest after:border-surface-variant after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                        </label>
                    </div>
                </div>

                {{-- System Guard Alert Note --}}
                <div class="p-3 bg-surface-container rounded-lg flex items-start gap-2.5">
                    <span class="material-symbols-outlined text-primary text-[18px] shrink-0 mt-0.5">info</span>
                    <span class="font-caption text-caption text-on-surface-variant leading-relaxed">
                        Data unit usaha langsung terintegrasi ke buku kas besar tanpa proses kompilasi ulang (zero-code configuration).
                    </span>
                </div>

                {{-- Actions --}}
                <div class="pt-3 flex items-center justify-end gap-space-sm">
                    <button class="h-11 px-4 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high font-body-semibold text-body-semibold transition-colors"
                            onclick="toggleModal(false)"
                            type="button">
                        Batal
                    </button>
                    <button class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold shadow-sm transition-all flex items-center gap-1.5"
                            type="submit">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        <span id="submitBtnText">Simpan Unit Usaha</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Detail Viewer --}}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-primary-container/45 backdrop-blur-sm hidden transition-opacity"
         id="detailModal">
        <div class="bg-surface-container-lowest rounded-2xl w-full max-w-md shadow-xl overflow-hidden p-6 space-y-4">
            <div class="flex items-center justify-between pb-3">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[22px]">domain_verification</span>
                    <h3 class="font-title-md text-title-md text-on-surface">Rincian Unit Usaha</h3>
                </div>
                <button class="text-on-surface-variant hover:text-on-surface" onclick="closeDetailModal()" type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
            <div class="space-y-3 font-body-md text-body-md">
                <div class="p-3 rounded-lg bg-surface-container-low flex flex-col">
                    <span class="font-caption text-caption text-outline">Nama Unit</span>
                    <span class="font-body-semibold text-body-semibold text-on-surface text-base" id="detailName">-</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div class="p-3 rounded-lg bg-surface-container-low flex flex-col">
                        <span class="font-caption text-caption text-outline">Kategori</span>
                        <span class="font-body-semibold text-body-semibold text-on-surface" id="detailCat">-</span>
                    </div>
                    <div class="p-3 rounded-lg bg-surface-container-low flex flex-col">
                        <span class="font-caption text-caption text-outline">Status Operasional</span>
                        <span class="font-body-semibold text-body-semibold text-secondary" id="detailStat">-</span>
                    </div>
                </div>
                <div class="p-3 rounded-lg bg-surface-container-low flex flex-col">
                    <span class="font-caption text-caption text-outline">Penanggung Jawab</span>
                    <span class="font-body-semibold text-body-semibold text-on-surface" id="detailManager">-</span>
                </div>
                <div class="p-3 rounded-lg bg-surface-container-low flex flex-col">
                    <span class="font-caption text-caption text-outline">Terdaftar Sejak</span>
                    <span class="font-body-semibold text-body-semibold text-on-surface" id="detailDate">-</span>
                </div>
            </div>
            <div class="pt-2 flex justify-end">
                <button class="w-full h-10 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high font-body-semibold text-body-semibold"
                        onclick="closeDetailModal()"
                        type="button">
                    Tutup Rincian
                </button>
            </div>
        </div>
    </div>

    {{-- Notification Toast Feedback --}}
    <div class="fixed bottom-6 right-6 z-50 transform {{ session('success') ? 'translate-y-0 opacity-100' : 'translate-y-24 opacity-0' }} transition-all duration-300 pointer-events-none"
         id="toastNotification">
        <div class="bg-primary text-on-primary px-4 py-3 rounded-xl shadow-lg flex items-center gap-3">
            <span class="material-symbols-outlined text-[20px] text-secondary-container" id="toastIcon">check_circle</span>
            <span class="font-body-semibold text-body-semibold text-sm" id="toastMessage">
                {{ session('success', 'Perubahan berhasil disimpan!') }}
            </span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const STORE_ROUTE = @json(route('unit-usaha.store'));
    const UPDATE_ROUTE_BASE = @json(url('/unit-usaha'));
    const TOTAL_UNIT_COUNT = {{ $totalUnits }};

    function toggleModal(show) {
        const modal = document.getElementById('unitModal');
        const form = document.getElementById('unitForm');
        if (show) {
            form.reset();
            form.action = STORE_ROUTE;
            document.getElementById('formMethodInput').value = 'POST';
            document.getElementById('editUnitId').value = '';
            document.getElementById('modalTitle').textContent = 'Tambah Unit Usaha Baru';
            document.getElementById('modalIcon').textContent = 'add_business';
            document.getElementById('submitBtnText').textContent = 'Simpan Unit Usaha';
            document.getElementById('toggleStatusInput').checked = true;
            document.getElementById('statusLabel').textContent = 'Status Unit: Aktif';
            modal.classList.remove('hidden');
        } else {
            modal.classList.add('hidden');
        }
    }

    function openEditUnit(id, name, category, manager, isActive) {
        toggleModal(true);
        const form = document.getElementById('unitForm');
        form.action = `${UPDATE_ROUTE_BASE}/${id}`;
        document.getElementById('formMethodInput').value = 'PUT';
        document.getElementById('editUnitId').value = id;

        document.getElementById('modalTitle').textContent = 'Ubah Konfigurasi Unit';
        document.getElementById('modalIcon').textContent = 'edit_note';
        document.getElementById('submitBtnText').textContent = 'Simpan Perubahan';
        document.getElementById('inputUnitName').value = name;
        document.getElementById('selectUnitCategory').value = category;
        document.getElementById('inputUnitManager').value = manager;
        document.getElementById('toggleStatusInput').checked = isActive;
        document.getElementById('statusLabel').textContent = isActive ? 'Status Unit: Aktif' : 'Status Unit: Nonaktif';
    }

    function updateToggleText(checkbox) {
        const label = document.getElementById('statusLabel');
        label.textContent = checkbox.checked ? 'Status Unit: Aktif' : 'Status Unit: Nonaktif';
    }

    function confirmToggleStatus(unitName, nextState) {
        const isActivating = nextState === 'aktif';
        const actionText = isActivating ? 'mengaktifkan kembali' : 'menonaktifkan';
        const warning = isActivating
            ? `Unit "${unitName}" akan kembali muncul di opsi kasir operasional.`
            : `Unit "${unitName}" tidak akan muncul di form transaksi baru. Seluruh audit log masa lalu tetap aman.`;

        return confirm(`Apakah Anda yakin ingin ${actionText} unit ${unitName}?

${warning}`);
    }

    function viewUnitDetail(name, category, manager, status, date) {
        document.getElementById('detailName').textContent = name;
        document.getElementById('detailCat').textContent = category;
        document.getElementById('detailManager').textContent = manager;
        document.getElementById('detailStat').textContent = status;
        document.getElementById('detailDate').textContent = date;

        document.getElementById('detailModal').classList.remove('hidden');
    }

    function closeDetailModal() {
        document.getElementById('detailModal').classList.add('hidden');
    }

    function filterTable() {
        const searchVal = document.getElementById('unitSearchInput').value.toLowerCase();
        const catVal = document.getElementById('categoryFilter').value;
        const statusVal = document.getElementById('statusFilter').value;

        const rows = document.querySelectorAll('.unit-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const rowCat = row.getAttribute('data-category');
            const rowStat = row.getAttribute('data-status');

            const matchesSearch = text.includes(searchVal);
            const matchesCat = (catVal === 'all' || rowCat === catVal);
            const matchesStat = (statusVal === 'all' || rowStat === statusVal);

            if (matchesSearch && matchesCat && matchesStat) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        document.getElementById('tableRecordInfo').textContent = `Menampilkan ${visibleCount} dari ${TOTAL_UNIT_COUNT} unit usaha terdaftar`;
    }

    function resetFilters() {
        document.getElementById('unitSearchInput').value = '';
        document.getElementById('categoryFilter').value = 'all';
        document.getElementById('statusFilter').value = 'all';
        filterTable();
    }

    function showToast(message) {
        const toast = document.getElementById('toastNotification');
        const toastMsg = document.getElementById('toastMessage');
        toastMsg.textContent = message;

        toast.classList.remove('translate-y-24', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');

        setTimeout(() => {
            toast.classList.remove('translate-y-0', 'opacity-100');
            toast.classList.add('translate-y-24', 'opacity-0');
        }, 3500);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const toast = document.getElementById('toastNotification');
        if (toast && toast.classList.contains('opacity-100')) {
            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-24', 'opacity-0');
            }, 3500);
        }
    });
</script>
@endpush
