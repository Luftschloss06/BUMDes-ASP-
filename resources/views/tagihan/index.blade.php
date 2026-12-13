@extends('layouts.app-akun')

@section('title', 'Daftar Tagihan Pelanggan Layanan')

@section('content')
<div class="flex flex-col w-full space-y-space-lg">
    @if(session('success'))
        <div class="bg-secondary-container text-on-secondary-container px-space-md py-3 rounded-xl flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2 font-body-semibold text-body-semibold">
                <span class="material-symbols-outlined text-[20px]">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-on-secondary-container/70 hover:text-on-secondary-container" type="button">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
    @endif

    <!-- Top Navigation & Action Hub -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md">
        <div class="flex flex-col space-y-space-xs">
            <div class="flex items-center gap-2 text-on-surface-variant font-caption text-caption">
                <a href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}" class="hover:text-primary transition-colors">Beranda</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('unit-usaha.index') }}" class="hover:text-primary transition-colors">Operasional</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('pelanggan-layanan.index', ['unit_id' => $unit->id]) }}" class="hover:text-primary transition-colors">{{ $unit->nama_unit }}</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-primary font-semibold">Daftar Tagihan</span>
            </div>

            <div class="flex items-baseline gap-3 pt-1">
                <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight font-bold">Daftar Tagihan Pelanggan Layanan</h1>
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                    Periode Aktif: {{ $periodeLabel }}
                </span>
            </div>

            <p class="font-body-md text-body-md text-on-surface-variant">
                Unit Usaha: <span class="font-semibold text-primary">{{ $unit->nama_unit }}</span>
                • BUMDes: <span class="font-semibold text-primary">{{ $profile->nama_bumdes ?? 'BUMDes' }}</span>
                • Pengelolaan invoice terbit, verifikasi bayar loket, dan audit kepatuhan pelanggan.
            </p>
        </div>

        <div class="flex items-center gap-space-sm self-start md:self-auto shrink-0">
            <button onclick="window.print()" class="h-11 px-4 rounded-lg bg-surface-container hover:bg-surface-container-high text-primary font-body-semibold text-body-semibold flex items-center gap-2 transition-all active:scale-[0.98] shadow-sm" type="button">
                <span class="material-symbols-outlined text-[20px] text-secondary">picture_as_pdf</span>
                <span>Cetak Rekap Invoice</span>
            </button>

            <a class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold flex items-center gap-2 transition-all active:scale-[0.98] shadow-md hover:shadow-lg" href="{{ route('catat-meter-tagihan', ['kembali' => 'daftar-tagihan']) }}">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <span>Catat Meter &amp; Terbitkan Tagihan</span>
            </a>
        </div>
    </div>

    <!-- Metric Overview Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md">
        <!-- Total Tagihan -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-surface-container/60 pointer-events-none group-hover:scale-110 transition-transform"></div>
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider font-semibold">Total Tagihan Terbit</span>
                <div class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                </div>
            </div>
            <div class="mt-4">
                <div id="metric-total-amount" class="font-metric-lg text-metric-lg text-primary tracking-tight font-bold">{{ $summary['total_formatted'] }}</div>
                <div class="flex items-center gap-2 mt-2 font-caption text-caption text-on-surface-variant">
                    <span class="px-2 py-0.5 rounded-full bg-surface-container text-primary font-medium">{{ $summary['total_count'] }} Tagihan</span>
                    <span>Periode: {{ $periodeLabel }}</span>
                </div>
            </div>
        </div>

        <!-- Lunas -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-secondary-container/40 pointer-events-none group-hover:scale-110 transition-transform"></div>
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider font-semibold">Terbayar / Lunas</span>
                <div class="w-9 h-9 rounded-lg bg-secondary-container flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[20px]">task_alt</span>
                </div>
            </div>
            <div class="mt-4">
                <div id="metric-lunas-amount" class="font-metric-lg text-metric-lg text-primary tracking-tight font-bold">{{ $summary['lunas_formatted'] }}</div>
                <div class="flex items-center gap-2 mt-2 font-caption text-caption text-on-surface-variant">
                    <span id="metric-lunas-count" class="px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-semibold">{{ $summary['lunas_count'] }} Pelanggan</span>
                    <span id="metric-lunas-percent">{{ $summary['persen_tertagih'] }}% tertagih</span>
                </div>
            </div>
        </div>

        <!-- Belum Bayar -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-tertiary-fixed/30 pointer-events-none group-hover:scale-110 transition-transform"></div>
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider font-semibold">Belum Bayar</span>
                <div class="w-9 h-9 rounded-lg bg-tertiary-fixed flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-[20px]">hourglass_top</span>
                </div>
            </div>
            <div class="mt-4">
                <div id="metric-belum-amount" class="font-metric-lg text-metric-lg text-primary tracking-tight font-bold">{{ $summary['belum_formatted'] }}</div>
                <div class="flex items-center gap-2 mt-2 font-caption text-caption text-on-surface-variant">
                    <span id="metric-belum-count" class="px-2 py-0.5 rounded-full bg-tertiary-fixed-dim text-on-tertiary-fixed font-semibold">{{ $summary['belum_count'] }} Pelanggan</span>
                    <span class="text-tertiary font-medium">Belum jatuh tempo</span>
                </div>
            </div>
        </div>

        <!-- Menunggak -->
        <div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-error-container/40 pointer-events-none group-hover:scale-110 transition-transform"></div>
            <div class="flex items-center justify-between">
                <span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider font-semibold">Menunggak (Kritis)</span>
                <div class="w-9 h-9 rounded-lg bg-error-container flex items-center justify-center text-error">
                    <span class="material-symbols-outlined text-[20px]">warning</span>
                </div>
            </div>
            <div class="mt-4">
                <div id="metric-nunggak-amount" class="font-metric-lg text-metric-lg text-error tracking-tight font-bold">{{ $summary['nunggak_formatted'] }}</div>
                <div class="flex items-center gap-2 mt-2 font-caption text-caption text-on-surface-variant">
                    <span id="metric-nunggak-count" class="px-2 py-0.5 rounded-full bg-error-container text-error font-semibold">{{ $summary['nunggak_count'] }} Pelanggan</span>
                    <span class="text-error font-medium">Melewati jatuh tempo (+Denda)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Quick Action Bar -->
    <div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm space-y-space-sm">
        <form method="GET" action="{{ route('daftar-tagihan') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-space-sm">
            <!-- Search Input -->
            <div class="relative flex-1 min-w-[280px]">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">search</span>
                <input
                    class="w-full h-11 pl-11 pr-4 bg-surface-container-low text-on-surface placeholder:text-outline font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all"
                    id="invoice-search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari No. Tagihan (INV-PAM-...), Nama Pelanggan, atau No. ID..."
                    type="search"
                />
            </div>

            <!-- Filters Group -->
            <div class="flex flex-wrap items-center gap-space-sm">
                <!-- Filter Periode -->
                <div class="relative">
                    <select name="periode" onchange="this.form.submit()" class="h-11 pl-3.5 pr-8 bg-surface-container-low text-on-surface font-body-semibold text-body-semibold rounded-lg appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all">
                        <option value="ALL" {{ $filters['periode'] === 'ALL' ? 'selected' : '' }}>Periode: Semua Periode</option>
                        @foreach($periods as $period)
                            <option value="{{ $period['key'] }}" {{ $filters['periode'] === $period['key'] ? 'selected' : '' }}>Periode: {{ $period['label'] }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[20px]">expand_more</span>
                </div>

                <!-- Filter Status -->
                <div class="relative">
                    <select name="status" class="h-11 pl-3.5 pr-8 bg-surface-container-low text-on-surface font-body-semibold text-body-semibold rounded-lg appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all" id="status-filter">
                        <option value="ALL" {{ $filters['status'] === 'ALL' ? 'selected' : '' }}>Semua Status</option>
                        <option value="LUNAS" {{ $filters['status'] === 'LUNAS' ? 'selected' : '' }}>Lunas ({{ $summary['lunas_count'] }})</option>
                        <option value="BELUM_BAYAR" {{ $filters['status'] === 'BELUM_BAYAR' ? 'selected' : '' }}>Belum Bayar ({{ $summary['belum_count'] }})</option>
                        <option value="MENUNGGAK" {{ $filters['status'] === 'MENUNGGAK' ? 'selected' : '' }}>Menunggak ({{ $summary['nunggak_count'] }})</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[20px]">expand_more</span>
                </div>

                <!-- Filter Dusun -->
                <div class="relative">
                    <select name="dusun" id="dusun-filter" class="h-11 pl-3.5 pr-8 bg-surface-container-low text-on-surface font-body-semibold text-body-semibold rounded-lg appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all">
                        <option value="ALL" {{ $filters['dusun'] === 'ALL' ? 'selected' : '' }}>Semua Dusun</option>
                        @foreach($dusunOptions as $dusun)
                            <option value="{{ $dusun['key'] }}" {{ $filters['dusun'] === $dusun['key'] ? 'selected' : '' }}>{{ $dusun['label'] }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[20px]">expand_more</span>
                </div>

                <!-- Refresh Action Button -->
                <a href="{{ route('daftar-tagihan') }}" aria-label="Segarkan data" class="w-11 h-11 rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface-variant flex items-center justify-center transition-colors" title="Reset Filter">
                    <span class="material-symbols-outlined text-[20px]">refresh</span>
                </a>
            </div>
        </form>

        <!-- Active Filter Quick Tags -->
        <div class="flex items-center gap-2 pt-1 font-caption text-caption text-on-surface-variant overflow-x-auto">
            <span class="font-semibold text-primary">Filter Terpilih:</span>
            <span id="tag-wilayah" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-surface-container text-primary">
                Wilayah: Semua Dusun
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-secondary-container text-on-secondary-container">
                Tarif: Domestik, Niaga &amp; Sosial
            </span>
            <span class="text-outline">•</span>
            <span>Menampilkan data aktual pemakaian meteran {{ $profile->nama_bumdes ?? 'BUMDes' }}</span>
        </div>
    </div>

    <!-- Detailed Invoices Table Card -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-surface-container text-on-surface font-label-md text-label-md uppercase tracking-wider">
                        <th class="py-3.5 px-4 font-semibold w-12 text-center">No</th>
                        <th class="py-3.5 px-4 font-semibold">No. Tagihan</th>
                        <th class="py-3.5 px-4 font-semibold">Pelanggan &amp; ID</th>
                        <th class="py-3.5 px-4 font-semibold">Golongan / Periode</th>
                        <th class="py-3.5 px-4 font-semibold">Volume (m³)</th>
                        <th class="py-3.5 px-4 font-semibold text-right">Total Tagihan</th>
                        <th class="py-3.5 px-4 font-semibold">Jatuh Tempo</th>
                        <th class="py-3.5 px-4 font-semibold text-center">Status</th>
                        <th class="py-3.5 px-4 font-semibold text-center w-36">Aksi Kasir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-container-high/60 font-body-md text-body-md text-on-surface">
                    @foreach($invoices as $index => $inv)
                        <tr class="transition-colors {{ $inv['row_bg'] }}" data-invoice="{{ $inv['invoice_no'] }}" data-status="{{ $inv['status_code'] }}" data-dusun="{{ $inv['dusun_code'] }}">
                            <td class="py-4 px-4 text-center font-caption text-caption text-on-surface-variant">{{ $invoices->firstItem() + $loop->index }}</td>
                            <td class="py-4 px-4">
                                <span class="font-mono text-body-semibold font-semibold {{ $inv['invoice_color'] }}">{{ $inv['invoice_no'] }}</span>
                                <div class="text-[11px] {{ $inv['terbit_color'] }}">{{ $inv['terbit_sub'] }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-body-semibold text-body-semibold text-on-surface leading-snug">{{ $inv['customer_name'] }}</div>
                                <div class="font-caption text-caption text-on-surface-variant flex items-center gap-1">
                                    <span>{{ $inv['customer_id'] }}</span>
                                    <span>•</span>
                                    <span>{{ $inv['alamat'] }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-block px-2 py-0.5 rounded font-caption text-caption font-semibold {{ $inv['golongan_badge_class'] }}">{{ $inv['golongan'] }}</span>
                                <div class="font-caption text-caption mt-0.5 {{ $inv['periode_color'] }}">{{ $inv['periode_text'] }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-body-semibold text-body-semibold text-primary">{{ $inv['volume'] }} m³</div>
                                <div class="font-caption text-caption text-outline">{{ $inv['meter_range'] }}</div>
                            </td>
                            <td class="py-4 px-4 text-right">
                                <div class="font-body-semibold text-body-semibold {{ $inv['amount_color'] }}">{{ $inv['amount_formatted'] }}</div>
                                <div class="text-[11px] {{ $inv['sub_amount_color'] }} js-sub-amount">{{ $inv['sub_amount_text'] }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <span class="font-body-md text-body-md {{ $inv['due_date_color'] }}">{{ $inv['due_date'] }}</span>
                                <div class="text-[11px] {{ $inv['due_sub_color'] }} js-due-sub">{{ $inv['due_sub_text'] }}</div>
                            </td>
                            <td class="py-4 px-4 text-center js-status-cell">
                                @if($inv['status_code'] === 'LUNAS')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                                        {{ $inv['status_label'] }}
                                    </span>
                                @elseif($inv['status_code'] === 'MENUNGGAK')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-error-container text-error font-label-sm text-label-sm font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                                        {{ $inv['status_label'] }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-label-sm font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span>
                                        {{ $inv['status_label'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-center js-action-cell">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($inv['status_code'] === 'LUNAS')
                                        @if($inv['kuitansi_url'])
                                            <a href="{{ $inv['kuitansi_url'] }}"
                                               class="h-8 px-2.5 rounded-lg bg-surface-container hover:bg-secondary-container text-secondary font-label-sm text-label-sm font-semibold transition-all shadow-sm flex items-center gap-1"
                                               title="{{ $inv['is_subsidi'] ? 'Cetak Bukti Subsidi' : 'Cetak Kuitansi Resmi' }}"
                                               target="_blank"
                                               rel="noopener"
                                            >
                                                <span class="material-symbols-outlined text-[16px]">{{ $inv['is_subsidi'] ? 'receipt' : 'print' }}</span>
                                                <span>{{ $inv['is_subsidi'] ? 'Bukti' : 'Kuitansi' }}</span>
                                            </a>
                                        @else
                                            <button
                                                class="h-8 px-2.5 rounded-lg bg-surface-container text-outline font-label-sm text-label-sm font-semibold transition-all shadow-sm flex items-center gap-1 cursor-not-allowed"
                                                title="Kuitansi transaksi belum tersedia untuk tagihan ini"
                                                type="button"
                                                disabled
                                            >
                                                <span class="material-symbols-outlined text-[16px]">{{ $inv['is_subsidi'] ? 'receipt' : 'print' }}</span>
                                                <span>{{ $inv['is_subsidi'] ? 'Bukti' : 'Kuitansi' }}</span>
                                            </button>
                                        @endif
                                    @elseif($inv['status_code'] === 'MENUNGGAK')
                                        <button
                                            class="h-8 px-2.5 rounded-lg bg-error hover:bg-error/90 text-on-error font-label-sm text-label-sm font-semibold transition-all shadow-sm flex items-center gap-1"
                                            onclick="openPaymentModal('{{ $inv['invoice_no'] }}', '{{ addslashes($inv['customer_name']) }}', '{{ $inv['amount_modal'] }}')"
                                            title="Tagih &amp; Catat Bayar Denda"
                                            type="button"
                                        >
                                            <span class="material-symbols-outlined text-[16px]">priority_high</span>
                                            <span>Bayar</span>
                                        </button>
                                    @else
                                        <button
                                            class="h-8 px-2.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-label-sm text-label-sm font-semibold transition-all shadow-sm flex items-center gap-1"
                                            onclick="openPaymentModal('{{ $inv['invoice_no'] }}', '{{ addslashes($inv['customer_name']) }}', '{{ $inv['amount_modal'] }}')"
                                            title="Catat Pelunasan Tunai / Transfer"
                                            type="button"
                                        >
                                            <span class="material-symbols-outlined text-[16px]">payments</span>
                                            <span>Bayar</span>
                                        </button>
                                    @endif

                                    <button
                                        class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface-variant flex items-center justify-center transition-colors"
                                        onclick='openDetailModal(@json($inv))'
                                        title="Lihat Rincian Tagihan"
                                        type="button"
                                    >
                                        <span class="material-symbols-outlined text-[18px]">visibility</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Table Footer / Pagination -->
        <div class="px-space-md py-space-sm bg-surface-container/40 flex flex-col sm:flex-row items-center justify-between gap-space-sm">
            <div class="font-caption text-caption text-on-surface-variant">
                Menampilkan <span class="font-semibold text-primary">{{ $invoices->firstItem() ?? 0 }} - {{ $invoices->lastItem() ?? 0 }}</span>
                dari <span class="font-semibold text-primary">{{ $invoices->total() }}</span> Tagihan Terbit
            </div>

            <div>
                {{ $invoices->links() }}
            </div>
        </div>
    </div>

    <!-- Accounting Integration Banner (SAK-ETAP & Tata Kelola Keuangan Desa) -->
    <div class="bg-primary-container text-on-primary p-space-lg rounded-xl shadow-md relative overflow-hidden">
        <div class="absolute -right-8 -top-8 w-44 h-44 rounded-full bg-surface-container-lowest/5 pointer-events-none"></div>
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-space-md relative z-10">
            <div class="flex items-start gap-space-md max-w-3xl">
                <div class="w-12 h-12 rounded-xl bg-surface-container-lowest/10 flex items-center justify-center text-primary-fixed shrink-0">
                    <span class="material-symbols-outlined text-[28px]">account_balance</span>
                </div>
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="font-title-md text-title-md font-bold tracking-tight text-on-primary">Sistem Integrasi Akuntansi Otomatis (SAK-ETAP &amp; Kemendesa)</span>
                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-primary text-primary-fixed uppercase tracking-wider">Sync Aktif</span>
                    </div>
                    <p class="font-body-md text-body-md text-primary-fixed-dim leading-relaxed">
                        Tagihan yang diterbitkan melalui Modul Catat Meter sudah tercatat pada <a class="underline hover:text-on-primary font-medium" href="{{ route('transaksi-keuangan.index') }}">Buku Kas Masuk BUMDes</a> dan <a class="underline hover:text-on-primary font-medium" href="{{ route('jurnal-otomatis.index') }}">Jurnal Otomatis Kas vs Pendapatan Air PAM</a>. Validasi pembayaran di halaman ini memutakhirkan status tagihan menjadi Lunas, mencatat metode pembayaran, dan menambahkan jejak audit pada transaksi terkait tanpa mengubah nominal yang telah dibukukan. Ringkasannya mengalir ke <a class="underline hover:text-on-primary font-medium" href="{{ route('laporan-laba-rugi') }}">Laporan Laba Rugi Unit Air Bersih</a>.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-space-sm self-stretch lg:self-auto justify-end">
                <a class="h-10 px-4 rounded-lg bg-surface-container-lowest/15 hover:bg-surface-container-lowest/25 text-on-primary font-body-semibold text-body-semibold flex items-center gap-2 transition-all text-sm" href="{{ route('jurnal-otomatis.index') }}">
                    <span>Jurnal Otomatis Kas &amp; Pendapatan</span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Modal Pelunasan Kasir (Interactive Template) -->
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-inverse-surface/50 backdrop-blur-sm hidden" id="payment-modal">
        <div class="bg-surface-container-lowest w-full max-w-lg rounded-xl shadow-xl overflow-hidden p-space-lg space-y-space-md mx-4">
            <div class="flex items-center justify-between pb-2 border-b border-surface-container-high">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-lg bg-secondary-container flex items-center justify-center text-secondary">
                        <span class="material-symbols-outlined text-[20px]">point_of_sale</span>
                    </div>
                    <div>
                        <h3 class="font-headline-sm text-headline-sm text-primary font-bold">Pencatatan Pembayaran Tagihan</h3>
                        <span class="font-caption text-caption text-on-surface-variant">Kasir Loket {{ $profile->nama_bumdes ?? 'BUMDes' }}</span>
                    </div>
                </div>
                <button class="w-8 h-8 rounded-lg hover:bg-surface-container text-on-surface-variant flex items-center justify-center" onclick="closePaymentModal()" type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <div class="space-y-space-sm bg-surface-container-low p-space-md rounded-lg">
                <div class="flex justify-between items-center text-body-md font-body-md">
                    <span class="text-on-surface-variant">No. Tagihan / Bukti:</span>
                    <span class="font-mono font-bold text-primary" id="modal-invoice-id">-</span>
                </div>
                <div class="flex justify-between items-center text-body-md font-body-md">
                    <span class="text-on-surface-variant">Nama Pelanggan:</span>
                    <span class="font-semibold text-on-surface" id="modal-cust-name">-</span>
                </div>
                <div class="flex justify-between items-center text-body-md font-body-md pt-2 border-t border-surface-container-highest">
                    <span class="font-semibold text-primary">Jumlah yang Harus Dibayar:</span>
                    <span class="font-headline-sm text-headline-sm font-bold text-primary" id="modal-invoice-amount">-</span>
                </div>
            </div>

            <form class="space-y-space-md" id="payment-form" onsubmit="handlePaymentSubmit(event)">
                @csrf
                <input type="hidden" name="invoice_no" id="input-invoice-no" value=""/>

                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface font-semibold block">Metode Pembayaran</label>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="flex items-center justify-center p-2.5 rounded-lg bg-surface-container cursor-pointer hover:bg-secondary-container transition-colors text-center">
                            <input checked class="hidden peer" name="pay_method" type="radio" value="CASH"/>
                            <span class="font-body-semibold text-body-semibold text-on-surface peer-checked:text-secondary font-medium">Tunai Loket</span>
                        </label>
                        <label class="flex items-center justify-center p-2.5 rounded-lg bg-surface-container cursor-pointer hover:bg-secondary-container transition-colors text-center">
                            <input class="hidden peer" name="pay_method" type="radio" value="QRIS"/>
                            <span class="font-body-semibold text-body-semibold text-on-surface peer-checked:text-secondary font-medium">QRIS Desa</span>
                        </label>
                        <label class="flex items-center justify-center p-2.5 rounded-lg bg-surface-container cursor-pointer hover:bg-secondary-container transition-colors text-center">
                            <input class="hidden peer" name="pay_method" type="radio" value="TRANSFER"/>
                            <span class="font-body-semibold text-body-semibold text-on-surface peer-checked:text-secondary font-medium">Transfer Bank</span>
                        </label>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface font-semibold block">Akun Kas Penerima (SAK-ETAP)</label>
                    <select name="cash_account" id="input-cash-account" class="w-full h-11 px-3.5 bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20">
                        @forelse($cashAccounts as $account)
                            <option value="{{ $account['code'] }}">{{ $account['label'] }}</option>
                        @empty
                            <option value="1-101">1-101 - Kas di Tangan</option>
                        @endforelse
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="font-label-md text-label-md text-on-surface font-semibold block">Catatan / Keterangan Kwitansi</label>
                    <input name="notes" id="input-notes" class="w-full h-11 px-3.5 bg-surface-container-low text-on-surface placeholder:text-outline font-body-md text-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20" placeholder="Misal: Diterima oleh kasir loket Bpk. Hartono" type="text" value="Pembayaran tagihan air PAM periode berjalan lunas di loket"/>
                </div>

                <div class="flex items-center justify-end gap-space-sm pt-2">
                    <button class="h-11 px-4 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-body-semibold text-body-semibold transition-colors" onclick="closePaymentModal()" type="button">
                        Batal
                    </button>
                    <button class="h-11 px-6 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold flex items-center gap-2 shadow-md hover:shadow-lg transition-all active:scale-[0.98]" type="submit">
                        <span class="material-symbols-outlined text-[20px]">check_circle</span>
                        <span>Konfirmasi &amp; Cetak Bukti</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Detail Rincian Tagihan -->
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-inverse-surface/50 backdrop-blur-sm hidden" id="detail-modal">
        <div class="bg-surface-container-lowest w-full max-w-md rounded-xl shadow-xl overflow-hidden p-space-lg space-y-space-md mx-4">
            <div class="flex items-center justify-between pb-2 border-b border-surface-container-high">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[22px]">receipt_long</span>
                    <h3 class="font-headline-sm text-headline-sm text-primary font-bold" id="detail-invoice-no">-</h3>
                </div>
                <button class="w-8 h-8 rounded-lg hover:bg-surface-container text-on-surface-variant flex items-center justify-center" onclick="closeDetailModal()" type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
            <div class="space-y-2 bg-surface-container-low p-space-md rounded-lg font-body-md text-body-md">
                <div class="flex justify-between"><span class="text-on-surface-variant">Pelanggan:</span><strong id="detail-cust" class="text-on-surface"></strong></div>
                <div class="flex justify-between"><span class="text-on-surface-variant">Golongan / Periode:</span><span id="detail-golongan" class="text-on-surface"></span></div>
                <div class="flex justify-between"><span class="text-on-surface-variant">Stand Meter:</span><span id="detail-meter" class="text-on-surface"></span></div>
                <div class="flex justify-between"><span class="text-on-surface-variant" id="detail-air-label">Pemakaian Air:</span><span id="detail-air" class="text-on-surface"></span></div>
                <div class="flex justify-between"><span class="text-on-surface-variant">Beban Tetap / Abonemen:</span><span id="detail-beban" class="text-on-surface"></span></div>
                <div class="flex justify-between"><span class="text-on-surface-variant">Denda:</span><span id="detail-denda" class="text-on-surface"></span></div>
                <div class="flex justify-between"><span class="text-on-surface-variant">Jatuh Tempo:</span><span id="detail-due" class="text-on-surface"></span></div>
                <div class="flex justify-between pt-2 border-t border-surface-container-highest"><span class="font-semibold text-primary">Total Tagihan:</span><strong id="detail-amount" class="text-primary"></strong></div>
            </div>
            <div class="flex justify-end">
                <button class="h-10 px-4 rounded-lg bg-primary text-on-primary font-body-semibold text-body-semibold" onclick="closeDetailModal()" type="button">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openPaymentModal(invoiceId, custName, amount) {
        document.getElementById('modal-invoice-id').textContent = invoiceId;
        document.getElementById('input-invoice-no').value = invoiceId;
        document.getElementById('modal-cust-name').textContent = custName;
        document.getElementById('modal-invoice-amount').textContent = amount;
        document.getElementById('payment-modal').classList.remove('hidden');
    }

    function closePaymentModal() {
        document.getElementById('payment-modal').classList.add('hidden');
    }

    function openDetailModal(inv) {
        document.getElementById('detail-invoice-no').textContent = inv.invoice_no;
        document.getElementById('detail-cust').textContent = `${inv.customer_name} (${inv.customer_id})`;
        document.getElementById('detail-golongan').textContent = `${inv.golongan} • ${inv.periode_text}`;
        document.getElementById('detail-meter').textContent = `${inv.meter_range} (${inv.volume} m³)`;
        const volume = Number(inv.volume || 0);
        document.getElementById('detail-air-label').textContent = volume > 0
            ? `Pemakaian Air (${volume} m³ × ${inv.tarif_per_m3_formatted})`
            : 'Pemakaian Air (0 m³)';
        document.getElementById('detail-air').textContent = inv.biaya_air_formatted;
        document.getElementById('detail-beban').textContent = inv.biaya_beban_formatted;
        document.getElementById('detail-denda').textContent = inv.denda_formatted;
        document.getElementById('detail-due').textContent = inv.due_date;
        document.getElementById('detail-amount').textContent = inv.amount_formatted;
        document.getElementById('detail-modal').classList.remove('hidden');
    }

    function closeDetailModal() {
        document.getElementById('detail-modal').classList.add('hidden');
    }

    async function handlePaymentSubmit(event) {
        event.preventDefault();
        const invoiceNo = document.getElementById('input-invoice-no').value;
        const payMethod = document.querySelector('input[name="pay_method"]:checked')?.value || 'CASH';
        const cashAccount = document.getElementById('input-cash-account').value;
        const notes = document.getElementById('input-notes').value;

        try {
            const response = await fetch("{{ route('daftar-tagihan.bayar') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    invoice_no: invoiceNo,
                    pay_method: payMethod,
                    cash_account: cashAccount,
                    notes: notes
                })
            });

            const data = await response.json();

            if (!response.ok) {
                alert(data.message || 'Pembayaran gagal diproses. Periksa kembali data tagihan.');
                return;
            }

            alert(data.message || 'Pembayaran berhasil divalidasi! Bukti kas kuitansi otomatis dicetak dan jurnal akuntansi telah dimutakhirkan.');
            closePaymentModal();

            if (data.summary) {
                document.getElementById('metric-lunas-amount').textContent = data.summary.lunas_formatted;
                document.getElementById('metric-lunas-count').textContent = `${data.summary.lunas_count} Pelanggan`;
                document.getElementById('metric-lunas-percent').textContent = `${data.summary.persen_tertagih}% tertagih`;
                document.getElementById('metric-belum-amount').textContent = data.summary.belum_formatted;
                document.getElementById('metric-belum-count').textContent = `${data.summary.belum_count} Pelanggan`;
                document.getElementById('metric-nunggak-amount').textContent = data.summary.nunggak_formatted;
                document.getElementById('metric-nunggak-count').textContent = `${data.summary.nunggak_count} Pelanggan`;
            }

            const row = document.querySelector(`tr[data-invoice="${invoiceNo}"]`);
            if (row && data.invoice) {
                row.setAttribute('data-status', 'LUNAS');
                row.className = 'transition-colors hover:bg-surface';
                const statusCell = row.querySelector('.js-status-cell');
                const actionCell = row.querySelector('.js-action-cell');
                const subAmount = row.querySelector('.js-sub-amount');
                const dueSub = row.querySelector('.js-due-sub');

                if (subAmount) {
                    subAmount.className = 'text-[11px] text-secondary font-medium js-sub-amount';
                    subAmount.textContent = data.invoice.sub_amount_text;
                }
                if (dueSub) {
                    dueSub.className = 'text-[11px] text-secondary font-medium js-due-sub';
                    dueSub.textContent = 'Selesai';
                }
                if (statusCell) {
                    statusCell.innerHTML = `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-semibold"><span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>Lunas</span>`;
                }
                if (actionCell) {
                    const kuitansiUrl = data.invoice.kuitansi_url;
                    const label = data.invoice.is_subsidi ? 'Bukti' : 'Kuitansi';
                    const icon = data.invoice.is_subsidi ? 'receipt' : 'print';

                    actionCell.innerHTML = kuitansiUrl
                        ? `<div class="flex items-center justify-center gap-1.5"><a href="${kuitansiUrl}" target="_blank" rel="noopener" class="h-8 px-2.5 rounded-lg bg-surface-container hover:bg-secondary-container text-secondary font-label-sm text-label-sm font-semibold transition-all shadow-sm flex items-center gap-1" title="Cetak ${label} Resmi"><span class="material-symbols-outlined text-[16px]">${icon}</span><span>${label}</span></a></div>`
                        : `<div class="flex items-center justify-center gap-1.5"><button class="h-8 px-2.5 rounded-lg bg-surface-container text-outline font-label-sm text-label-sm font-semibold shadow-sm flex items-center gap-1 cursor-not-allowed" title="Kuitansi transaksi belum tersedia" type="button" disabled><span class="material-symbols-outlined text-[16px]">${icon}</span><span>${label}</span></button></div>`;
                }
            }
        } catch (err) {
            alert('Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.');
        }
    }

    // Client-side filter & search
    function applyTableFilters() {
        const statusVal = document.getElementById('status-filter')?.value || 'ALL';
        const dusunVal = document.getElementById('dusun-filter')?.value || 'ALL';
        const term = (document.getElementById('invoice-search')?.value || '').toLowerCase();

        const tagWilayah = document.getElementById('tag-wilayah');
        if (tagWilayah) {
            const dusunLabels = @json($dusunOptions);
            const selected = dusunLabels.find(item => item.key === dusunVal);
            tagWilayah.textContent = dusunVal === 'ALL'
                ? 'Wilayah: Semua Dusun'
                : 'Wilayah: ' + (selected?.label || dusunVal);
        }

        const rows = document.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const rowStatus = row.getAttribute('data-status');
            const rowDusun = row.getAttribute('data-dusun');
            const text = row.innerText.toLowerCase();

            const matchStatus = (statusVal === 'ALL' || rowStatus === statusVal);
            const matchDusun = (dusunVal === 'ALL' || rowDusun === dusunVal);
            const matchText = text.includes(term);

            row.style.display = (matchStatus && matchDusun && matchText) ? '' : 'none';
        });
    }

    document.getElementById('status-filter')?.addEventListener('change', applyTableFilters);
    document.getElementById('dusun-filter')?.addEventListener('change', applyTableFilters);
    document.getElementById('invoice-search')?.addEventListener('input', applyTableFilters);
</script>
@endpush
