@extends('layouts.app-akun')

@section('title', 'Ekspor Laporan Keuangan & Operasional')

@section('content')
<div class="flex flex-col w-full space-y-space-lg">
    <!-- Top Context Header & Security Banner -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-space-md">
        <div class="flex flex-col space-y-space-xs">
            <div class="flex items-center gap-space-xs text-on-surface-variant font-caption text-caption">
                <a href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}" class="hover:text-primary transition-colors">Beranda</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('laporan-laba-rugi') }}" class="hover:text-primary transition-colors">Laporan Keuangan</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-primary font-body-semibold text-body-semibold">Ekspor Laporan</span>
            </div>
            <h1 class="font-display-lg text-display-lg text-primary">Ekspor Laporan Keuangan &amp; Operasional</h1>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Unduh salinan resmi laporan akuntansi BUMDes berstandar SAK-ETAP dan regulasi Permendesa No. 3/2021 untuk bahan pertanggungjawaban Musyawarah Desa (Musdes). Seluruh angka ditarik langsung dari basis data transaksi, tagihan, dan jurnal.
            </p>
        </div>

        <div class="flex items-center gap-space-sm bg-surface-container px-space-md py-space-sm rounded-xl self-start lg:self-center shadow-sm">
            <div class="w-8 h-8 rounded-lg bg-primary-container flex items-center justify-center text-on-primary">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
            </div>
            <div class="flex flex-col">
                <span class="font-label-sm text-label-sm text-primary font-bold uppercase tracking-wider">Status Akses Terautentikasi</span>
                <span class="font-caption text-caption text-on-surface-variant">Otoritas: Pengelola BUMDes</span>
            </div>
        </div>
    </div>

    <!-- Main 2-Column Responsive Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop items-start">
        <!-- Left Column: Export Configuration & Form Parameters (7 Cols) -->
        <div class="lg:col-span-7 flex flex-col space-y-space-lg">
            <!-- Section 1: Choose Report Type -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-space-sm">
                        <span class="w-7 h-7 rounded-lg bg-surface-container flex items-center justify-center text-primary font-bold text-caption">1</span>
                        <div>
                            <h2 class="font-headline-sm text-headline-sm text-primary">Jenis Dokumen Laporan</h2>
                            <p class="font-caption text-caption text-on-surface-variant">Pilih format pembukuan yang akan di-generate oleh sistem</p>
                        </div>
                    </div>
                    <span class="bg-secondary-container text-on-secondary-container px-2.5 py-1 rounded-full font-label-sm text-label-sm">{{ count($reportOptions) }} Format Tersedia</span>
                </div>

                <div class="grid grid-cols-1 gap-space-sm" id="reportOptionsGroup">
                    @foreach($reportOptions as $key => $option)
                        <label class="report-option-card cursor-pointer group flex items-start p-space-md rounded-xl {{ $key === $selectedReport ? 'bg-surface-container-low' : 'bg-surface-container-lowest hover:bg-surface-container-low' }} transition-all">
                            <input
                                {{ $key === $selectedReport ? 'checked' : '' }}
                                class="mt-1 w-4 h-4 text-primary focus:ring-primary accent-primary"
                                name="report_type"
                                onchange="updatePreview('{{ $key }}')"
                                type="radio"
                                value="{{ $key }}"
                            />
                            <div class="ml-space-md flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="report-option-title font-title-md text-title-md {{ $key === $selectedReport ? 'text-primary' : 'text-on-surface' }} group-hover:text-primary transition-colors">
                                        {{ $option['title'] }}
                                    </span>
                                    <span class="font-caption text-caption {{ $option['badge_class'] }} px-2 py-0.5 rounded-full font-semibold">
                                        {{ $option['badge'] }}
                                    </span>
                                </div>
                                <p class="font-caption text-caption text-on-surface-variant mt-0.5">{{ $option['description'] }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Section 2: Parameters & Filter Options -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
                <div class="flex items-center gap-space-sm">
                    <span class="w-7 h-7 rounded-lg bg-surface-container flex items-center justify-center text-primary font-bold text-caption">2</span>
                    <div>
                        <h2 class="font-headline-sm text-headline-sm text-primary">Parameter &amp; Batasan Cetak</h2>
                        <p class="font-caption text-caption text-on-surface-variant">Tentukan entitas BUMDes, unit usaha, dan periode pembukuan</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                    <!-- Nama BUMDes (Read-only verified field) -->
                    <div class="flex flex-col space-y-space-xs">
                        <label class="font-label-md text-label-md text-on-surface font-semibold flex items-center gap-1">
                            <span>Lembaga Penerbit</span>
                            <span class="material-symbols-outlined text-[14px] text-secondary">verified</span>
                        </label>
                        <div class="h-[46px] px-space-md bg-surface-container-low rounded-lg flex items-center justify-between gap-space-sm" title="{{ $lembaga['nama'] }} — {{ $lembaga['lokasi'] }}">
                            <span class="font-body-semibold text-body-semibold text-primary truncate">{{ $lembaga['nama'] }}</span>
                            <span class="font-caption text-caption text-on-surface-variant shrink-0">{{ $lembaga['lokasi'] }}</span>
                        </div>
                    </div>

                    <!-- Unit Usaha Dropdown -->
                    <div class="flex flex-col space-y-space-xs">
                        <label class="font-label-md text-label-md text-on-surface font-semibold" for="selectUnitUsaha">Cakupan Unit Usaha</label>
                        <select class="h-[46px] px-space-md bg-surface-container-lowest rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary" id="selectUnitUsaha" data-filter-select onchange="refreshPreview()">
                            @foreach($unitOptions as $value => $label)
                                <option value="{{ $value }}" {{ (string) $value === (string) $selectedUnit ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Periode Laporan -->
                    <div class="flex flex-col space-y-space-xs">
                        <label class="font-label-md text-label-md text-on-surface font-semibold" for="selectPeriode">Periode Laporan</label>
                        <select class="h-[46px] px-space-md bg-surface-container-lowest rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary" id="selectPeriode" data-filter-select onchange="refreshPreview()">
                            @foreach($periodeOptions as $value => $label)
                                <option value="{{ $value }}" {{ (string) $value === (string) $selectedPeriod ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Basis Akuntansi -->
                    <div class="flex flex-col space-y-space-xs">
                        <label class="font-label-md text-label-md text-on-surface font-semibold">Standar Regulasi / Akuntansi</label>
                        <div class="h-[46px] px-space-md bg-surface-container-low rounded-lg flex items-center justify-between">
                            <span class="font-body-md text-body-md text-on-surface">{{ $lembaga['standar'] }}</span>
                            <span class="font-caption text-caption bg-surface-container text-on-surface-variant px-2 py-0.5 rounded font-semibold">{{ $lembaga['basis'] }}</span>
                        </div>
                    </div>
                </div>

                <!-- Tanda Tangan & Pengesahan Checkbox Options -->
                <div class="pt-space-sm space-y-space-sm">
                    <label class="font-label-md text-label-md text-on-surface font-semibold block">Opsi Validasi &amp; Pengesahan Musdes</label>
                    <div class="p-space-md rounded-xl bg-surface-container-low space-y-space-sm">
                        <label class="flex items-center gap-space-sm cursor-pointer select-none">
                            <input checked class="w-4 h-4 rounded text-primary focus:ring-primary accent-primary" id="checkLegalSign" onchange="toggleSignatories(this.checked)" type="checkbox"/>
                            <div class="flex flex-col">
                                <span class="font-body-semibold text-body-semibold text-primary">Sertakan Lembar Pengesahan &amp; Tanda Tangan Resmi Tripartit</span>
                                <span class="font-caption text-caption text-on-surface-variant">Memuat kolom tanda tangan Pengelola BUMDes, Direktur Utama, dan Kepala Desa pada dokumen cetak.</span>
                            </div>
                        </label>

                        <label class="flex items-center gap-space-sm cursor-pointer select-none">
                            <input checked id="checkCryptoHash" class="w-4 h-4 rounded text-primary focus:ring-primary accent-primary" onchange="toggleHash(this.checked)" type="checkbox"/>
                            <div class="flex flex-col">
                                <span class="font-body-semibold text-body-semibold text-on-surface">Sertakan Kode Hash Kriptografi Dokumen</span>
                                <span class="font-caption text-caption text-on-surface-variant">Mencegah pemalsuan angka laporan dan memastikan keabsahan saat sidang LPJ di hadapan BPD.</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Section 3: Format Selection (Big Interactive Cards) -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
                <div class="flex items-center gap-space-sm">
                    <span class="w-7 h-7 rounded-lg bg-surface-container flex items-center justify-center text-primary font-bold text-caption">3</span>
                    <div>
                        <h2 class="font-headline-sm text-headline-sm text-primary">Pilihan Format Berkas Unduhan</h2>
                        <p class="font-caption text-caption text-on-surface-variant">Pilih format sesuai kebutuhan pengolahan data atau cetak arsip</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
                    <!-- Excel Card -->
                    <div class="cursor-pointer relative p-space-lg rounded-xl transition-all duration-200 bg-surface-container-low hover:bg-surface-container shadow-sm flex flex-col justify-between h-full" id="cardExcel" onclick="selectFormat('xlsx')">
                        <div>
                            <div class="flex items-center justify-between mb-space-sm">
                                <div class="w-12 h-12 rounded-xl bg-secondary text-on-secondary flex items-center justify-center shadow-sm">
                                    <span class="material-symbols-outlined text-[28px]">table_view</span>
                                </div>
                                <span class="bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm px-2.5 py-1 rounded-full font-bold">.CSV</span>
                            </div>
                            <h3 class="font-headline-sm text-headline-sm text-primary mb-1">Microsoft Excel (CSV)</h3>
                            <p class="font-caption text-caption text-on-surface-variant">
                                Format tabel terstruktur (CSV UTF-8 kompatibel Excel) siap diolah tim auditor internal atau inspektorat daerah.
                            </p>
                        </div>
                        <div class="mt-space-md pt-space-sm flex items-center justify-between">
                            <span class="font-caption text-caption text-secondary font-semibold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">calculate</span>
                                Siap Diolah
                            </span>
                            <span class="hidden text-primary font-body-semibold text-body-semibold flex items-center gap-1" id="badgeExcelSelected">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                Terpilih
                            </span>
                        </div>
                    </div>

                    <!-- PDF Card (Selected Active State by Default) -->
                    <div class="cursor-pointer relative p-space-lg rounded-xl transition-all duration-200 bg-surface-container shadow-sm flex flex-col justify-between h-full" id="cardPdf" onclick="selectFormat('pdf')">
                        <div>
                            <div class="flex items-center justify-between mb-space-sm">
                                <div class="w-12 h-12 rounded-xl bg-primary text-on-primary flex items-center justify-center shadow-sm">
                                    <span class="material-symbols-outlined text-[28px]">picture_as_pdf</span>
                                </div>
                                <span class="bg-primary-container text-on-primary font-label-sm text-label-sm px-2.5 py-1 rounded-full font-bold">.PDF</span>
                            </div>
                            <h3 class="font-headline-sm text-headline-sm text-primary mb-1">Adobe PDF Resmi</h3>
                            <p class="font-caption text-caption text-on-surface-variant">
                                Format siap cetak standar A4 dengan kop resmi desa, kode keabsahan, dan lembar tanda tangan 3 pimpinan.
                            </p>
                        </div>
                        <div class="mt-space-md pt-space-sm flex items-center justify-between">
                            <span class="font-caption text-caption text-primary font-semibold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">verified</span>
                                Siap Cetak A4
                            </span>
                            <span class="text-primary font-body-semibold text-body-semibold flex items-center gap-1" id="badgePdfSelected">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                Terpilih
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Document Live Preview & Export Action Panel (5 Cols) -->
        <div class="lg:col-span-5 flex flex-col space-y-space-lg sticky top-[92px]">
            <!-- Metadata Summary Card -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
                <div class="flex items-center justify-between">
                    <span class="font-title-md text-title-md text-primary font-bold">Metadata File Dokumen</span>
                    <span class="font-label-sm text-label-sm bg-surface-container text-primary px-2 py-0.5 rounded-full font-medium">Validasi 100% Identik</span>
                </div>

                <div class="space-y-space-sm bg-surface-container-low p-space-md rounded-xl">
                    <div class="flex flex-col">
                        <span class="font-caption text-caption text-on-surface-variant">Nama Berkas Otomatis</span>
                        <span class="font-body-semibold text-body-semibold text-primary font-mono text-[13px] break-all" id="metaFilename">
                            {{ $preview['meta']['filename_pdf'] }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-space-sm pt-space-xs">
                        <div>
                            <span class="font-caption text-caption text-on-surface-variant">Jumlah Baris:</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface block" id="metaRowCount">{{ $preview['meta']['row_count'] }} baris</span>
                        </div>
                        <div>
                            <span class="font-caption text-caption text-on-surface-variant">Sifat Dokumen:</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface block text-primary">Audited Read-Only</span>
                        </div>
                        <div>
                            <span class="font-caption text-caption text-on-surface-variant">Waktu Generate:</span>
                            <span class="font-body-semibold text-body-semibold text-on-surface block" id="metaGeneratedAt">{{ $preview['meta']['generated_at'] }}</span>
                        </div>
                        <div>
                            <span class="font-caption text-caption text-on-surface-variant">Sandi Hash Kripto:</span>
                            <span class="font-caption text-caption font-mono text-secondary font-bold truncate block" id="metaHash">SHA-256: {{ $preview['meta']['hash'] }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Document Live Preview Container (Simulating Paper Sheet) -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-sm flex flex-col items-center">
                <div class="w-full flex items-center justify-between pb-space-xs">
                    <span class="font-title-md text-title-md text-primary font-semibold flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">preview</span>
                        Pratinjau Lembar Pertama (Halaman 1)
                    </span>
                    <span class="font-caption text-caption text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">Skala 60%</span>
                </div>

                <!-- Simulated Paper Sheet A4 Ratio -->
                <div class="w-full bg-white rounded-lg p-5 shadow-md text-on-surface flex flex-col justify-between aspect-[1/1.38] overflow-hidden select-none relative group">
                    <!-- Document Content Inside Paper -->
                    <div class="space-y-3">
                        <!-- Kop Instansi Desa -->
                        <div class="text-center pb-2.5 space-y-0.5">
                            <span class="font-label-sm text-[10px] tracking-widest uppercase font-bold text-on-surface block">{{ $lembaga['kabupaten'] }}</span>
                            <span class="font-label-sm text-[11px] font-bold tracking-wider text-primary block">{{ $lembaga['desa'] }}</span>
                            <span class="font-title-md text-[13px] font-extrabold text-primary block leading-tight">BADAN USAHA MILIK DESA “{{ strtoupper($lembaga['nama']) }}”</span>
                            <span class="font-caption text-[8px] text-on-surface-variant block">{{ $lembaga['sk'] }}</span>
                        </div>

                        <!-- Header Title -->
                        <div class="text-center py-1 bg-surface-container-low rounded">
                            <span class="font-body-semibold text-[11px] font-bold text-primary uppercase block" id="previewTitle">{{ $preview['title'] }}</span>
                            <span class="font-caption text-[9px] text-on-surface-variant block" id="previewPeriod">{{ $preview['period_text'] }}</span>
                        </div>

                        <!-- Snapshot Figures -->
                        <div class="space-y-1 text-[10px] font-body-md pt-1" id="previewSummary">
                            @foreach($preview['summary'] as $line)
                                <div class="flex justify-between py-0.5 px-1 rounded {{ !empty($line['highlight']) ? 'bg-secondary-container font-bold text-on-secondary-fixed' : 'bg-surface-container-lowest' }}">
                                    <span class="font-medium {{ !empty($line['muted']) ? 'text-on-surface-variant' : '' }}">{{ $line['label'] }}</span>
                                    <span class="{{ $line['class'] }}">{{ $line['value'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        <!-- Mini Table Sample -->
                        <div class="pt-1">
                            <div class="grid grid-cols-4 bg-surface-container text-[8px] font-bold p-1 rounded-t text-on-surface-variant">
                                <span>KODE / NO.</span>
                                <span class="col-span-2">URAIAN</span>
                                <span class="text-right">JUMLAH</span>
                            </div>
                            <div class="divide-y divide-surface-container-high text-[8px]" id="previewRows">
                                @forelse($preview['rows'] as $row)
                                    <div class="grid grid-cols-4 p-1">
                                        <span class="font-mono text-outline truncate">{{ $row['code'] }}</span>
                                        <span class="col-span-2 truncate">{{ $row['label'] }}</span>
                                        <span class="text-right font-medium">{{ $row['amount'] }}</span>
                                    </div>
                                @empty
                                    <div class="p-1 text-outline">Belum ada data pada periode ini.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Bottom: Signatories & Barcode Section -->
                    <div class="pt-3" id="previewSignArea">
                        <div class="grid grid-cols-3 text-center text-[7px] leading-tight text-on-surface">
                            @foreach($signatories as $sig)
                                <div class="space-y-6">
                                    <span>{{ $sig['prefix'] }}<br/><strong>{{ $sig['role'] }}</strong></span>
                                    <div class="font-bold underline text-primary">{{ $sig['name'] }}</div>
                                </div>
                            @endforeach
                        </div>
                        <div id="previewHashFooter" class="flex items-center justify-between pt-2 text-[7px] text-outline font-mono">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[10px]">qr_code_2</span>
                                SI-BUMDes Kemendesa Auth
                            </span>
                            <span>Hal 1 dari 1</span>
                        </div>
                    </div>

                    <div class="absolute inset-0 bg-primary/0 group-hover:bg-primary/5 transition-colors flex items-center justify-center pointer-events-none"></div>
                </div>

                <span class="font-caption text-caption text-on-surface-variant text-center pt-1">
                    Pratinjau otomatis diperbarui saat jenis laporan, unit usaha, dan periode diubah.
                </span>
            </div>

            <!-- Action Buttons Area -->
            <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm space-y-space-md">
                <div class="flex flex-col space-y-space-sm">
                    <button class="w-full h-11 px-space-md rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold flex items-center justify-center gap-space-sm shadow transition-all active:scale-[0.99]" onclick="triggerDownload('pdf')" type="button">
                        <span class="material-symbols-outlined text-[20px]">picture_as_pdf</span>
                        <span>Cetak / Simpan PDF Resmi</span>
                    </button>

                    <button class="w-full h-11 px-space-md rounded-lg bg-secondary hover:bg-on-secondary-container text-on-secondary font-body-semibold text-body-semibold flex items-center justify-center gap-space-sm shadow transition-all active:scale-[0.99]" onclick="triggerDownload('xlsx')" type="button">
                        <span class="material-symbols-outlined text-[20px]">table_view</span>
                        <span>Download Data Tabel Excel (.csv)</span>
                    </button>

                    <a href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}" class="w-full h-10 px-space-md rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold flex items-center justify-center gap-space-xs transition-colors">
                        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                        <span>Batal / Kembali ke Dashboard</span>
                    </a>
                </div>

                <!-- Security & Legal Notice -->
                <div class="p-space-sm rounded-lg bg-surface-container-low flex items-start gap-space-sm">
                    <span class="material-symbols-outlined text-secondary text-[18px] shrink-0 mt-0.5">info</span>
                    <p class="font-caption text-caption text-on-surface-variant">
                        Setiap dokumen ekspor disematkan nomor log audit unik dan ID operator yang bertugas untuk menjamin transparansi akuntabilitas publik desa.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Download Toast Feedback -->
    <div class="fixed bottom-6 right-6 bg-primary text-on-primary p-space-md rounded-xl shadow-xl flex items-center gap-space-md transition-all duration-300 opacity-0 pointer-events-none translate-y-4 z-50" id="exportToast">
        <div class="w-8 h-8 rounded-full bg-secondary flex items-center justify-center text-on-secondary">
            <span class="material-symbols-outlined text-[20px]">download_done</span>
        </div>
        <div class="flex flex-col">
            <span class="font-body-semibold text-body-semibold text-on-primary" id="toastTitle">Menyiapkan Dokumen...</span>
            <span class="font-caption text-caption text-primary-fixed-dim" id="toastDesc">Berkas resmi BUMDes sedang diproses oleh server desa.</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const previewEndpoint = @json(route('ekspor-laporan.preview'));
    const downloadEndpoint = @json(route('ekspor-laporan.download'));
    const reportCatalog = @json($reportOptions);

    let currentFormat = 'pdf';
    let currentReportKey = @json($selectedReport);
    let lastPreview = @json($preview);
    let previewSeq = 0;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function selectFormat(fmt) {
        currentFormat = fmt;

        const cardExcel = document.getElementById('cardExcel');
        const cardPdf = document.getElementById('cardPdf');
        const badgeExcel = document.getElementById('badgeExcelSelected');
        const badgePdf = document.getElementById('badgePdfSelected');

        if (fmt === 'xlsx') {
            cardExcel.classList.remove('bg-surface-container-low');
            cardExcel.classList.add('bg-surface-container');
            cardPdf.classList.remove('bg-surface-container');
            cardPdf.classList.add('bg-surface-container-low');

            badgeExcel.classList.remove('hidden');
            badgePdf.classList.add('hidden');
        } else {
            cardPdf.classList.remove('bg-surface-container-low');
            cardPdf.classList.add('bg-surface-container');
            cardExcel.classList.remove('bg-surface-container');
            cardExcel.classList.add('bg-surface-container-low');

            badgePdf.classList.remove('hidden');
            badgeExcel.classList.add('hidden');
        }

        renderFilename();
    }

    function updatePreview(key) {
        currentReportKey = key;

        document.querySelectorAll('.report-option-card').forEach(card => {
            const radio = card.querySelector('input[type="radio"]');
            const title = card.querySelector('.report-option-title');
            if (radio && radio.value === key) {
                card.classList.remove('bg-surface-container-lowest', 'hover:bg-surface-container-low');
                card.classList.add('bg-surface-container-low');
                if (title) {
                    title.classList.remove('text-on-surface');
                    title.classList.add('text-primary');
                }
            } else {
                card.classList.remove('bg-surface-container-low');
                card.classList.add('bg-surface-container-lowest', 'hover:bg-surface-container-low');
                if (title) {
                    title.classList.remove('text-primary');
                    title.classList.add('text-on-surface');
                }
            }
        });

        refreshPreview();
    }

    function refreshPreview() {
        const seq = ++previewSeq;
        const params = new URLSearchParams({
            report_type: currentReportKey,
            unit: document.getElementById('selectUnitUsaha').value,
            periode: document.getElementById('selectPeriode').value,
        });

        fetch(previewEndpoint + '?' + params.toString(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(response => response.ok ? response.json() : Promise.reject(response))
            .then(data => {
                // Abaikan respons lama bila pengguna sudah mengganti filter lagi.
                if (seq !== previewSeq) return;
                applyPreview(data);
            })
            .catch(() => {
                if (seq !== previewSeq) return;
                showToast('Gagal memuat pratinjau', 'Silakan muat ulang halaman lalu coba kembali.');
            });
    }

    function applyPreview(data) {
        lastPreview = data;

        document.getElementById('previewTitle').textContent = data.title;
        document.getElementById('previewPeriod').textContent = data.period_text;
        document.getElementById('metaHash').textContent = 'SHA-256: ' + data.meta.hash;
        document.getElementById('metaGeneratedAt').textContent = data.meta.generated_at;
        document.getElementById('metaRowCount').textContent = data.meta.row_count + ' baris';

        const summary = document.getElementById('previewSummary');
        summary.innerHTML = data.summary.map(line => {
            const highlight = line.highlight ? 'bg-secondary-container font-bold text-on-secondary-fixed' : 'bg-surface-container-lowest';
            return `<div class="flex justify-between py-0.5 px-1 rounded ${highlight}">
                <span class="font-medium">${escapeHtml(line.label)}</span>
                <span class="${escapeHtml(line.class)}">${escapeHtml(line.value)}</span>
            </div>`;
        }).join('');

        const rows = document.getElementById('previewRows');
        rows.innerHTML = data.rows.length
            ? data.rows.map(row => `<div class="grid grid-cols-4 p-1">
                <span class="font-mono text-outline truncate">${escapeHtml(row.code)}</span>
                <span class="col-span-2 truncate">${escapeHtml(row.label)}</span>
                <span class="text-right font-medium">${escapeHtml(row.amount)}</span>
            </div>`).join('')
            : '<div class="p-1 text-outline">Belum ada data pada periode ini.</div>';

        renderFilename();
    }

    function renderFilename() {
        if (!lastPreview) return;

        const filename = currentFormat === 'xlsx' ? lastPreview.meta.filename_xlsx : lastPreview.meta.filename_pdf;
        document.getElementById('metaFilename').textContent = filename;
    }

    function toggleSignatories(isChecked) {
        const previewSignArea = document.getElementById('previewSignArea');
        if (previewSignArea) {
            previewSignArea.classList.toggle('opacity-20', !isChecked);
        }
    }

    function toggleHash(isChecked) {
        const previewHashFooter = document.getElementById('previewHashFooter');
        if (previewHashFooter) {
            previewHashFooter.classList.toggle('opacity-20', !isChecked);
        }
    }

    function triggerDownload(formatType) {
        selectFormat(formatType);

        const params = new URLSearchParams({
            report_type: currentReportKey,
            unit: document.getElementById('selectUnitUsaha').value,
            periode: document.getElementById('selectPeriode').value,
            format: formatType,
            include_signatories: document.getElementById('checkLegalSign').checked ? '1' : '0',
            include_hash: document.getElementById('checkCryptoHash').checked ? '1' : '0',
        });

        const url = downloadEndpoint + '?' + params.toString();
        const extName = formatType === 'xlsx' ? 'Microsoft Excel (.csv)' : 'PDF Resmi';

        showToast(`Menyiapkan Berkas ${extName}...`, document.getElementById('metaFilename').textContent);

        if (formatType === 'xlsx') {
            window.location.href = url;
        } else {
            window.open(url, '_blank', 'noopener');
        }
    }

    function showToast(title, desc) {
        const toast = document.getElementById('exportToast');
        document.getElementById('toastTitle').textContent = title;
        document.getElementById('toastDesc').textContent = desc;

        toast.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none');
        toast.classList.add('opacity-100', 'translate-y-0');

        setTimeout(() => {
            toast.classList.remove('opacity-100', 'translate-y-0');
            toast.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none');
        }, 3500);
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderFilename();
    });
</script>
@endpush
