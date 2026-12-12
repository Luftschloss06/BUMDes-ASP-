@extends('layouts.app-akun')

@section('title', 'Data Master Unit Usaha')
@section('header_section', 'Tata Kelola BUMDes')

@section('content')
<div class="flex flex-col w-full">
    {{-- Top Context Header Area --}}
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col space-y-1">
            <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant">
                <span>Beranda</span>
                <span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
                <span>Konfigurasi BUMDes</span>
                <span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
                <span class="text-primary font-body-semibold">Data Master</span>
            </div>
            <div class="flex items-baseline gap-space-sm pt-1">
                <h1 class="font-display-lg text-display-lg text-primary tracking-tight">Data Master Unit Usaha</h1>
                <span class="hidden sm:inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-label-sm bg-secondary-container text-on-secondary-fixed-variant uppercase tracking-wider">Modul Operasional</span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Kelola entitas pendukung aktivitas operasional seperti data pelanggan langganan, master komoditas produk, dan katalog tarif layanan terdistribusi per unit usaha.
            </p>
        </div>

        {{-- Active Unit Selector & Primary Action --}}
        <div class="flex flex-wrap items-center gap-space-sm shrink-0">
            <div class="relative bg-surface-container-low rounded-xl px-3 py-1.5 shadow-sm flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[20px]">storefront</span>
                <div class="flex flex-col text-left pr-2">
                    <span class="font-caption text-[11px] text-outline uppercase tracking-wider leading-none">Unit Usaha Terpilih</span>
                    <select class="bg-transparent font-title-md text-title-md text-on-surface font-semibold focus:outline-none cursor-pointer pr-4 appearance-none py-0.5"
                            id="unitUsahaSelect"
                            data-filter-select>
                        @foreach ($units as $unitKey => $unitName)
                            <option value="{{ $unitKey }}" {{ $selectedUnit === $unitKey ? 'selected' : '' }}>
                                {{ $unitName }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <span class="material-symbols-outlined text-on-surface-variant text-[18px] pointer-events-none -ml-4">expand_more</span>
            </div>

            <a href="{{ route('data-master.create') }}" class="h-11 px-5 rounded-xl bg-primary text-on-primary font-body-semibold text-body-semibold hover:bg-primary-container active:scale-[0.98] transition-all flex items-center gap-2 shadow-sm">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>Tambah Data Master</span>
            </a>
            <button class="hidden h-11 px-5 rounded-xl bg-primary text-on-primary font-body-semibold text-body-semibold hover:bg-primary-container active:scale-[0.98] transition-all flex items-center gap-2 shadow-sm"
                    id="btnTambahMaster"
                    type="button">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>Tambah Data Master</span>
            </button>
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if (session('success'))
        <div class="mb-space-md bg-secondary-container text-on-secondary-fixed-variant px-4 py-3 rounded-xl flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2 font-body-semibold text-body-semibold">
                <span class="material-symbols-outlined text-secondary text-[20px]">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-on-secondary-fixed-variant/70 hover:text-on-secondary-fixed-variant">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-space-md bg-error-container text-on-error-container p-4 rounded-xl flex items-start gap-2 shadow-sm">
            <span class="material-symbols-outlined text-error text-[20px] mt-0.5">error</span>
            <div>
                <p class="font-body-semibold text-body-semibold">Data master belum dapat disimpan:</p>
                <ul class="list-disc list-inside font-caption text-caption mt-1 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Quick Stats Horizon Bento Strip --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-space-md mb-space-lg">
        <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-center justify-between">
            <div class="flex flex-col">
                <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider">Total Pelanggan Air</span>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="font-metric-lg text-metric-lg text-primary">{{ $stats['total_pelanggan'] }}</span>
                    <span class="font-caption text-caption text-secondary flex items-center font-semibold">
                        <span class="material-symbols-outlined text-[14px]">arrow_upward</span> 4.2% bln ini
                    </span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                <span class="material-symbols-outlined text-[24px]">group</span>
            </div>
        </div>

        <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-center justify-between">
            <div class="flex flex-col">
                <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider">Pelanggan Aktif</span>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="font-metric-lg text-metric-lg text-primary">{{ $stats['pelanggan_aktif'] }}</span>
                    <span class="font-caption text-caption text-on-surface-variant">{{ $stats['rasio_aktif'] }}% Rasio</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-lg bg-secondary-container/40 flex items-center justify-center text-secondary">
                <span class="material-symbols-outlined text-[24px]">verified</span>
            </div>
        </div>

        <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-center justify-between">
            <div class="flex flex-col">
                <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider">Meteran Terverifikasi</span>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="font-metric-lg text-metric-lg text-primary">{{ $stats['meteran_terverifikasi'] }}</span>
                    <span class="font-caption text-caption text-tertiary-container">5 Meter Baru</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-lg bg-tertiary-fixed/40 flex items-center justify-center text-tertiary">
                <span class="material-symbols-outlined text-[24px]">speed</span>
            </div>
        </div>

        <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-center justify-between">
            <div class="flex flex-col">
                <span class="font-caption text-caption text-on-surface-variant uppercase tracking-wider">Katalog Produk &amp; Layanan</span>
                <div class="flex items-baseline gap-2 mt-0.5">
                    <span class="font-metric-lg text-metric-lg text-primary">{{ $stats['total_katalog'] }}</span>
                    <span class="font-caption text-caption text-on-surface-variant">{{ $stats['total_produk'] }} Produk &bull; {{ $stats['total_layanan'] }} Jasa</span>
                </div>
            </div>
            <div class="w-11 h-11 rounded-lg bg-surface-container flex items-center justify-center text-primary-container">
                <span class="material-symbols-outlined text-[24px]">inventory_2</span>
            </div>
        </div>
    </div>

    {{-- Primary Tab Bar Navigation --}}
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-lg">
        <div class="flex border-b border-surface-container-high px-space-md pt-2 bg-surface-container-low/50">
            <button class="tab-button relative pb-3 pt-2.5 px-space-lg flex items-center gap-space-sm {{ $activeTab === 'pelanggan' ? 'text-primary font-body-semibold' : 'text-on-surface-variant hover:text-on-surface' }} transition-colors"
                    id="tab-btn-pelanggan"
                    onclick="switchTab('pelanggan')"
                    type="button">
                <span class="material-symbols-outlined text-[20px]">person_pin</span>
                <span>Data Pelanggan</span>
                <span class="px-2 py-0.5 rounded-full text-caption font-label-sm {{ $activeTab === 'pelanggan' ? 'bg-primary text-on-primary' : 'bg-surface-container-high text-on-surface-variant' }} ml-1.5"
                      id="tab-badge-pelanggan">{{ $stats['total_pelanggan'] }}</span>
                <span class="{{ $activeTab === 'pelanggan' ? '' : 'hidden' }} absolute bottom-0 left-0 right-0 h-[3px] bg-primary rounded-t-full"
                      id="tab-indicator-pelanggan"></span>
            </button>

            <button class="tab-button relative pb-3 pt-2.5 px-space-lg flex items-center gap-space-sm {{ $activeTab === 'produk' ? 'text-primary font-body-semibold' : 'text-on-surface-variant hover:text-on-surface' }} transition-colors"
                    id="tab-btn-produk"
                    onclick="switchTab('produk')"
                    type="button">
                <span class="material-symbols-outlined text-[20px]">inventory</span>
                <span>Master Produk / Komoditas</span>
                <span class="px-2 py-0.5 rounded-full text-caption font-label-sm {{ $activeTab === 'produk' ? 'bg-primary text-on-primary' : 'bg-surface-container-high text-on-surface-variant' }} ml-1.5"
                      id="tab-badge-produk">{{ $stats['total_produk'] }}</span>
                <span class="{{ $activeTab === 'produk' ? '' : 'hidden' }} absolute bottom-0 left-0 right-0 h-[3px] bg-primary rounded-t-full"
                      id="tab-indicator-produk"></span>
            </button>

            <button class="tab-button relative pb-3 pt-2.5 px-space-lg flex items-center gap-space-sm {{ $activeTab === 'layanan' ? 'text-primary font-body-semibold' : 'text-on-surface-variant hover:text-on-surface' }} transition-colors"
                    id="tab-btn-layanan"
                    onclick="switchTab('layanan')"
                    type="button">
                <span class="material-symbols-outlined text-[20px]">water_voc</span>
                <span>Katalog Layanan &amp; Jasa</span>
                <span class="px-2 py-0.5 rounded-full text-caption font-label-sm {{ $activeTab === 'layanan' ? 'bg-primary text-on-primary' : 'bg-surface-container-high text-on-surface-variant' }} ml-1.5"
                      id="tab-badge-layanan">{{ $stats['total_layanan'] }}</span>
                <span class="{{ $activeTab === 'layanan' ? '' : 'hidden' }} absolute bottom-0 left-0 right-0 h-[3px] bg-primary rounded-t-full"
                      id="tab-indicator-layanan"></span>
            </button>
        </div>

        {{-- TAB 1: PELANGGAN CONTENT --}}
        <div class="{{ $activeTab === 'pelanggan' ? '' : 'hidden' }} p-space-lg space-y-space-md" id="content-pelanggan">
            {{-- Search & Filters Toolbar --}}
            <div class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-space-md bg-surface-container-low/70 p-3 rounded-xl">
                <div class="flex-1 flex flex-col sm:flex-row items-center gap-space-sm min-w-0">
                    <div class="relative w-full sm:w-80 md:w-96">
                        <span class="material-symbols-outlined text-outline absolute left-3 top-2.5 text-[20px]">search</span>
                        <input class="w-full h-11 pl-10 pr-4 bg-surface-container-lowest rounded-lg font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-sm"
                               id="searchInput"
                               placeholder="Cari nama, ID pelanggan, no meteran, kontak..."
                               type="text"/>
                    </div>
                    <div class="flex items-center gap-space-xs w-full sm:w-auto">
                        <select class="h-11 px-3 bg-surface-container-lowest rounded-lg font-body-md text-body-md text-on-surface focus:outline-none shadow-sm cursor-pointer w-full sm:w-auto"
                                id="statusFilter"
                                data-filter-select>
                            <option value="all">Semua Status</option>
                            <option value="aktif">Status: Aktif</option>
                            <option value="nonaktif">Status: Nonaktif</option>
                        </select>
                        <select class="h-11 px-3 bg-surface-container-lowest rounded-lg font-body-md text-body-md text-on-surface focus:outline-none shadow-sm cursor-pointer w-full sm:w-auto"
                                id="kategoriFilter"
                                data-filter-select>
                            <option value="all">Semua Golongan</option>
                            <option value="rt">Rumah Tangga (RT-1 / RT-2)</option>
                            <option value="niaga">Niaga &amp; Warung</option>
                            <option value="sosial">Fasilitas Sosial &amp; Ibadah</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-space-xs shrink-0">
                    <button class="h-11 w-11 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface-variant flex items-center justify-center transition-colors shadow-sm"
                            onclick="resetFilters()"
                            title="Reset Filter"
                            type="button">
                        <span class="material-symbols-outlined text-[20px]">restart_alt</span>
                    </button>
                    <button class="h-11 px-3.5 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface-variant font-body-semibold text-body-semibold flex items-center gap-1.5 transition-colors shadow-sm"
                            onclick="refreshData()"
                            type="button">
                        <span class="material-symbols-outlined text-[18px]">sync</span>
                        <span>Segarkan</span>
                    </button>
                    <div class="relative inline-block text-left">
                        <button class="h-11 px-3.5 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface-variant font-body-semibold text-body-semibold flex items-center gap-1.5 transition-colors shadow-sm"
                                onclick="toggleExportMenu()"
                                type="button">
                            <span class="material-symbols-outlined text-[18px]">file_download</span>
                            <span>Ekspor</span>
                            <span class="material-symbols-outlined text-[16px]">arrow_drop_down</span>
                        </button>
                        <div class="hidden absolute right-0 mt-1 w-48 rounded-lg bg-surface-container-lowest shadow-lg py-1 z-30 ring-1 ring-black/5"
                             id="exportDropdown">
                            <a class="flex items-center gap-2 px-3 py-2 text-caption text-on-surface hover:bg-surface-container"
                               href="{{ route('data-master.export', ['format' => 'xlsx', 'unit' => $selectedUnit]) }}">
                                <span class="material-symbols-outlined text-[18px] text-secondary">table_view</span> Ekspor ke Excel (.xlsx)
                            </a>
                            <a class="flex items-center gap-2 px-3 py-2 text-caption text-on-surface hover:bg-surface-container"
                               href="#"
                               onclick="toggleExportMenu(); window.print(); return false;">
                                <span class="material-symbols-outlined text-[18px] text-error">picture_as_pdf</span> Ekspor ke PDF Buku Induk
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Main Data Table Pelanggan --}}
            <div class="overflow-x-auto rounded-xl shadow-sm bg-surface-container-lowest">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container text-on-surface-variant font-label-md text-label-md uppercase tracking-wider text-[12px] h-11">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">ID &amp; No. Meteran</th>
                            <th class="py-3 px-4">Nama Pelanggan</th>
                            <th class="py-3 px-4">Kontak &amp; Alamat Domisili</th>
                            <th class="py-3 px-4">Golongan / Tarif</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right pr-6">Aksi Kelola</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container text-body-md font-body-md text-on-surface" id="pelangganTableBody">
                        @forelse ($pelanggans as $index => $pelanggan)
                            @php
                                $isAktif = $pelanggan->status === 'aktif';
                                $avatarClass = match ($pelanggan->golongan_kode) {
                                    'niaga' => 'bg-tertiary-fixed text-on-tertiary-fixed',
                                    'sosial' => 'bg-primary/20 text-primary',
                                    default => ($index === 0 ? 'bg-primary-container text-on-primary' : 'bg-secondary-container text-on-secondary-container'),
                                };
                                $golonganTextClass = match ($pelanggan->golongan_kode) {
                                    'niaga' => 'text-tertiary-container',
                                    'sosial' => 'text-secondary',
                                    default => 'text-primary',
                                };
                            @endphp
                            <tr class="hover:bg-surface/80 transition-colors group {{ $isAktif ? '' : 'opacity-80' }}"
                                data-golongan="{{ $pelanggan->golongan_kode }}"
                                data-status="{{ $pelanggan->status }}">
                                <td class="py-3.5 px-4 text-center text-outline font-label-sm">{{ $index + 1 }}</td>
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-col">
                                        <span class="font-body-semibold {{ $isAktif ? 'text-primary' : 'text-outline' }}">{{ $pelanggan->kode_pelanggan }}</span>
                                        <span class="font-caption text-caption text-outline flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">speed</span> {{ $pelanggan->no_meteran }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-space-sm">
                                        @if (! $isAktif)
                                            <div class="w-8 h-8 rounded-full bg-surface-container text-outline flex items-center justify-center font-bold text-caption shrink-0">
                                                {{ $pelanggan->inisial }}
                                            </div>
                                        @elseif ($pelanggan->is_institusi_sosial)
                                            <div class="w-8 h-8 rounded-full {{ $avatarClass }} flex items-center justify-center font-bold text-caption shrink-0">
                                                <span class="material-symbols-outlined text-[16px]">mosque</span>
                                            </div>
                                        @else
                                            <div class="w-8 h-8 rounded-full {{ $avatarClass }} flex items-center justify-center font-bold text-caption shrink-0">
                                                {{ $pelanggan->inisial }}
                                            </div>
                                        @endif
                                        <div class="flex flex-col">
                                            <span class="font-body-semibold text-on-surface {{ $isAktif ? '' : 'line-through decoration-outline' }}">{{ $pelanggan->nama_pelanggan }}</span>
                                            <span class="font-caption text-caption {{ $isAktif ? 'text-on-surface-variant' : 'text-outline' }}">{{ $pelanggan->keterangan_identitas }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-col">
                                        @if ($isAktif)
                                            <span class="flex items-center gap-1 text-on-surface text-[13px]">
                                                <span class="material-symbols-outlined text-[14px] text-secondary">chat</span> {{ $pelanggan->no_telepon }}
                                            </span>
                                            <span class="font-caption text-caption text-on-surface-variant">{{ $pelanggan->alamat_domisili }}</span>
                                        @else
                                            <span class="flex items-center gap-1 text-outline text-[13px]">
                                                <span class="material-symbols-outlined text-[14px]">phone_disabled</span> {{ $pelanggan->no_telepon ?: '-' }}
                                            </span>
                                            <span class="font-caption text-caption text-outline">{{ $pelanggan->alamat_domisili }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-col">
                                        <span class="font-label-sm text-label-sm {{ $isAktif ? $golonganTextClass : 'text-outline' }}">{{ $pelanggan->golongan_nama }}</span>
                                        <span class="font-caption text-caption {{ $isAktif ? 'text-on-surface-variant' : 'text-outline' }}">{{ $pelanggan->tarif_label }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if ($isAktif)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[12px] font-label-sm bg-secondary-container text-on-secondary-fixed-variant">
                                            <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[12px] font-label-sm bg-surface-container text-outline">
                                            <span class="w-1.5 h-1.5 rounded-full bg-outline"></span> Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right pr-6">
                                    <div class="inline-flex items-center gap-1">
                                        <button class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors"
                                                onclick='viewCustomerDetail(@json($pelanggan))'
                                                title="{{ $isAktif ? 'Lihat Kartu Pelanggan' : 'Lihat Kartu Riwayat' }}"
                                                type="button">
                                            <span class="material-symbols-outlined text-[18px]">{{ $isAktif ? 'visibility' : 'history' }}</span>
                                        </button>
                                        @if ($isAktif)
                                            <button class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-primary transition-colors"
                                                    data-pelanggan-id="{{ $pelanggan->id }}"
                                                    onclick='openEditPelanggan(@json($pelanggan))'
                                                    title="Ubah Data"
                                                    type="button">
                                                <span class="material-symbols-outlined text-[18px]">edit_note</span>
                                            </button>
                                        @endif
                                        <form action="{{ route('data-master.pelanggan.toggle-status', $pelanggan->id) }}"
                                              class="inline"
                                              method="POST"
                                              onsubmit="return confirm('Apakah Anda yakin ingin mengubah status pelanggan &quot;{{ $pelanggan->nama_pelanggan }}&quot; menjadi {{ $isAktif ? 'Nonaktif' : 'Aktif' }}?')">
                                            @csrf
                                            @method('PATCH')
                                            <input name="unit_kode" type="hidden" value="{{ $selectedUnit }}"/>
                                            <button class="p-1.5 rounded-lg {{ $isAktif ? 'text-outline hover:bg-error-container hover:text-error' : 'text-secondary hover:bg-secondary-container' }} transition-colors"
                                                    title="{{ $isAktif ? 'Nonaktifkan Layanan' : 'Aktifkan Kembali Meteran' }}"
                                                    type="submit">
                                                <span class="material-symbols-outlined text-[18px]">{{ $isAktif ? 'toggle_on' : 'toggle_off' }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-8 px-4 text-center text-on-surface-variant" colspan="7">
                                    Belum ada data pelanggan terdaftar pada unit usaha <strong>{{ $selectedUnitShortName }}</strong>. Klik tombol <strong>Tambah Pelanggan</strong> untuk mendaftarkan data baru.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination & Ledger Summary Footer --}}
            <div class="flex flex-col sm:flex-row items-center justify-between gap-space-md pt-space-xs text-on-surface-variant">
                <div class="font-caption text-caption flex items-center gap-1.5">
                    <span>Menampilkan</span>
                    <span class="font-body-semibold text-on-surface">1 - {{ $pelanggans->count() }}</span>
                    <span>dari</span>
                    <span class="font-body-semibold text-on-surface">{{ $stats['total_pelanggan'] }}</span>
                    <span>total arsip pelanggan {{ $selectedUnit === 'pam' ? 'PAM' : $selectedUnitShortName }}</span>
                </div>
                <div class="flex items-center gap-1 font-label-sm">
                    <button class="h-8 px-2.5 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface-variant flex items-center justify-center disabled:opacity-40" disabled="" type="button">
                        <span class="material-symbols-outlined text-[16px]">chevron_left</span>
                    </button>
                    <button class="h-8 w-8 rounded-lg bg-primary text-on-primary font-bold" type="button">1</button>
                    <button class="h-8 w-8 rounded-lg hover:bg-surface-container text-on-surface-variant" type="button">2</button>
                    <button class="h-8 w-8 rounded-lg hover:bg-surface-container text-on-surface-variant" type="button">3</button>
                    <span class="px-1 text-outline">...</span>
                    <button class="h-8 w-8 rounded-lg hover:bg-surface-container text-on-surface-variant" type="button">84</button>
                    <button class="h-8 px-2.5 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface-variant flex items-center justify-center" type="button">
                        <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- TAB 2: PRODUK CONTENT --}}
        <div class="{{ $activeTab === 'produk' ? '' : 'hidden' }} p-space-lg space-y-space-md" id="content-produk">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-space-sm bg-surface-container-low/70 p-3 rounded-xl">
                <div>
                    <h3 class="font-title-md text-title-md text-primary font-bold">Master Barang &amp; Komoditas Terkait {{ $selectedUnit === 'pam' ? 'PAM' : $selectedUnitShortName }}</h3>
                    <p class="font-caption text-caption text-on-surface-variant">Daftar sparepart perpipaan, water meter pengganti, dan kran resmi inventaris.</p>
                </div>
                <button class="h-9 px-4 rounded-lg bg-primary text-on-primary font-label-sm text-label-sm flex items-center gap-1.5 shadow-sm"
                        onclick="openModalProduk()"
                        type="button">
                    <span class="material-symbols-outlined text-[18px]">add</span> Tambah Produk
                </button>
            </div>

            <div class="overflow-x-auto rounded-xl shadow-sm bg-surface-container-lowest">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container text-on-surface-variant font-label-md text-label-md uppercase tracking-wider text-[12px] h-11">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Kode Produk</th>
                            <th class="py-3 px-4">Nama Produk &amp; Spesifikasi</th>
                            <th class="py-3 px-4">Kategori Komoditas</th>
                            <th class="py-3 px-4 text-right">Harga Satuan (HET)</th>
                            <th class="py-3 px-4 text-center">Stok Gudang</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right pr-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container text-body-md font-body-md text-on-surface">
                        @forelse ($produks as $index => $produk)
                            <tr class="hover:bg-surface/80 transition-colors">
                                <td class="py-3 px-4 text-center text-outline">{{ $index + 1 }}</td>
                                <td class="py-3 px-4 font-body-semibold text-primary">{{ $produk->kode_produk }}</td>
                                <td class="py-3 px-4">
                                    <span class="font-body-semibold text-on-surface block">{{ $produk->nama_produk }}</span>
                                    <span class="font-caption text-caption text-outline">{{ $produk->spesifikasi }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full bg-surface-container text-caption font-label-sm">{{ $produk->kategori_komoditas }}</span>
                                </td>
                                <td class="py-3 px-4 text-right font-body-semibold">Rp {{ number_format($produk->harga_satuan, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="font-label-sm text-secondary">{{ $produk->stok_gudang }} {{ $produk->satuan }}</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[12px] font-label-sm bg-secondary-container text-on-secondary-fixed-variant">
                                        {{ ucfirst($produk->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right pr-6">
                                    <button class="p-1 rounded text-on-surface-variant hover:text-primary"
                                            onclick='openEditProduk(@json($produk))'
                                            title="Ubah Produk"
                                            type="button">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-8 px-4 text-center text-on-surface-variant" colspan="8">
                                    Belum ada komoditas produk terdaftar pada unit usaha <strong>{{ $selectedUnitShortName }}</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB 3: LAYANAN CONTENT --}}
        <div class="{{ $activeTab === 'layanan' ? '' : 'hidden' }} p-space-lg space-y-space-md" id="content-layanan">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-space-sm bg-surface-container-low/70 p-3 rounded-xl">
                <div>
                    <h3 class="font-title-md text-title-md text-primary font-bold">Katalog Tarif &amp; Layanan {{ $selectedUnitShortName }}</h3>
                    <p class="font-caption text-caption text-on-surface-variant">Master tarif air per kubikasi, biaya pasang baru, serta jasa perbaikan instalasi.</p>
                </div>
                <button class="h-9 px-4 rounded-lg bg-primary text-on-primary font-label-sm text-label-sm flex items-center gap-1.5 shadow-sm"
                        onclick="openModalLayanan()"
                        type="button">
                    <span class="material-symbols-outlined text-[18px]">add</span> Tambah Layanan
                </button>
            </div>

            <div class="overflow-x-auto rounded-xl shadow-sm bg-surface-container-lowest">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container text-on-surface-variant font-label-md text-label-md uppercase tracking-wider text-[12px] h-11">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Kode Layanan</th>
                            <th class="py-3 px-4">Nama Layanan / Jasa</th>
                            <th class="py-3 px-4">Skema Tarif / Biaya</th>
                            <th class="py-3 px-4">Biaya Administrasi/Pasang</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right pr-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-container text-body-md font-body-md text-on-surface">
                        @forelse ($layanans as $index => $layanan)
                            <tr class="hover:bg-surface/80 transition-colors">
                                <td class="py-3 px-4 text-center text-outline">{{ $index + 1 }}</td>
                                <td class="py-3 px-4 font-body-semibold text-primary">{{ $layanan->kode_layanan }}</td>
                                <td class="py-3 px-4">
                                    <span class="font-body-semibold text-on-surface block">{{ $layanan->nama_layanan }}</span>
                                    <span class="font-caption text-caption text-outline">{{ $layanan->deskripsi_tarif }}</span>
                                </td>
                                <td class="py-3 px-4 font-body-semibold">{{ $layanan->skema_tarif }}</td>
                                <td class="py-3 px-4 text-on-surface-variant">{{ $layanan->biaya_administrasi }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[12px] font-label-sm bg-secondary-container text-on-secondary-fixed-variant">
                                        {{ ucfirst($layanan->status) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right pr-6">
                                    <button class="p-1 rounded text-on-surface-variant hover:text-primary"
                                            onclick='openEditLayanan(@json($layanan))'
                                            title="Ubah Layanan"
                                            type="button">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-8 px-4 text-center text-on-surface-variant" colspan="7">
                                    Belum ada katalog layanan terdaftar pada unit usaha <strong>{{ $selectedUnitShortName }}</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Operational Policy & Audit Guardrails Section --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-space-lg mt-space-sm mb-space-lg">
        {{-- Policy Info Card --}}
        <div class="lg:col-span-2 bg-surface-container-low rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-space-sm mb-space-sm">
                    <div class="w-8 h-8 rounded-lg bg-primary text-on-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[18px]">verified_user</span>
                    </div>
                    <div>
                        <h4 class="font-title-md text-title-md text-primary font-bold">Integritas Data Master &amp; Kepatuhan Kebijakan BUMDes</h4>
                        <span class="font-caption text-caption text-on-surface-variant">Berdasarkan Ketentuan SOP Tata Kelola Finansial &amp; Operasional Tirta Mandiri</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md pt-space-sm">
                    <div class="bg-surface-container-lowest p-space-md rounded-lg flex flex-col justify-start">
                        <div class="flex items-center gap-2 text-primary font-body-semibold text-[13px] mb-1">
                            <span class="material-symbols-outlined text-[18px] text-secondary">share_location</span>
                            <span>Isolasi Unit Usaha</span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
                            Seluruh relasi data master terikat <em>strictly</em> pada unit aktif <strong class="text-primary">"{{ $selectedUnitShortName }}"</strong> demi memisahkan pembukuan laba rugi antar unit.
                        </p>
                    </div>
                    <div class="bg-surface-container-lowest p-space-md rounded-lg flex flex-col justify-start">
                        <div class="flex items-center gap-2 text-primary font-body-semibold text-[13px] mb-1">
                            <span class="material-symbols-outlined text-[18px] text-secondary">lock_clock</span>
                            <span>Proteksi Riwayat Audit</span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
                            Data pelanggan tidak dihapus permanen melainkan dinonaktifkan (<em>soft-disable</em>) agar tidak merusak konsistensi jejak riwayat invoice tahun lalu.
                        </p>
                    </div>
                    <div class="bg-surface-container-lowest p-space-md rounded-lg flex flex-col justify-start">
                        <div class="flex items-center gap-2 text-primary font-body-semibold text-[13px] mb-1">
                            <span class="material-symbols-outlined text-[18px] text-secondary">sync_saved_locally</span>
                            <span>Sinkronisasi Otomatis</span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant leading-relaxed">
                            Katalog pelanggan, produk, dan tarif layanan otomatis terhubung ke sistem POS kasir loket pembayaran desa dan aplikasi catat meter mandiri warga.
                        </p>
                    </div>
                </div>
            </div>
            <div class="mt-space-md pt-space-sm flex items-center justify-between text-caption text-on-surface-variant border-t border-surface-container">
                <span class="flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px] text-primary">info</span>
                    Terakhir diperbarui oleh Petugas Loket ({{ auth()->user()->name ?? 'Bpk. Hartono' }}) pada 24 Okt 2024, 08:30 WIB
                </span>
                @if($sopUnitId && auth()->user()->role === 'pengelola')
                <a class="text-primary hover:underline font-body-semibold flex items-center gap-0.5"
                   href="{{ route('template-layanan.unduh-sop', ['unit_id' => $sopUnitId]) }}">
                    <span>Unduh Pedoman SOP</span>
                    <span class="material-symbols-outlined text-[14px]">open_in_new</span>
                </a>
                @elseif($sopUnitId)
                <span class="text-outline font-body-semibold flex items-center gap-0.5" title="SOP unit dikelola oleh Pengelola BUMDes">
                    <span>SOP dikelola Pengelola BUMDes</span>
                    <span class="material-symbols-outlined text-[14px]">info</span>
                </span>
                @else
                <span class="text-outline font-body-semibold flex items-center gap-0.5" title="Template layanan belum tersedia untuk unit ini">
                    <span>Pedoman SOP belum tersedia</span>
                    <span class="material-symbols-outlined text-[14px]">info</span>
                </span>
                @endif
            </div>
        </div>

        {{-- Quick Master Summary Snapshot Card --}}
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-space-sm">
                    <span class="font-caption text-caption text-outline uppercase tracking-wider">Distribusi Golongan</span>
                    <span class="font-label-sm text-label-sm text-secondary bg-secondary-container/40 px-2 py-0.5 rounded-full">Oktober 2024</span>
                </div>
                <h4 class="font-title-md text-title-md text-primary font-bold">Segmentasi Sambungan Air</h4>
                <p class="font-caption text-caption text-on-surface-variant mb-space-md">Komposisi {{ $stats['total_pelanggan'] }} pelanggan yang tercatat di jaringan pipa utama desa.</p>

                {{-- Visual Distribution Bar --}}
                <div class="w-full h-3 bg-surface-container rounded-full overflow-hidden flex gap-0.5 mb-space-sm">
                    <div class="h-full bg-primary" style="width: 85.7%;" title="Rumah Tangga: 360 (85.7%)"></div>
                    <div class="h-full bg-tertiary-container" style="width: 10%;" title="Niaga / UMKM: 42 (10%)"></div>
                    <div class="h-full bg-secondary" style="width: 4.3%;" title="Sosial / Ibadah: 18 (4.3%)"></div>
                </div>

                <div class="space-y-2 pt-1">
                    <div class="flex items-center justify-between font-caption text-caption">
                        <span class="flex items-center gap-1.5 text-on-surface">
                            <span class="w-2.5 h-2.5 rounded-sm bg-primary"></span>
                            Rumah Tangga (RT)
                        </span>
                        <span class="font-body-semibold text-primary">360 Pelanggan (85.7%)</span>
                    </div>
                    <div class="flex items-center justify-between font-caption text-caption">
                        <span class="flex items-center gap-1.5 text-on-surface">
                            <span class="w-2.5 h-2.5 rounded-sm bg-tertiary-container"></span>
                            Niaga / Warung / Industri Rumah
                        </span>
                        <span class="font-body-semibold text-tertiary">42 Pelanggan (10.0%)</span>
                    </div>
                    <div class="flex items-center justify-between font-caption text-caption">
                        <span class="flex items-center gap-1.5 text-on-surface">
                            <span class="w-2.5 h-2.5 rounded-sm bg-secondary"></span>
                            Fasilitas Sosial &amp; Tempat Ibadah
                        </span>
                        <span class="font-body-semibold text-secondary">18 Titik (4.3%)</span>
                    </div>
                </div>
            </div>

            {{-- Action Footer --}}
            <div class="pt-space-md mt-space-md border-t border-surface-container flex items-center justify-between">
                <span class="font-caption text-caption text-outline">Kapasitas Sumber: 12 L/dtk</span>
                <button class="px-3 py-1.5 rounded-lg bg-surface-container hover:bg-surface-container-high text-primary font-label-sm text-label-sm transition-colors flex items-center gap-1"
                        onclick="alert('Membuka Peta Zonasi Meteran Wilayah Desa Tirta Mandiri')"
                        type="button">
                    <span class="material-symbols-outlined text-[16px]">map</span>
                    <span>Peta Sebaran</span>
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL 1: Form Tambah Pelanggan Baru --}}
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-primary/40 backdrop-blur-sm p-4" id="modalTambahMaster">
        <div class="bg-surface-container-lowest rounded-2xl shadow-2xl max-w-xl w-full overflow-hidden flex flex-col">
            <div class="px-space-lg py-space-md bg-surface-container-low flex items-center justify-between border-b border-surface-container">
                <div class="flex items-center gap-space-sm">
                    <div class="w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]">person_add</span>
                    </div>
                    <div>
                        <h3 class="font-title-md text-title-md text-primary font-bold">Pendaftaran Pelanggan Baru PAM</h3>
                        <span class="font-caption text-caption text-on-surface-variant">Unit Usaha: {{ $selectedUnitShortName }}</span>
                    </div>
                </div>
                <button class="p-1 rounded-lg text-outline hover:text-on-surface hover:bg-surface-container"
                        onclick="closeModalTambah()"
                        type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <form action="{{ route('data-master.pelanggan.store') }}"
                  class="p-space-lg space-y-space-md overflow-y-auto max-h-[768px]"
                  id="formTambahPelanggan"
                  method="POST">
                @csrf
                <input name="unit_kode" type="hidden" value="{{ $selectedUnit }}"/>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">ID Pelanggan (Otomatis)</label>
                        <input class="w-full h-11 px-3 bg-surface-container rounded-lg font-body-semibold text-outline text-body-md cursor-not-allowed"
                               readonly
                               type="text"
                               value="{{ $nextKodePelanggan }}"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">No. Seri Meter Air <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary"
                               name="no_meteran"
                               placeholder="Contoh: MTR-2024-0421"
                               required
                               type="text"/>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Nama Lengkap Pemohon / Institusi <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary"
                               name="nama_pelanggan"
                               placeholder="Nama kepala keluarga atau institusi..."
                               required
                               type="text"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Keterangan Identitas / NIK</label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary"
                               name="keterangan_identitas"
                               placeholder="Contoh: Kepala Keluarga (NIK: 3304***412)"
                               type="text"/>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Nomor WhatsApp / HP <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary"
                               name="no_telepon"
                               placeholder="08xxxxxxxxxx"
                               required
                               type="tel"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Golongan / Skema Tarif <span class="text-error">*</span></label>
                        <select class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary"
                                name="golongan_tarif">
                            <option value="RT-1">Rumah Tangga A-1 (Rp 2.500/m&sup3;)</option>
                            <option value="RT-2">Rumah Tangga A-2 (Rp 3.000/m&sup3;)</option>
                            <option value="NIAGA">Niaga &amp; Warung (Rp 3.800/m&sup3;)</option>
                            <option value="SOSIAL">Sosial Khusus (Rp 1.000/m&sup3;)</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-label-md text-label-md text-on-surface">Alamat Lengkap &amp; Dusun <span class="text-error">*</span></label>
                    <textarea class="w-full p-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:border-primary"
                              name="alamat_domisili"
                              placeholder="Contoh: RT 02 / RW 01, Dusun Krajan Barat (Dekat Balai RT)..."
                              required
                              rows="2"></textarea>
                </div>

                <div class="p-3 bg-secondary-container/30 rounded-xl flex items-start gap-2.5 text-caption text-on-secondary-fixed-variant">
                    <span class="material-symbols-outlined text-[18px] text-secondary shrink-0 mt-0.5">verified</span>
                    <span>Data yang didaftarkan akan diverifikasi oleh Tim Teknis PAM Tirta sebelum aktivasi meteran resmi dan pembacaan meter perdana.</span>
                </div>

                <div class="flex items-center justify-end gap-space-sm pt-space-xs">
                    <button class="h-11 px-4 rounded-xl bg-surface-container text-on-surface-variant font-body-semibold text-body-semibold hover:bg-surface-container-high transition-colors"
                            onclick="closeModalTambah()"
                            type="button">
                        Batalkan
                    </button>
                    <button class="h-11 px-6 rounded-xl bg-primary text-on-primary font-body-semibold text-body-semibold hover:bg-primary-container transition-all shadow-sm"
                            type="submit">
                        Simpan &amp; Daftarkan Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 2: Edit Pelanggan --}}
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-primary/40 backdrop-blur-sm p-4" id="modalEditPelanggan">
        <div class="bg-surface-container-lowest rounded-2xl shadow-2xl max-w-xl w-full overflow-hidden flex flex-col">
            <div class="px-space-lg py-space-md bg-surface-container-low flex items-center justify-between border-b border-surface-container">
                <div class="flex items-center gap-space-sm">
                    <div class="w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]">edit_note</span>
                    </div>
                    <div>
                        <h3 class="font-title-md text-title-md text-primary font-bold">Ubah Data Pelanggan</h3>
                        <span class="font-caption text-caption text-on-surface-variant" id="editPelangganSubtitle">ID: CUST-TRT-001</span>
                    </div>
                </div>
                <button class="p-1 rounded-lg text-outline hover:text-on-surface hover:bg-surface-container"
                        onclick="closeModalEditPelanggan()"
                        type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <form action="#" class="p-space-lg space-y-space-md" id="formEditPelanggan" method="POST">
                @csrf
                @method('PUT')
                <input name="unit_kode" type="hidden" value="{{ $selectedUnit }}"/>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">ID Pelanggan</label>
                        <input class="w-full h-11 px-3 bg-surface-container rounded-lg font-body-semibold text-outline text-body-md cursor-not-allowed"
                               id="edit_kode_pelanggan"
                               readonly
                               type="text"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">No. Seri Meter Air <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="edit_no_meteran"
                               name="no_meteran"
                               required
                               type="text"/>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Nama Pelanggan <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="edit_nama_pelanggan"
                               name="nama_pelanggan"
                               required
                               type="text"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Keterangan Identitas</label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="edit_keterangan_identitas"
                               name="keterangan_identitas"
                               type="text"/>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Nomor WhatsApp / HP <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="edit_no_telepon"
                               name="no_telepon"
                               required
                               type="text"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Golongan / Skema Tarif</label>
                        <select class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                                id="edit_golongan_tarif"
                                name="golongan_tarif">
                            <option value="RT-1">Rumah Tangga A-1 (Rp 2.500/m&sup3;)</option>
                            <option value="RT-2">Rumah Tangga A-2 (Rp 3.000/m&sup3;)</option>
                            <option value="NIAGA">Niaga &amp; Warung (Rp 3.800/m&sup3;)</option>
                            <option value="SOSIAL">Sosial Khusus (Rp 1.000/m&sup3;)</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-label-md text-label-md text-on-surface">Alamat Lengkap &amp; Dusun <span class="text-error">*</span></label>
                    <textarea class="w-full p-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                              id="edit_alamat_domisili"
                              name="alamat_domisili"
                              required
                              rows="2"></textarea>
                </div>

                <div class="flex items-center justify-end gap-space-sm pt-space-xs">
                    <button class="h-11 px-4 rounded-xl bg-surface-container text-on-surface-variant font-body-semibold text-body-semibold"
                            onclick="closeModalEditPelanggan()"
                            type="button">
                        Batal
                    </button>
                    <button class="h-11 px-6 rounded-xl bg-primary text-on-primary font-body-semibold text-body-semibold hover:bg-primary-container transition-all"
                            type="submit">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 3: Tambah / Edit Komoditas Produk --}}
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-primary/40 backdrop-blur-sm p-4" id="modalProduk">
        <div class="bg-surface-container-lowest rounded-2xl shadow-2xl max-w-xl w-full overflow-hidden flex flex-col">
            <div class="px-space-lg py-space-md bg-surface-container-low flex items-center justify-between border-b border-surface-container">
                <div class="flex items-center gap-space-sm">
                    <div class="w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                    </div>
                    <div>
                        <h3 class="font-title-md text-title-md text-primary font-bold" id="modalProdukTitle">Tambah Komoditas Produk</h3>
                        <span class="font-caption text-caption text-on-surface-variant">Unit Usaha: {{ $selectedUnitShortName }}</span>
                    </div>
                </div>
                <button class="p-1 rounded-lg text-outline hover:text-on-surface hover:bg-surface-container"
                        onclick="closeModalProduk()"
                        type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <form action="{{ route('data-master.produk.store') }}" class="p-space-lg space-y-space-md" id="formProduk" method="POST">
                @csrf
                <input id="produk_method" name="_method" type="hidden" value="POST"/>
                <input name="unit_kode" type="hidden" value="{{ $selectedUnit }}"/>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Kode Produk</label>
                        <input class="w-full h-11 px-3 bg-surface-container rounded-lg font-body-semibold text-outline text-body-md cursor-not-allowed"
                               id="produk_kode"
                               readonly
                               type="text"
                               value="{{ $nextKodeProduk }}"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Kategori Komoditas <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="produk_kategori"
                               name="kategori_komoditas"
                               placeholder="Contoh: Perpipaan & Fitting"
                               required
                               type="text"/>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-label-md text-label-md text-on-surface">Nama Produk <span class="text-error">*</span></label>
                    <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                           id="produk_nama"
                           name="nama_produk"
                           placeholder="Contoh: Pipa PVC AW 0.75 Inch"
                           required
                           type="text"/>
                </div>

                <div class="space-y-1">
                    <label class="font-label-md text-label-md text-on-surface">Spesifikasi / Merk</label>
                    <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                           id="produk_spesifikasi"
                           name="spesifikasi"
                           placeholder="Contoh: Merk Rucika Standard SNI"
                           type="text"/>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Harga Satuan (Rp) <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="produk_harga"
                               min="0"
                               name="harga_satuan"
                               placeholder="50000"
                               required
                               type="number"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Stok Gudang <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="produk_stok"
                               min="0"
                               name="stok_gudang"
                               placeholder="25"
                               required
                               type="number"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Satuan <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="produk_satuan"
                               name="satuan"
                               placeholder="Unit / Pcs / Batang"
                               required
                               type="text"/>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-space-sm pt-space-xs">
                    <button class="h-11 px-4 rounded-xl bg-surface-container text-on-surface-variant font-body-semibold text-body-semibold"
                            onclick="closeModalProduk()"
                            type="button">
                        Batal
                    </button>
                    <button class="h-11 px-6 rounded-xl bg-primary text-on-primary font-body-semibold text-body-semibold hover:bg-primary-container transition-all"
                            type="submit">
                        Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 4: Tambah / Edit Layanan & Jasa --}}
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-primary/40 backdrop-blur-sm p-4" id="modalLayanan">
        <div class="bg-surface-container-lowest rounded-2xl shadow-2xl max-w-xl w-full overflow-hidden flex flex-col">
            <div class="px-space-lg py-space-md bg-surface-container-low flex items-center justify-between border-b border-surface-container">
                <div class="flex items-center gap-space-sm">
                    <div class="w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]">water_voc</span>
                    </div>
                    <div>
                        <h3 class="font-title-md text-title-md text-primary font-bold" id="modalLayananTitle">Tambah Katalog Layanan &amp; Jasa</h3>
                        <span class="font-caption text-caption text-on-surface-variant">Unit Usaha: {{ $selectedUnitShortName }}</span>
                    </div>
                </div>
                <button class="p-1 rounded-lg text-outline hover:text-on-surface hover:bg-surface-container"
                        onclick="closeModalLayanan()"
                        type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <form action="{{ route('data-master.layanan.store') }}" class="p-space-lg space-y-space-md" id="formLayanan" method="POST">
                @csrf
                <input id="layanan_method" name="_method" type="hidden" value="POST"/>
                <input name="unit_kode" type="hidden" value="{{ $selectedUnit }}"/>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Kode Layanan</label>
                        <input class="w-full h-11 px-3 bg-surface-container rounded-lg font-body-semibold text-outline text-body-md cursor-not-allowed"
                               id="layanan_kode"
                               readonly
                               type="text"
                               value="{{ $nextKodeLayanan }}"/>
                    </div>
                    <div class="space-y-1">
                        <label class="font-label-md text-label-md text-on-surface">Skema Tarif / Biaya <span class="text-error">*</span></label>
                        <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                               id="layanan_skema"
                               name="skema_tarif"
                               placeholder="Contoh: Rp 3.800 / m³"
                               required
                               type="text"/>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-label-md text-label-md text-on-surface">Nama Layanan / Jasa <span class="text-error">*</span></label>
                    <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                           id="layanan_nama"
                           name="nama_layanan"
                           placeholder="Contoh: Penyaluran Air Bersih - Niaga Kecil"
                           required
                           type="text"/>
                </div>

                <div class="space-y-1">
                    <label class="font-label-md text-label-md text-on-surface">Keterangan / Ketentuan Tarif</label>
                    <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                           id="layanan_deskripsi"
                           name="deskripsi_tarif"
                           placeholder="Contoh: Tarif pemakaian komersial & UMKM desa"
                           type="text"/>
                </div>

                <div class="space-y-1">
                    <label class="font-label-md text-label-md text-on-surface">Biaya Administrasi / Pasang <span class="text-error">*</span></label>
                    <input class="w-full h-11 px-3 bg-surface-container-lowest border border-outline-variant/60 rounded-lg font-body-md text-body-md text-on-surface"
                           id="layanan_admin"
                           name="biaya_administrasi"
                           placeholder="Contoh: Beban Tetap Rp 15.000 / bln"
                           required
                           type="text"/>
                </div>

                <div class="flex items-center justify-end gap-space-sm pt-space-xs">
                    <button class="h-11 px-4 rounded-xl bg-surface-container text-on-surface-variant font-body-semibold text-body-semibold"
                            onclick="closeModalLayanan()"
                            type="button">
                        Batal
                    </button>
                    <button class="h-11 px-6 rounded-xl bg-primary text-on-primary font-body-semibold text-body-semibold hover:bg-primary-container transition-all"
                            type="submit">
                        Simpan Layanan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentTab = @json($activeTab);

    // Tab switching function
    function switchTab(tabName) {
        currentTab = tabName;
        const tabs = ['pelanggan', 'produk', 'layanan'];
        tabs.forEach(tab => {
            const content = document.getElementById('content-' + tab);
            const btn = document.getElementById('tab-btn-' + tab);
            const indicator = document.getElementById('tab-indicator-' + tab);
            const badge = document.getElementById('tab-badge-' + tab);

            if (tab === tabName) {
                content.classList.remove('hidden');
                btn.classList.add('text-primary', 'font-body-semibold');
                btn.classList.remove('text-on-surface-variant');
                indicator.classList.remove('hidden');
                badge.classList.add('bg-primary', 'text-on-primary');
                badge.classList.remove('bg-surface-container-high', 'text-on-surface-variant');
            } else {
                content.classList.add('hidden');
                btn.classList.remove('text-primary', 'font-body-semibold');
                btn.classList.add('text-on-surface-variant');
                indicator.classList.add('hidden');
                badge.classList.remove('bg-primary', 'text-on-primary');
                badge.classList.add('bg-surface-container-high', 'text-on-surface-variant');
            }
        });

        // Update tambah button text contextually
        const btnTambah = document.getElementById('btnTambahMaster');
        if (tabName === 'pelanggan') {
            btnTambah.innerHTML = '<span class="material-symbols-outlined text-[20px]">person_add</span><span>Tambah Pelanggan</span>';
        } else if (tabName === 'produk') {
            btnTambah.innerHTML = '<span class="material-symbols-outlined text-[20px]">add_box</span><span>Tambah Produk</span>';
        } else {
            btnTambah.innerHTML = '<span class="material-symbols-outlined text-[20px]">post_add</span><span>Tambah Layanan</span>';
        }
    }

    // Primary Top CTA Modal Handler (context-aware based on active tab)
    const modalTambah = document.getElementById('modalTambahMaster');
    document.getElementById('btnTambahMaster').addEventListener('click', () => {
        if (currentTab === 'produk') {
            openModalProduk();
        } else if (currentTab === 'layanan') {
            openModalLayanan();
        } else {
            modalTambah.classList.remove('hidden');
            modalTambah.classList.add('flex');
        }
    });

    function closeModalTambah() {
        modalTambah.classList.add('hidden');
        modalTambah.classList.remove('flex');
    }

    // Edit Pelanggan Modal
    const modalEditPelanggan = document.getElementById('modalEditPelanggan');
    function openEditPelanggan(pelanggan) {
        const form = document.getElementById('formEditPelanggan');
        form.action = `{{ url('/data-master/pelanggan') }}/${pelanggan.id}`;
        document.getElementById('editPelangganSubtitle').textContent = `ID: ${pelanggan.kode_pelanggan}`;
        document.getElementById('edit_kode_pelanggan').value = pelanggan.kode_pelanggan;
        document.getElementById('edit_no_meteran').value = pelanggan.no_meteran;
        document.getElementById('edit_nama_pelanggan').value = pelanggan.nama_pelanggan;
        document.getElementById('edit_keterangan_identitas').value = pelanggan.keterangan_identitas || '';
        document.getElementById('edit_no_telepon').value = pelanggan.no_telepon;
        document.getElementById('edit_alamat_domisili').value = pelanggan.alamat_domisili;

        const golonganMap = {
            'rt': 'RT-1',
            'niaga': 'NIAGA',
            'sosial': 'SOSIAL'
        };
        document.getElementById('edit_golongan_tarif').value = golonganMap[pelanggan.golongan_kode] || 'RT-1';

        modalEditPelanggan.classList.remove('hidden');
        modalEditPelanggan.classList.add('flex');
    }

    function closeModalEditPelanggan() {
        modalEditPelanggan.classList.add('hidden');
        modalEditPelanggan.classList.remove('flex');
    }

    // Produk Modal (Create / Edit)
    const modalProduk = document.getElementById('modalProduk');
    function openModalProduk() {
        document.getElementById('modalProdukTitle').textContent = 'Tambah Komoditas Produk';
        document.getElementById('formProduk').action = @json(route('data-master.produk.store'));
        document.getElementById('produk_method').value = 'POST';
        document.getElementById('produk_kode').value = @json($nextKodeProduk);
        document.getElementById('produk_nama').value = '';
        document.getElementById('produk_spesifikasi').value = '';
        document.getElementById('produk_kategori').value = '';
        document.getElementById('produk_harga').value = '';
        document.getElementById('produk_stok').value = '';
        document.getElementById('produk_satuan').value = '';
        modalProduk.classList.remove('hidden');
        modalProduk.classList.add('flex');
    }

    function openEditProduk(produk) {
        document.getElementById('modalProdukTitle').textContent = 'Ubah Komoditas Produk';
        document.getElementById('formProduk').action = `{{ url('/data-master/produk') }}/${produk.id}`;
        document.getElementById('produk_method').value = 'PUT';
        document.getElementById('produk_kode').value = produk.kode_produk;
        document.getElementById('produk_nama').value = produk.nama_produk;
        document.getElementById('produk_spesifikasi').value = produk.spesifikasi || '';
        document.getElementById('produk_kategori').value = produk.kategori_komoditas;
        document.getElementById('produk_harga').value = produk.harga_satuan;
        document.getElementById('produk_stok').value = produk.stok_gudang;
        document.getElementById('produk_satuan').value = produk.satuan;
        modalProduk.classList.remove('hidden');
        modalProduk.classList.add('flex');
    }

    function closeModalProduk() {
        modalProduk.classList.add('hidden');
        modalProduk.classList.remove('flex');
    }

    // Layanan Modal (Create / Edit)
    const modalLayanan = document.getElementById('modalLayanan');
    function openModalLayanan() {
        document.getElementById('modalLayananTitle').textContent = 'Tambah Katalog Layanan & Jasa';
        document.getElementById('formLayanan').action = @json(route('data-master.layanan.store'));
        document.getElementById('layanan_method').value = 'POST';
        document.getElementById('layanan_kode').value = @json($nextKodeLayanan);
        document.getElementById('layanan_nama').value = '';
        document.getElementById('layanan_deskripsi').value = '';
        document.getElementById('layanan_skema').value = '';
        document.getElementById('layanan_admin').value = '';
        modalLayanan.classList.remove('hidden');
        modalLayanan.classList.add('flex');
    }

    function openEditLayanan(layanan) {
        document.getElementById('modalLayananTitle').textContent = 'Ubah Katalog Layanan & Jasa';
        document.getElementById('formLayanan').action = `{{ url('/data-master/layanan') }}/${layanan.id}`;
        document.getElementById('layanan_method').value = 'PUT';
        document.getElementById('layanan_kode').value = layanan.kode_layanan;
        document.getElementById('layanan_nama').value = layanan.nama_layanan;
        document.getElementById('layanan_deskripsi').value = layanan.deskripsi_tarif || '';
        document.getElementById('layanan_skema').value = layanan.skema_tarif;
        document.getElementById('layanan_admin').value = layanan.biaya_administrasi;
        modalLayanan.classList.remove('hidden');
        modalLayanan.classList.add('flex');
    }

    function closeModalLayanan() {
        modalLayanan.classList.add('hidden');
        modalLayanan.classList.remove('flex');
    }

    // Export Dropdown
    function toggleExportMenu() {
        const menu = document.getElementById('exportDropdown');
        menu.classList.toggle('hidden');
    }

    window.addEventListener('click', function (e) {
        const exportBtn = e.target.closest('button');
        if (!exportBtn || !exportBtn.textContent.includes('Ekspor')) {
            const menu = document.getElementById('exportDropdown');
            if (menu && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
            }
        }
    });

    // View Detail simulation
    function viewCustomerDetail(pelanggan) {
        const statusText = pelanggan.status === 'aktif' ? 'Aktif (Lancar)' : 'Nonaktif / Segel';
        alert(
            `Kartu Profil Riwayat Pelanggan:\n` +
            `ID: ${pelanggan.kode_pelanggan}\n` +
            `No. Meteran: ${pelanggan.no_meteran}\n` +
            `Nama: ${pelanggan.nama_pelanggan}\n` +
            `Golongan: ${pelanggan.golongan_nama} (${pelanggan.tarif_label})\n` +
            `Alamat: ${pelanggan.alamat_domisili}\n` +
            `Status Layanan: ${statusText}`
        );
    }

    function refreshData() {
        const tbody = document.getElementById('pelangganTableBody');
        tbody.classList.add('opacity-40');
        setTimeout(() => {
            tbody.classList.remove('opacity-40');
            window.location.reload();
        }, 250);
    }

    function resetFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('statusFilter').value = 'all';
        document.getElementById('kategoriFilter').value = 'all';
        filterTable();
    }

    // Client-side search and category filtering
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const kategoriFilter = document.getElementById('kategoriFilter');

    function filterTable() {
        const query = searchInput.value.toLowerCase();
        const statusVal = statusFilter.value;
        const kategoriVal = kategoriFilter.value;
        const rows = document.querySelectorAll('#pelangganTableBody tr[data-status]');

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const rowStatus = row.getAttribute('data-status');
            const rowGolongan = row.getAttribute('data-golongan');

            const matchesQuery = text.includes(query);
            const matchesStatus = statusVal === 'all' || rowStatus === statusVal;
            const matchesKategori = kategoriVal === 'all' || rowGolongan === kategoriVal;

            row.style.display = (matchesQuery && matchesStatus && matchesKategori) ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterTable);
    statusFilter.addEventListener('change', filterTable);
    kategoriFilter.addEventListener('change', filterTable);

    // Unit Usaha Selector Context Shift
    document.getElementById('unitUsahaSelect').addEventListener('change', function (e) {
        const selectedVal = e.target.value;
        const url = new URL(window.location.href);
        url.searchParams.set('unit', selectedVal);
        url.searchParams.set('tab', currentTab);
        window.location.href = url.toString();
    });

    // Buka modal edit otomatis saat datang dari tautan "Edit Data" pelanggan.
    (function autoOpenEditFromQuery() {
        const editId = new URL(window.location.href).searchParams.get('edit');
        if (!editId) return;

        const tombol = document.querySelector(`[data-pelanggan-id="${editId}"]`);
        if (tombol) tombol.click();
    })();
</script>
@endpush
