@extends('layouts.app-akun')

@section('title', 'Pelanggan Layanan')

@section('content')
<div class="flex flex-col w-full">
    @if(session('success'))
        <div class="mb-space-md p-3.5 rounded-xl bg-secondary-container text-on-secondary-container font-body-semibold text-body-semibold flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-on-secondary-container hover:opacity-75">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    <!-- Page Header & Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col space-y-1">
            <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant">
                <span>Beranda</span>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span>Layanan Berlangganan</span>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="font-semibold text-primary">Pelanggan Layanan</span>
            </div>
            <div class="flex items-center gap-space-sm pt-1">
                <h1 class="font-headline-lg text-headline-lg text-on-surface">Pelanggan Layanan {{ $unit->nama_unit }}</h1>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-container text-on-secondary-container">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                    {{ $unit->nama_unit }}
                </span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Kelola identitas pelanggan, nomor meteran, kategori tarif, dan status layanan unit usaha.
            </p>
        </div>

        <!-- Top Action CTA -->
        <div class="flex items-center gap-space-sm shrink-0">
            <a href="{{ route('pelanggan-layanan.template-impor', ['unit_id' => $unit->id]) }}" class="h-11 px-4 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold inline-flex items-center gap-2 transition-all shadow-sm">
                <span class="material-symbols-outlined text-[20px]">file_upload</span>
                <span>Unduh Template CSV</span>
            </a>
            <button class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold inline-flex items-center gap-2 transition-all shadow-sm active:scale-[0.98]" id="btnOpenModal" type="button">
                <span class="material-symbols-outlined text-[20px]">person_add</span>
                <span>Tambah Pelanggan Baru</span>
            </button>
        </div>
    </div>

    <!-- Metric Summary Bento Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md mb-space-lg">
        <!-- Card 1: Total Pelanggan -->
        <div class="p-5 rounded-xl bg-surface-container-lowest shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-caption text-caption uppercase tracking-wider text-on-surface-variant font-semibold">Total Pelanggan</span>
                <div class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[20px]">water_damage</span>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline gap-2">
                    <span class="font-metric-lg text-metric-lg text-on-surface">{{ $summary['total_sr'] }}</span>
                    <span class="font-body-semibold text-body-semibold text-on-surface-variant">SR</span>
                </div>
                <div class="mt-2 flex items-center gap-1.5 text-secondary font-label-sm text-label-sm">
                    <span class="material-symbols-outlined text-[16px]">arrow_upward</span>
                    <span>{{ $summary['growth_text'] }}</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Pelanggan Aktif -->
        <div class="p-5 rounded-xl bg-surface-container-lowest shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-caption text-caption uppercase tracking-wider text-on-surface-variant font-semibold">Pelanggan Aktif</span>
                <div class="w-8 h-8 rounded-lg bg-secondary-container flex items-center justify-center text-on-secondary-container">
                    <span class="material-symbols-outlined text-[20px]">verified</span>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline gap-2">
                    <span class="font-metric-lg text-metric-lg text-on-surface">{{ $summary['aktif_sr'] }}</span>
                    <span class="font-caption text-caption text-on-surface-variant">/ {{ $summary['total_sr'] }} SR</span>
                </div>
                <div class="mt-2 flex items-center justify-between text-on-surface-variant font-label-sm text-label-sm">
                    <span>Rasio Siap Catat</span>
                    <span class="font-semibold text-primary">{{ $summary['rasio_aktif'] }}</span>
                </div>
                <div class="w-full bg-surface-container rounded-full h-1.5 mt-1.5 overflow-hidden">
                    <div class="bg-primary h-1.5 rounded-full" style="width: {{ $summary['rasio_aktif'] === '0%' ? 0 : (float) str_replace(',', '.', rtrim($summary['rasio_aktif'], '%')) }}%;"></div>
                </div>
            </div>
        </div>

        <!-- Card 3: Pelanggan Ditangguhkan / Segel -->
        <div class="p-5 rounded-xl bg-surface-container-lowest shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-caption text-caption uppercase tracking-wider text-on-surface-variant font-semibold">Tergembok / Segel</span>
                <div class="w-8 h-8 rounded-lg bg-error-container/30 flex items-center justify-center text-error">
                    <span class="material-symbols-outlined text-[20px]">lock_reset</span>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline gap-2">
                    <span class="font-metric-lg text-metric-lg text-error">{{ $summary['segel_sr'] }}</span>
                    <span class="font-body-semibold text-body-semibold text-on-surface-variant">SR</span>
                </div>
                <div class="mt-2 flex items-center gap-1.5 text-on-surface-variant font-label-sm text-label-sm">
                    <span class="material-symbols-outlined text-[16px] text-error">warning</span>
                    <span>Tunggakan &gt;3 bln / perbaikan</span>
                </div>
            </div>
        </div>

        <!-- Card 4: Total Pemakaian Bulan Lalu -->
        <div class="p-5 rounded-xl bg-surface-container-lowest shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-caption text-caption uppercase tracking-wider text-on-surface-variant font-semibold">Pemakaian Lalu</span>
                <div class="w-8 h-8 rounded-lg bg-primary-fixed flex items-center justify-center text-on-primary-fixed">
                    <span class="material-symbols-outlined text-[20px]">opacity</span>
                </div>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline gap-2">
                    <span class="font-metric-lg text-metric-lg text-on-surface">{{ $summary['pemakaian_lalu'] }}</span>
                    <span class="font-body-semibold text-body-semibold text-on-surface-variant">mÂ³</span>
                </div>
                <div class="mt-2 flex items-center justify-between text-on-surface-variant font-label-sm text-label-sm">
                    <span>Rerata per SR</span>
                    <span class="font-semibold text-primary">{{ $summary['rerata_sr'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <form method="GET" action="{{ route('pelanggan-layanan.index') }}" id="filterPelangganForm" class="p-4 rounded-xl bg-surface-container-lowest shadow-sm mb-space-md">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-space-sm items-center">
            <!-- Search -->
            <div class="md:col-span-5 relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[20px]">search</span>
                <input name="q" value="{{ $searchQuery }}" class="w-full h-11 pl-10 pr-4 bg-surface-container-low text-on-surface placeholder:text-outline font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm" id="tableSearch" placeholder="Cari no. meteran (MTR-...), nama pelanggan, atau NIK..." type="text"/>
            </div>

            <!-- Filter Kategori -->
            <div class="md:col-span-3">
                <select name="kategori" onchange="document.getElementById('filterPelangganForm').submit()" class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none shadow-sm cursor-pointer">
                    <option value="" {{ $selectedKategori === '' ? 'selected' : '' }}>Semua Kategori Tarif</option>
                    @foreach($kategoriOptions as $kode => $option)
                        <option value="{{ $kode }}" {{ $selectedKategori === $kode ? 'selected' : '' }}>{{ $option['label'] }} â€” {{ $option['tarif'] }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Wilayah Dusun -->
            <div class="md:col-span-2">
                <select name="dusun" onchange="document.getElementById('filterPelangganForm').submit()" class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none shadow-sm cursor-pointer">
                    <option value="" {{ $selectedDusun === '' ? 'selected' : '' }}>Semua Dusun</option>
                    @foreach($dusunOptions as $kode => $option)
                        <option value="{{ $kode }}" {{ $selectedDusun === $kode ? 'selected' : '' }}>{{ $option['nama'] }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Status -->
            <div class="md:col-span-2">
                <select name="status" onchange="document.getElementById('filterPelangganForm').submit()" class="w-full h-11 px-3 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none shadow-sm cursor-pointer">
                    <option value="" {{ $selectedStatus === '' ? 'selected' : '' }}>Semua Status</option>
                    <option value="aktif" {{ $selectedStatus === 'aktif' ? 'selected' : '' }}>Aktif Saja</option>
                    <option value="segel" {{ $selectedStatus === 'segel' ? 'selected' : '' }}>Nonaktif (Segel)</option>
                </select>
            </div>
        </div>
    </form>

    <!-- Data Table Container -->
    <div class="rounded-xl bg-surface-container-lowest shadow-sm overflow-hidden mb-space-lg">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface-variant font-label-md text-label-md uppercase tracking-wider">
                        <th class="py-3.5 px-4 font-semibold text-center w-12">No</th>
                        <th class="py-3.5 px-4 font-semibold">No. Pelanggan &amp; Meter</th>
                        <th class="py-3.5 px-4 font-semibold">Nama Pelanggan &amp; Kontak</th>
                        <th class="py-3.5 px-4 font-semibold">Kategori &amp; Tarif</th>
                        <th class="py-3.5 px-4 font-semibold">Alamat Sambungan</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Meter Akhir</th>
                        <th class="py-3.5 px-4 font-semibold text-center">Status</th>
                        <th class="py-3.5 px-4 font-semibold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container font-body-md text-body-md text-on-surface">
                    @forelse($customers as $index => $row)
                        <tr class="hover:bg-surface-container-low/70 transition-colors {{ $row['is_sealed'] ? 'bg-surface-container-low/30' : '' }}">
                            <td class="py-4 px-4 text-center font-caption text-caption text-on-surface-variant">{{ $displayFrom + $index }}</td>
                            <td class="py-4 px-4">
                                <div class="flex flex-col">
                                    <span class="font-body-semibold text-body-semibold {{ $row['is_sealed'] ? 'text-on-surface' : 'text-primary' }}">{{ $row['no_pelanggan'] }}</span>
                                    <span class="font-caption text-caption {{ $row['is_sealed'] ? 'text-error' : 'text-on-surface-variant' }} font-mono">{{ $row['no_meter'] }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex flex-col">
                                    <span class="font-body-semibold text-body-semibold">{{ $row['nama'] }}</span>
                                    <div class="flex items-center gap-1 text-on-surface-variant font-caption text-caption">
                                        <span class="material-symbols-outlined text-[14px] {{ $row['kontak_icon_class'] }}">{{ $row['kontak_icon'] }}</span>
                                        <span>{{ $row['kontak'] }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex flex-col">
                                    <span class="font-body-semibold text-body-semibold">{{ $row['kategori_label'] }}</span>
                                    <span class="font-caption text-caption {{ $row['tarif_free'] ? 'text-secondary font-medium' : 'text-on-surface-variant' }}">{{ $row['tarif_label'] }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <span class="block text-on-surface">{{ $row['rt_rw'] }}</span>
                                <span class="font-caption text-caption text-on-surface-variant">{{ $row['dusun_nama'] }}</span>
                            </td>
                            <td class="py-4 px-4 text-right">
                                <span class="font-body-semibold text-body-semibold font-mono {{ $row['is_sealed'] ? 'text-outline' : '' }}">{{ $row['meter_akhir'] }}</span>
                                <span class="block font-caption text-caption {{ $row['meter_status_class'] }}">{{ $row['meter_status'] }}</span>
                            </td>
                            <td class="py-4 px-4 text-center">
                                @if($row['is_sealed'])
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-surface-container-highest text-on-surface-variant font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-outline"></span>
                                        {{ $row['status_label'] }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-label-sm text-label-sm bg-secondary-container text-on-secondary-container font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                                        {{ $row['status_label'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-center">
                                <div class="inline-flex items-center gap-1">
                                    @if($row['is_sealed'])
                                        <button onclick="alert('Permintaan pembukaan segel meter {{ $row['no_meter'] }} ({{ $row['nama'] }}) dicatat untuk verifikasi lapangan.')" class="w-8 h-8 rounded-lg text-secondary hover:bg-surface-container flex items-center justify-center transition-colors" title="Buka Segel Meter" type="button">
                                            <span class="material-symbols-outlined text-[18px]">lock_open</span>
                                        </button>
                                    @else
                                        <a href="{{ route('catat-meter-tagihan', ['unit_id' => $unit->id, 'customer_id' => $row['id']]) }}" class="w-8 h-8 rounded-lg text-primary hover:bg-surface-container flex items-center justify-center transition-colors" title="Catat Meteran Manual">
                                            <span class="material-symbols-outlined text-[18px]">speed</span>
                                        </a>
                                    @endif
                                    @if(!$row['is_sealed'])
                                    <a href="{{ route('data-master.index', ['unit' => 'pam', 'tab' => 'pelanggan', 'edit' => $row['id']]) }}" class="w-8 h-8 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface flex items-center justify-center transition-colors" title="Edit Data">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </a>
                                    @endif
                                    <button onclick="openCustomerDetail(this)"
                                            class="w-8 h-8 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface flex items-center justify-center transition-colors"
                                            title="Rincian Sambungan"
                                            type="button"
                                            data-kode="{{ $row['no_pelanggan'] }}"
                                            data-nama="{{ $row['nama'] }}"
                                            data-meter="{{ $row['no_meter'] }}"
                                            data-meter-akhir="{{ $row['meter_akhir'] }}"
                                            data-kategori="{{ $row['kategori_label'] }}"
                                            data-tarif="{{ $row['tarif_label'] }}"
                                            data-kontak="{{ $row['kontak'] }}"
                                            data-alamat="{{ $row['rt_rw'] }}, {{ $row['dusun_nama'] }}"
                                            data-status="{{ $row['status_label'] }}">
                                        <span class="material-symbols-outlined text-[18px]">more_vert</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 px-4 text-center text-on-surface-variant">
                                Tidak ada data pelanggan yang cocok dengan kriteria filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Pagination & Record Info -->
        <div class="px-5 py-4 bg-surface-container-low flex flex-col sm:flex-row sm:items-center sm:justify-between gap-space-sm text-on-surface-variant font-caption text-caption">
            <div>
                Menampilkan <span class="font-semibold text-on-surface">{{ $displayFrom }} - {{ $displayTo }}</span> dari <span class="font-semibold text-on-surface">{{ $totalFiltered }}</span> sambungan terdaftar
            </div>
            <div class="flex items-center gap-1">
                <a href="{{ request()->fullUrlWithQuery(['page' => max(1, $currentPage - 1)]) }}" class="w-8 h-8 rounded-lg bg-surface-container-lowest text-on-surface-variant hover:text-on-surface flex items-center justify-center shadow-sm {{ $currentPage <= 1 ? 'opacity-40 pointer-events-none' : '' }}">
                    <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                </a>
                @foreach(range(1, $lastPage) as $p)
                    <a href="{{ request()->fullUrlWithQuery(['page' => $p]) }}" class="w-8 h-8 rounded-lg {{ $currentPage === $p ? 'bg-primary text-on-primary font-semibold' : 'bg-surface-container-lowest text-on-surface hover:bg-surface-container' }} flex items-center justify-center shadow-sm">
                        {{ $p }}
                    </a>
                @endforeach
                <a href="{{ request()->fullUrlWithQuery(['page' => min($lastPage, $currentPage + 1)]) }}" class="w-8 h-8 rounded-lg bg-surface-container-lowest text-on-surface-variant hover:text-on-surface flex items-center justify-center shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Bottom Panel: System Rules, Compliance & Operational Notes -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-space-md mb-space-lg">
        <div class="lg:col-span-2 p-5 rounded-xl bg-surface-container-lowest shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-space-sm mb-3">
                    <div class="w-7 h-7 rounded-md bg-secondary-container text-on-secondary-container flex items-center justify-center">
                        <span class="material-symbols-outlined text-[18px]">policy</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Tata Kelola &amp; Kepatuhan Pelanggan {{ $unit->nama_unit }}</h3>
                </div>
                <div class="space-y-2.5 font-body-md text-body-md text-on-surface-variant">
                    <div class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-secondary text-[18px] shrink-0 mt-0.5">verified_user</span>
                        <p>
                            <strong class="text-on-surface font-semibold">Integritas Unit Usaha Terikat:</strong> Seluruh data pelanggan dan meteran terikat ke {{ $unit->nama_unit }}. Entitas data terisolasi otomatis dari unit BUMDes lain.
                        </p>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-secondary text-[18px] shrink-0 mt-0.5">archive</span>
                        <p>
                            <strong class="text-on-surface font-semibold">Kebijakan Arsip Permanen:</strong> Sambungan rumah yang diputus atau disegel tidak pernah dihapus. Catatan meteran dan rekonsiliasi kas masa lalu tetap terikat pada riwayat audit desa.
                        </p>
                    </div>
                </div>
            </div>
            <div class="pt-4 mt-4 bg-surface-container-low rounded-lg p-3 flex items-center justify-between">
                <span class="font-caption text-caption text-on-surface-variant">Data pelanggan {{ $unit->nama_unit }} tersimpan aman</span>
                <span class="font-label-sm text-label-sm font-semibold text-primary">SOP Perdes No. 04/2021</span>
            </div>
        </div>

        <!-- Quick Operational Alert -->
        <div class="p-5 rounded-xl bg-surface-container shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 text-primary mb-2">
                    <span class="material-symbols-outlined text-[20px]">event_repeat</span>
                    <span class="font-headline-sm text-headline-sm">Siklus Catat Meter</span>
                </div>
                <p class="font-body-md text-body-md text-on-surface-variant">
                    Pencatatan meter mengikuti konfigurasi template layanan unit. Saat ini {{ $summary['segel_sr'] }} pelanggan berstatus segel dan perlu verifikasi lapangan.
                </p>
            </div>
            <div class="mt-4 pt-3 flex items-center justify-between">
                <span class="font-caption text-caption text-on-surface-variant">Petugas Lapangan: 3 Orang</span>
                <a href="{{ route('template-layanan', ['unit_id' => $unit->id]) }}" class="font-label-md text-label-md text-primary font-semibold hover:underline flex items-center gap-1">
                    <span>Lihat Jadwal</span>
                    <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Side Drawer / Modal: Tambah Pelanggan Baru -->
    <div class="fixed inset-0 bg-primary/40 backdrop-blur-sm z-50 flex items-center justify-end opacity-0 pointer-events-none transition-opacity duration-300" id="modalBackdrop">
        <form id="formTambahPelanggan" method="POST" action="{{ route('pelanggan-layanan.store') }}" class="w-full max-w-xl h-full bg-surface-container-lowest shadow-2xl flex flex-col justify-between transform translate-x-full transition-transform duration-300 ease-in-out" id="modalDrawer">
            @csrf
            <input type="hidden" name="unit_id" value="{{ $unit->id }}"/>
            <!-- Drawer Header -->
            <div class="px-space-lg py-5 bg-surface-container-low flex items-center justify-between">
                <div class="flex flex-col">
                    <h2 class="font-headline-md text-headline-md text-on-surface">Pendaftaran Pelanggan Baru</h2>
                    <span class="font-caption text-caption text-on-surface-variant">Unit Usaha: {{ $unit->nama_unit }}</span>
                </div>
                <button class="w-9 h-9 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-on-surface flex items-center justify-center transition-colors" id="btnCloseModal" type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Drawer Body (Form) -->
            <div class="p-space-lg overflow-y-auto space-y-4 flex-1">
                <!-- Kode Pelanggan & Nomor Seri Meter -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">No. Pelanggan (Otomatis)</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[18px]">badge</span>
                            <input name="no_pelanggan" class="w-full h-11 pl-10 pr-3 bg-surface-container-low text-primary font-body-semibold text-body-semibold rounded-lg shadow-sm cursor-not-allowed" readonly type="text" value="{{ $nextCustomerCode }}"/>
                        </div>
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">No. Seri Meter Air *</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[18px]">pin</span>
                            <input name="no_meter" class="w-full h-11 pl-10 pr-3 bg-surface text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm" placeholder="e.g. MTR-2026-0001" required type="text"/>
                        </div>
                    </div>
                </div>

                <!-- Nama Pelanggan -->
                <div>
                    <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">Nama Lengkap Kepala Keluarga / Pengelola *</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[18px]">person</span>
                        <input name="nama" class="w-full h-11 pl-10 pr-3 bg-surface text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm" placeholder="Masukkan nama terang sesuai KTP" required type="text"/>
                    </div>
                </div>

                <!-- NIK & WhatsApp -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">NIK (Nomor Induk Kependudukan)</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[18px]">fingerprint</span>
                            <input name="nik" class="w-full h-11 pl-10 pr-3 bg-surface text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm" maxlength="16" placeholder="16 digit NIK warga" type="text"/>
                        </div>
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">No. WhatsApp (Kirim Invoice) *</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-secondary text-[18px]">phone_iphone</span>
                            <input name="kontak" class="w-full h-11 pl-10 pr-3 bg-surface text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm" placeholder="08xxxxxxxxxx" required type="tel"/>
                        </div>
                    </div>
                </div>

                <!-- Kategori & Tarif Layanan -->
                <div>
                    <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">Kategori Pelanggan &amp; Struktur Tarif *</label>
                    <select name="kategori" class="w-full h-11 px-3 bg-surface text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm cursor-pointer">
                        @foreach($kategoriOptions as $kode => $option)
                            <option value="{{ $kode }}">{{ $option['label'] }} â€” {{ $option['tarif'] }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Wilayah Dusun & RT/RW -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">Wilayah Dusun *</label>
                        <select name="dusun" class="w-full h-11 px-3 bg-surface text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm cursor-pointer">
                            @foreach($dusunOptions as $kode => $option)
                                <option value="{{ $kode }}">{{ $option['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">RT / RW *</label>
                        <input name="rt_rw" class="w-full h-11 px-3 bg-surface text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm" placeholder="e.g. RT 02 / RW 01" required type="text"/>
                    </div>
                </div>

                <!-- Alamat Lengkap Sambungan -->
                <div>
                    <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">Detail Alamat Sambungan Rumah</label>
                    <textarea name="alamat" class="w-full p-3 bg-surface text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:bg-surface-container-lowest shadow-sm resize-none" placeholder="Nama jalan, nomor rumah, atau patokan lokasi instalasi meteran..." rows="2"></textarea>
                </div>

                <!-- Status Awal -->
                <div class="p-3.5 bg-surface-container-low rounded-lg flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-secondary text-[22px]">check_circle</span>
                        <div class="flex flex-col">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Status Sambungan: Aktif Langsung</span>
                            <span class="font-caption text-caption text-on-surface-variant">Siap masuk ke siklus pencatatan meteran periode berikutnya</span>
                        </div>
                    </div>
                    <span class="w-3 h-3 rounded-full bg-secondary"></span>
                </div>
            </div>

            <!-- Drawer Footer Action -->
            <div class="px-space-lg py-4 bg-surface-container-low flex items-center justify-end gap-space-sm">
                <button class="h-11 px-5 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface font-body-semibold text-body-semibold transition-colors shadow-sm" id="btnCancelModal" type="button">
                    Batal
                </button>
                <button class="h-11 px-6 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold inline-flex items-center gap-2 shadow-sm transition-all active:scale-[0.98]" id="btnSaveCustomer" type="submit">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>Simpan Data Pelanggan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Modal: Rincian Sambungan Pelanggan -->
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-primary/40 backdrop-blur-sm p-4" id="modalDetailPelanggan">
        <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-space-lg py-4 bg-surface-container-low flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[22px]">water_drop</span>
                    <div>
                        <h3 class="font-title-md text-title-md text-primary font-bold">Rincian Sambungan</h3>
                        <p class="font-caption text-caption text-on-surface-variant" id="detailSubtitle">-</p>
                    </div>
                </div>
                <button class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container transition-colors" onclick="closeCustomerDetail()" type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <div class="p-space-lg space-y-3">
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-body-md font-body-md">
                    <div class="sm:col-span-3">
                        <dt class="font-caption text-caption text-on-surface-variant">Nama Pelanggan</dt>
                        <dd class="font-body-semibold text-body-semibold text-on-surface" id="detailNama">-</dd>
                    </div>
                    <div>
                        <dt class="font-caption text-caption text-on-surface-variant">No. Pelanggan</dt>
                        <dd class="font-mono text-on-surface" id="detailKode">-</dd>
                    </div>
                    <div>
                        <dt class="font-caption text-caption text-on-surface-variant">No. Meteran</dt>
                        <dd class="font-mono text-on-surface" id="detailMeter">-</dd>
                    </div>
                    <div>
                        <dt class="font-caption text-caption text-on-surface-variant">Status</dt>
                        <dd class="font-body-semibold text-on-surface" id="detailStatus">-</dd>
                    </div>
                    <div>
                        <dt class="font-caption text-caption text-on-surface-variant">Golongan</dt>
                        <dd class="text-on-surface" id="detailKategori">-</dd>
                    </div>
                    <div>
                        <dt class="font-caption text-caption text-on-surface-variant">Tarif</dt>
                        <dd class="text-on-surface" id="detailTarif">-</dd>
                    </div>
                    <div>
                        <dt class="font-caption text-caption text-on-surface-variant">Meter Akhir</dt>
                        <dd class="text-on-surface" id="detailMeterAkhir">-</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="font-caption text-caption text-on-surface-variant">Kontak</dt>
                        <dd class="text-on-surface" id="detailKontak">-</dd>
                    </div>
                    <div class="sm:col-span-3">
                        <dt class="font-caption text-caption text-on-surface-variant">Alamat Sambungan</dt>
                        <dd class="text-on-surface" id="detailAlamat">-</dd>
                    </div>
                </dl>
            </div>

            <div class="px-space-lg py-4 bg-surface-container-low flex items-center justify-end">
                <button class="h-11 px-6 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold transition-colors" onclick="closeCustomerDetail()" type="button">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function() {
        const btnOpen = document.getElementById('btnOpenModal');
        const btnClose = document.getElementById('btnCloseModal');
        const btnCancel = document.getElementById('btnCancelModal');
        const backdrop = document.getElementById('modalBackdrop');
        const drawer = document.getElementById('formTambahPelanggan');

        function openModal() {
            if (!backdrop || !drawer) return;
            backdrop.classList.remove('opacity-0', 'pointer-events-none');
            backdrop.classList.add('opacity-100');
            drawer.classList.remove('translate-x-full');
        }

        function closeModal() {
            if (!backdrop || !drawer) return;
            backdrop.classList.add('opacity-0', 'pointer-events-none');
            backdrop.classList.remove('opacity-100');
            drawer.classList.add('translate-x-full');
        }

        if (btnOpen) btnOpen.addEventListener('click', openModal);
        if (btnClose) btnClose.addEventListener('click', closeModal);
        if (btnCancel) btnCancel.addEventListener('click', closeModal);

        if (backdrop) {
            backdrop.addEventListener('click', function(e) {
                if (e.target === backdrop) closeModal();
            });
        }
    })();

    function openCustomerDetail(button) {
        const data = button.dataset;
        const modal = document.getElementById('modalDetailPelanggan');
        if (!modal) return;

        document.getElementById('detailSubtitle').textContent = `${data.kode || '-'} • ${data.nama || '-'}`;
        document.getElementById('detailNama').textContent = data.nama || '-';
        document.getElementById('detailKode').textContent = data.kode || '-';
        document.getElementById('detailMeter').textContent = data.meter || '-';
        document.getElementById('detailStatus').textContent = data.status || '-';
        document.getElementById('detailKategori').textContent = data.kategori || '-';
        document.getElementById('detailTarif').textContent = data.tarif || '-';
        document.getElementById('detailMeterAkhir').textContent = data.meterAkhir || '-';
        document.getElementById('detailKontak').textContent = data.kontak || '-';
        document.getElementById('detailAlamat').textContent = data.alamat || '-';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeCustomerDetail() {
        const modal = document.getElementById('modalDetailPelanggan');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('modalDetailPelanggan')?.addEventListener('click', function(event) {
        if (event.target === this) closeCustomerDetail();
    });
</script>
@endpush

