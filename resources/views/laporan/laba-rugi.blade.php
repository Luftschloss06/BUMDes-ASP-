@extends('layouts.app-akun')

@section('title', 'Laporan Laba Rugi')

@section('content')
<div class="flex flex-col w-full">
    <!-- Top Command & Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md mb-space-lg">
        <div class="flex flex-col min-w-0">
            <div class="flex items-center gap-space-xs font-caption text-caption text-on-surface-variant mb-1">
                <a href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}" class="hover:text-primary transition-colors cursor-pointer">Beranda</a>
                <span>/</span>
                <span class="hover:text-primary transition-colors cursor-pointer">Laporan Keuangan</span>
                <span>/</span>
                <span class="font-body-semibold text-primary">Laporan Laba Rugi</span>
            </div>
            <div class="flex items-center gap-space-sm flex-wrap">
                <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Laporan Laba Rugi</h1>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                    <span class="material-symbols-outlined text-[14px]">verified</span>
                    SAK-ETAP Kemendesa v2.4
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-caption text-caption">
                    Otomatis dari Jurnal UC11 (Read-Only)
                </span>
            </div>
            <p class="font-caption text-caption text-on-surface-variant mt-1">
                <strong class="text-on-surface">{{ $bumdesNama }}</strong> • {{ $wilayah }}
            </p>
        </div>

        <!-- Export & Print Actions -->
        <div class="flex items-center gap-space-sm shrink-0 no-print">
            <button class="h-11 px-4 rounded-lg bg-surface-container-lowest text-on-surface font-body-semibold text-body-semibold shadow-sm hover:bg-surface-container transition-all flex items-center gap-2" onclick="window.print()" type="button">
                <span class="material-symbols-outlined text-[18px]">print</span>
                Cetak PDF Berita Acara
            </button>
            <a href="{{ route('laporan-laba-rugi.export-excel', array_filter(['unit' => $selectedUnit, 'preset' => $preset, 'start_date' => $startDate, 'end_date' => $endDate, 'custom_date' => $isCustom ? 1 : null])) }}" class="h-11 px-5 rounded-lg bg-primary text-on-primary font-body-semibold text-body-semibold shadow-sm hover:bg-primary-container active:scale-[0.98] transition-all flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">table_view</span>
                Ekspor Excel (.xlsx)
            </a>
        </div>
    </div>

    <!-- Interactive Filter Bar -->
    <form method="GET" action="{{ route('laporan-laba-rugi') }}" class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm mb-space-lg no-print">
        <input type="hidden" name="preset" id="preset-input" value="{{ $preset }}">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-space-md items-end">
            <!-- Unit Usaha Dropdown -->
            <div class="md:col-span-4 flex flex-col gap-1.5">
                <label class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1.5" for="filter-unit">
                    <span class="material-symbols-outlined text-[16px] text-primary">storefront</span>
                    Pilih Unit Usaha BUMDes
                </label>
                <div class="relative">
                    <select class="w-full h-[46px] pl-3.5 pr-10 bg-surface-container-lowest text-on-surface rounded-lg font-body-md text-body-md appearance-none focus:outline-none focus:bg-surface-container-low transition-colors cursor-pointer" id="filter-unit" name="unit">
                        @foreach($units as $key => $label)
                            <option value="{{ $key }}" {{ $selectedUnit === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-outline pointer-events-none text-[20px]">expand_more</span>
                </div>
            </div>

            <!-- Date Range Controls -->
            <div class="md:col-span-5 flex flex-col gap-1.5">
                <label class="font-label-md text-label-md text-on-surface-variant flex items-center justify-between">
                    <span class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-primary">calendar_month</span>
                        Rentang Pembukuan Akuntansi
                    </span>
                    <span class="text-caption font-caption text-secondary">Periode Berjalan</span>
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <div class="relative">
                        <input class="w-full h-[46px] px-3 bg-surface-container-lowest text-on-surface rounded-lg font-body-md text-body-md focus:outline-none focus:bg-surface-container-low cursor-pointer" name="start_date" type="date" value="{{ $startDate }}"/>
                    </div>
                    <div class="relative">
                        <input class="w-full h-[46px] px-3 bg-surface-container-lowest text-on-surface rounded-lg font-body-md text-body-md focus:outline-none focus:bg-surface-container-low cursor-pointer" name="end_date" type="date" value="{{ $endDate }}"/>
                    </div>
                </div>
            </div>

            <!-- Action & Presets -->
            <div class="md:col-span-3 flex items-center gap-2">
                <button class="flex-1 h-[46px] bg-primary text-on-primary rounded-lg font-body-semibold text-body-semibold hover:bg-primary-container transition-all flex items-center justify-center gap-1.5 shadow-sm" name="custom_date" type="submit" value="1">
                    <span class="material-symbols-outlined text-[18px]">filter_alt</span>
                    Terapkan
                </button>
                <a href="{{ route('laporan-laba-rugi') }}" class="h-[46px] w-[46px] rounded-lg bg-surface-container-high text-on-surface-variant hover:text-on-surface flex items-center justify-center transition-colors" title="Segarkan Data Sinkron">
                    <span class="material-symbols-outlined text-[20px]">sync</span>
                </a>
            </div>
        </div>

        <!-- Quick Period Chips -->
        <div class="flex items-center gap-2 mt-3 pt-3 border-none flex-wrap">
            <span class="font-caption text-caption text-on-surface-variant mr-1">Preset Cepat:</span>
            @foreach($presets as $presetKey => $presetLabel)
                <button
                    type="submit"
                    name="preset"
                    value="{{ $presetKey }}"
                    class="px-3 py-1 rounded-full font-label-sm text-label-sm transition-all {{ !$isCustom && $preset === $presetKey ? 'bg-primary text-on-primary' : 'bg-surface-container hover:bg-surface-container-high text-on-surface' }}"
                >
                    {{ $presetLabel }}
                </button>
            @endforeach
        </div>
    </form>

    <!-- Metric Summary Overview Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md mb-space-md">
        <!-- Card 1: Total Pendapatan -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <span class="font-caption text-caption uppercase tracking-wider text-secondary">Pendapatan Bruto Operasional</span>
                    <div class="font-metric-lg text-metric-lg text-primary mt-1">Rp {{ number_format($summary['total_pendapatan'], 0, ',', '.') }}</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-secondary-container/40 flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[22px]">trending_up</span>
                </div>
            </div>
            <div class="mt-4 flex items-center gap-2 font-caption text-caption text-on-surface-variant">
                <span class="inline-flex items-center font-body-semibold {{ $summary['growth_pendapatan_arah'] === 'down' ? 'text-tertiary' : 'text-primary' }}">
                    @if($summary['growth_pendapatan_arah'] === 'flat')
                        <span class="material-symbols-outlined text-[16px]">remove</span>
                    @else
                        <span class="material-symbols-outlined text-[16px]">{{ $summary['growth_pendapatan_arah'] === 'down' ? 'arrow_downward' : 'arrow_upward' }}</span>
                    @endif
                    {{ $summary['growth_pendapatan'] }}
                </span>
                <span>vs periode sebelumnya</span>
            </div>
            <div class="w-full bg-surface-container-high h-1.5 rounded-full mt-3 overflow-hidden">
                <div class="bg-primary h-full rounded-full" style="width: 100%"></div>
            </div>
        </div>

        <!-- Card 2: Total Beban Operasional -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <span class="font-caption text-caption uppercase tracking-wider text-tertiary">Total Beban Operasional</span>
                    <div class="font-metric-lg text-metric-lg text-tertiary-container mt-1">Rp {{ number_format($summary['total_beban'], 0, ',', '.') }}</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-tertiary-fixed/40 flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-[22px]">receipt_long</span>
                </div>
            </div>
            <div class="mt-4 flex items-center gap-2 font-caption text-caption text-on-surface-variant">
                <span class="inline-flex items-center font-body-semibold text-tertiary">
                    Rasio Beban: {{ number_format($summary['rasio_beban'], 1) }}%
                </span>
                <span>dari total penerimaan kas</span>
            </div>
            <div class="w-full bg-surface-container-high h-1.5 rounded-full mt-3 overflow-hidden">
                <div class="bg-tertiary-container h-full rounded-full" style="width: {{ min($summary['rasio_beban'], 100) }}%"></div>
            </div>
        </div>

        <!-- Card 3: Laba Bersih Berjalan -->
        <div class="bg-primary-container text-on-primary rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <span class="font-caption text-caption uppercase tracking-wider text-on-primary-container">Surplus Laba Bersih</span>
                    <div class="font-metric-lg text-metric-lg text-on-primary mt-1">Rp {{ number_format($summary['laba_bersih'], 0, ',', '.') }}</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-surface-container-lowest/10 flex items-center justify-center text-secondary-container">
                    <span class="material-symbols-outlined text-[22px]">account_balance</span>
                </div>
            </div>
            <div class="mt-4 flex items-center gap-2 font-caption text-caption text-on-primary-container">
                <span class="inline-flex items-center font-body-semibold text-secondary-container">
                    @if($summary['growth_laba_arah'] === 'flat')
                        <span class="material-symbols-outlined text-[16px]">remove</span>
                    @else
                        <span class="material-symbols-outlined text-[16px]">{{ $summary['growth_laba_arah'] === 'down' ? 'arrow_downward' : 'arrow_upward' }}</span>
                    @endif
                    {{ $summary['growth_laba'] }}
                </span>
                <span>Margin Bersih: {{ number_format($summary['margin_bersih'], 1) }}% ({{ $summary['margin_bersih'] >= 0 ? 'Sehat' : 'Rugi' }})</span>
            </div>
            <div class="w-full bg-primary/40 h-1.5 rounded-full mt-3 overflow-hidden">
                <div class="bg-secondary-container h-full rounded-full" style="width: {{ max(min($summary['margin_bersih'], 100), 0) }}%"></div>
            </div>
        </div>
    </div>

    <!-- Formula Callout Banner -->
    <div class="bg-surface-container-low rounded-xl px-space-md py-3 shadow-sm mb-space-lg flex flex-col md:flex-row items-center justify-between gap-space-sm">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="material-symbols-outlined text-primary text-[20px] shrink-0">calculate</span>
            <div class="font-caption text-caption text-on-surface truncate">
                <strong class="font-body-semibold text-primary">Rekonsiliasi SAK-ETAP:</strong>
                Laba Bersih = Pendapatan Operasional (Rp {{ number_format($summary['total_pendapatan'], 0, ',', '.') }}) − Beban Operasional (Rp {{ number_format($summary['total_beban'], 0, ',', '.') }}) = <span class="font-body-semibold text-primary">Rp {{ number_format($summary['laba_bersih'], 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="w-2 h-2 rounded-full {{ $summary['rekonsiliasi_valid'] ? 'bg-primary' : 'bg-tertiary' }} animate-ping"></span>
            <span class="font-label-sm text-label-sm {{ $summary['rekonsiliasi_valid'] ? 'text-primary' : 'text-tertiary-container' }} font-body-semibold">Selisih Rekonsiliasi: {{ $summary['rekonsiliasi_label'] }}</span>
        </div>
    </div>

    <!-- Visual Analytics & Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-space-md mb-space-lg">
        <!-- 6-Month Income vs Expense Trend -->
        <div class="lg:col-span-7 bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-title-md text-title-md text-on-surface">Tren Keuangan 6 Bulan Terakhir</h2>
                    <p class="font-caption text-caption text-on-surface-variant">Komparasi Pendapatan, Beban, dan Laba Bersih BUMDes ({{ $trendRangeLabel }})</p>
                </div>
                <div class="flex items-center gap-3 font-caption text-caption">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-primary"></span> Pendapatan</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-tertiary-container"></span> Beban</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-secondary"></span> Laba</span>
                </div>
            </div>

            <!-- Modern Visual Bar Chart -->
            <div class="w-full pt-4">
                <div class="h-48 flex items-end justify-between gap-2 px-2">
                    @foreach($trendBulanan as $item)
                        <div class="flex-1 flex flex-col items-center gap-1.5 {{ $item['active'] ? 'bg-surface-container-low/70 py-1 rounded-lg' : '' }}">
                            <div class="w-full flex items-end justify-center gap-1 h-36">
                                <div class="w-1/3 {{ $item['active'] ? 'bg-primary' : 'bg-primary/80' }} rounded-t" style="height: {{ $item['pendapatan_pct'] }}%" title="Pendapatan: {{ $item['pendapatan_label'] }}"></div>
                                <div class="w-1/3 {{ $item['active'] ? 'bg-tertiary-container' : 'bg-tertiary-container/80' }} rounded-t" style="height: {{ $item['beban_pct'] }}%" title="Beban: {{ $item['beban_label'] }}"></div>
                                <div class="w-1/3 bg-secondary rounded-t" style="height: {{ $item['laba_pct'] }}%" title="Laba: {{ $item['laba_label'] }}"></div>
                            </div>
                            <span class="{{ $item['active'] ? 'font-body-semibold text-primary' : 'font-caption text-outline' }} text-caption">{{ $item['bulan'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Unit Contribution Breakdown -->
        <div class="lg:col-span-5 bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h2 class="font-title-md text-title-md text-on-surface">Kontribusi Laba per Unit Usaha</h2>
                    <span class="font-caption text-caption text-primary font-body-semibold">Total 100%</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mb-4">Bobot surplus bersih {{ $periodeLabel }}</p>

                <!-- Progress Bars -->
                <div class="space-y-3.5">
                    @forelse($unitContributions as $unitItem)
                        <div>
                            <div class="flex justify-between font-caption text-caption mb-1">
                                <span class="font-body-semibold text-on-surface flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $unitItem['dot_color'] }}"></span>
                                    {{ $unitItem['nama'] }}
                                </span>
                                <span class="{{ $unitItem['text_color'] }} font-body-semibold">{{ number_format($unitItem['persentase'], 1) }}% (Rp {{ number_format($unitItem['nominal'], 0, ',', '.') }})</span>
                            </div>
                            <div class="w-full bg-surface-container-high h-2.5 rounded-full overflow-hidden">
                                <div class="{{ $unitItem['bar_color'] }} h-full rounded-full" style="width: {{ max(0, min(100, $unitItem['persentase'])) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="font-caption text-caption text-outline py-4 text-center">Belum ada laba unit pada periode ini.</p>
                    @endforelse
                </div>
            </div>

            <div class="mt-4 pt-3 flex items-center justify-between text-caption font-caption text-on-surface-variant bg-surface-container-low p-2.5 rounded-lg">
                <span class="flex items-center gap-1 text-primary">
                    <span class="material-symbols-outlined text-[16px]">info</span>
                    {{ $unitHighlight }}
                </span>
                <a href="{{ route('laporan-laba-rugi') }}" class="text-primary font-body-semibold hover:underline">Lihat Rincian</a>
            </div>
        </div>
    </div>

    <!-- Detailed Profit & Loss Accounting Table -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-lg">
        <!-- Header of Statement -->
        <div class="bg-surface-container-high/60 px-space-lg py-space-md flex flex-col md:flex-row md:items-center justify-between gap-space-sm">
            <div>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Laporan Laba Rugi Komprehensif ({{ $selectedUnit === 'all' ? 'Konsolidasi' : $unitLabel }})</h2>
                <p class="font-caption text-caption text-on-surface-variant">{{ $periodeLabel }} • Mata Uang: Rupiah (IDR)</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded bg-secondary-container text-on-secondary-container font-label-sm text-label-sm">
                    Buku Besar Terverifikasi
                </span>
            </div>
        </div>

        <!-- Statement Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left font-body-md text-body-md" id="tabel-laba-rugi">
                <thead>
                    <tr class="bg-surface-container font-label-md text-label-md text-on-surface uppercase tracking-wider">
                        <th class="py-3 px-space-lg w-28">Kode Akun</th>
                        <th class="py-3 px-space-md">Uraian Akun Rekening Keuangan</th>
                        <th class="py-3 px-space-md w-44">Unit Penanggungjawab</th>
                        <th class="py-3 px-space-md text-right w-44">Realisasi (IDR)</th>
                        <th class="py-3 px-space-lg text-right w-48">Subtotal Akun (IDR)</th>
                    </tr>
                </thead>
                <tbody class="divide-y-0">
                    <!-- SECTION 1: PENDAPATAN OPERASIONAL -->
                    <tr class="bg-surface-container-low font-body-semibold text-primary">
                        <td class="py-3 px-space-lg" colspan="5">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                                <span>1. PENDAPATAN OPERASIONAL (KODE 4-000)</span>
                            </div>
                        </td>
                    </tr>
                    @forelse($pendapatanItems as $item)
                        <tr class="hover:bg-surface-container-low/50 transition-colors searchable-row">
                            <td class="py-3 px-space-lg font-caption text-caption text-outline">{{ $item['kode'] }}</td>
                            <td class="py-3 px-space-md">{{ $item['uraian'] }}</td>
                            <td class="py-3 px-space-md font-caption text-caption">{{ $item['unit_nama'] }}</td>
                            <td class="py-3 px-space-md text-right font-metric-md text-[15px] text-on-surface">{{ number_format($item['jumlah'], 0, ',', '.') }}</td>
                            <td class="py-3 px-space-lg text-right text-outline">-</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="py-3 px-space-lg text-center text-outline font-caption" colspan="5">Tidak ada transaksi pendapatan pada unit terpilih.</td>
                        </tr>
                    @endforelse

                    <!-- Subtotal Pendapatan -->
                    <tr class="bg-surface-container-high/40 font-body-semibold text-primary">
                        <td class="py-3.5 px-space-lg text-right" colspan="4">TOTAL PENDAPATAN OPERASIONAL (A):</td>
                        <td class="py-3.5 px-space-lg text-right font-metric-md text-[17px] text-primary">Rp {{ number_format($summary['total_pendapatan'], 0, ',', '.') }}</td>
                    </tr>

                    <!-- Spacer Row -->
                    <tr><td class="h-4 bg-surface" colspan="5"></td></tr>

                    <!-- SECTION 2: BEBAN OPERASIONAL -->
                    <tr class="bg-surface-container-low font-body-semibold text-tertiary">
                        <td class="py-3 px-space-lg" colspan="5">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px]">remove_circle</span>
                                <span>2. BEBAN OPERASIONAL (KODE 5-000)</span>
                            </div>
                        </td>
                    </tr>
                    @forelse($bebanItems as $item)
                        <tr class="hover:bg-surface-container-low/50 transition-colors searchable-row">
                            <td class="py-3 px-space-lg font-caption text-caption text-outline">{{ $item['kode'] }}</td>
                            <td class="py-3 px-space-md">{{ $item['uraian'] }}</td>
                            <td class="py-3 px-space-md font-caption text-caption">{{ $item['unit_nama'] }}</td>
                            <td class="py-3 px-space-md text-right font-metric-md text-[15px] text-on-surface">{{ number_format($item['jumlah'], 0, ',', '.') }}</td>
                            <td class="py-3 px-space-lg text-right text-outline">-</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="py-3 px-space-lg text-center text-outline font-caption" colspan="5">Tidak ada transaksi beban pada unit terpilih.</td>
                        </tr>
                    @endforelse

                    <!-- Subtotal Beban -->
                    <tr class="bg-surface-container-high/40 font-body-semibold text-tertiary">
                        <td class="py-3.5 px-space-lg text-right" colspan="4">TOTAL BEBAN OPERASIONAL (B):</td>
                        <td class="py-3.5 px-space-lg text-right font-metric-md text-[17px] text-tertiary">Rp {{ number_format($summary['total_beban'], 0, ',', '.') }}</td>
                    </tr>

                    <!-- GRAND TOTAL: LABA BERSIH -->
                    <tr class="bg-primary text-on-primary font-headline-sm">
                        <td class="py-4 px-space-lg" colspan="3">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[24px]">verified</span>
                                <span>LABA BERSIH TAHUN BERJALAN (A - B)</span>
                            </div>
                        </td>
                        <td class="py-4 px-space-lg text-right" colspan="2">
                            <span class="font-metric-lg text-metric-lg text-secondary-container underline decoration-double decoration-2">
                                Rp {{ number_format($summary['laba_bersih'], 0, ',', '.') }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Compliance Integrity Footer -->
        <div class="p-space-md bg-surface-container-low/50 flex flex-col md:flex-row items-center justify-between text-caption font-caption text-on-surface-variant gap-2">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[18px]">lock</span>
                <span>Laporan ini dibentuk otomatis secara digital dari <strong>{{ $summary['jumlah_jurnal'] }} entri Jurnal Berpasangan</strong> tanpa intervensi manual pengeditan angka.</span>
            </div>
            <div class="flex items-center gap-3">
                <span>Kredensial Hash: <strong>{{ $summary['hash_kredensial'] }}</strong></span>
                <span>Dicetak: {{ $summary['waktu_cetak'] }}</span>
            </div>
        </div>
    </div>

    <!-- Endorsement & Legal Validation Signatures -->
    <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
        <div class="mb-space-md text-center md:text-left">
            <h3 class="font-title-md text-title-md text-on-surface">Lembar Pengesahan &amp; Verifikasi Laporan Keuangan</h3>
            <p class="font-caption text-caption text-on-surface-variant">Dokumen resmi disahkan berdasarkan Peraturan Menteri Desa PDTT No. 3 Tahun 2021</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-space-lg pt-space-sm text-center">
            @foreach($signatures as $sig)
                <div class="bg-surface-container-low/40 rounded-xl p-space-md flex flex-col items-center justify-between min-h-[190px]">
                    <div>
                        <span class="font-caption text-caption uppercase tracking-wider text-outline">{{ $sig['keterangan'] }}</span>
                        <p class="font-label-md text-label-md text-on-surface font-body-semibold mt-1">{{ $sig['jabatan'] }}</p>
                    </div>
                    <div class="w-16 h-16 rounded-full {{ $sig['icon_bg'] }} flex items-center justify-center my-2">
                        <span class="material-symbols-outlined text-[32px]">{{ $sig['icon'] }}</span>
                    </div>
                    <div>
                        <p class="font-body-semibold text-body-semibold text-on-surface">{{ $sig['nama'] }}</p>
                        <p class="font-caption text-caption text-outline">{{ $sig['nomor'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Legal disclaimer notice -->
        <div class="mt-space-md pt-3 flex items-start gap-2 text-caption font-caption text-outline">
            <span class="material-symbols-outlined text-[16px] shrink-0 text-primary">gavel</span>
            <span>Laporan Laba Rugi ini merupakan bagian tak terpisahkan dari Laporan Pertanggungjawaban Tahunan (LPJ) {{ $bumdesNama }} yang dilaporkan kepada Musyawarah Desa (Musdes) dan Kementerian Desa PDTT melalui sistem e-BUMDes terintegrasi.</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Pencarian cepat akun pada tabel laporan
    document.getElementById('global-account-search')?.addEventListener('input', function (e) {
        const keyword = e.target.value.toLowerCase();
        document.querySelectorAll('#tabel-laba-rugi tbody tr.searchable-row').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
        });
    });
</script>
@endpush
