@extends('layouts.app-akun')

@section('title', 'Dashboard Direktur BUMDes')

@section('content')
<div class="flex flex-col w-full">
    <!-- Top Executive Notice / Read-Only Strip -->
    <div class="mb-space-lg bg-surface-container-low rounded-xl p-space-md shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-space-md">
        <div class="flex items-center gap-space-md min-w-0">
            <div class="w-11 h-11 rounded-xl bg-primary text-on-primary flex items-center justify-center shrink-0 shadow-sm">
                <span class="material-symbols-outlined text-[24px]">visibility</span>
            </div>
            <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-space-sm flex-wrap">
                    <span class="font-headline-sm text-headline-sm text-on-surface">Dashboard Eksekutif Direktur BUMDes</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mt-0.5 truncate">
                    {{ $bumdesNama }} • Direktur: {{ $direkturNama }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-space-sm shrink-0 self-start md:self-auto">
            <div class="text-right hidden lg:block">
                <div class="font-caption text-caption text-on-surface-variant">Siklus Tutup Buku Reguler</div>
                <div class="font-body-semibold text-body-semibold text-primary">
                    {{ $tutupBukuTanggal }} <span class="font-label-sm text-label-sm text-tertiary-container">({{ $sisaHariTutupBuku }})</span>
                </div>
            </div>
            <div class="h-8 w-px bg-surface-variant hidden lg:block mx-1"></div>
            <a href="{{ route('laporan-laba-rugi') }}" class="flex items-center gap-1.5 px-space-md py-2 rounded-lg bg-primary text-on-primary hover:bg-primary-container transition-colors shadow-sm font-label-md text-label-md">
                <span class="material-symbols-outlined text-[18px]">bar_chart</span>
                <span>Ikhtisar Direksi</span>
            </a>
        </div>
    </div>

    <!-- Filter & Strategic Scope Selector Bar -->
    <form method="GET" action="{{ route('dashboard-direktur-bumdes') }}" id="executive-filter-form" class="mb-space-lg bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-space-md">
        <input type="hidden" name="unit" id="filter-unit-input" value="{{ $selectedUnit }}">
        <input type="hidden" name="period" id="filter-period-input" value="{{ $selectedPeriod }}">

        <div class="flex flex-wrap items-center gap-space-sm">
            <span class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1 mr-1">
                <span class="material-symbols-outlined text-[18px]">filter_alt</span>
                Lingkup Unit:
            </span>
            @foreach($unitFilters as $unitKey => $unitLabel)
                <button
                    type="button"
                    onclick="applyUnitFilter('{{ $unitKey }}')"
                    class="filter-unit-btn px-3 py-1.5 rounded-lg font-label-sm text-label-sm transition-all {{ $selectedUnit === $unitKey ? 'bg-primary text-on-primary shadow-sm' : 'bg-surface-container text-on-surface hover:bg-surface-variant' }}"
                    data-unit="{{ $unitKey }}"
                >
                    {{ $unitLabel }}
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-space-sm shrink-0 self-end lg:self-auto">
            <div class="flex items-center bg-surface-container rounded-lg p-1">
                @foreach($periodLabels as $periodKey => $periodText)
                    <button
                        type="button"
                        onclick="applyPeriodFilter('{{ $periodKey }}')"
                        class="px-2.5 py-1 rounded font-label-sm text-label-sm transition-colors {{ $selectedPeriod === $periodKey ? 'bg-surface-container-lowest text-primary shadow-sm font-body-semibold' : 'text-on-surface-variant hover:text-on-surface' }}"
                    >
                        {{ $periodText }}
                    </button>
                @endforeach
            </div>
            <div class="relative">
                <span class="material-symbols-outlined text-[18px] text-outline absolute left-2.5 top-2.5 pointer-events-none">calendar_today</span>
                <input name="date_range" class="pl-8 pr-3 py-1.5 text-label-sm font-label-sm rounded-lg bg-surface-container text-on-surface focus:outline-none cursor-pointer w-44" readonly type="text" value="{{ $dateRange }}"/>
            </div>
        </div>
    </form>

    <!-- Primary Executive KPI Bento Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-gutter-desktop mb-space-xl">
        <!-- KPI 1: Total Pemasukan -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
            <div class="absolute -right-3 -bottom-3 w-20 h-20 bg-secondary-container/40 rounded-full blur-xl group-hover:scale-125 transition-transform pointer-events-none"></div>
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-title-md text-title-md text-on-surface-variant">Pemasukan Konsolidasi</span>
                <div class="w-9 h-9 rounded-lg bg-secondary-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[20px]">trending_up</span>
                </div>
            </div>
            <div class="font-metric-lg text-metric-lg text-primary tracking-tight">
                Rp {{ number_format($kpi['pemasukan'], 0, ',', '.') }}
            </div>
        </div>

        <!-- KPI 2: Total Pengeluaran -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
            <div class="absolute -right-3 -bottom-3 w-20 h-20 bg-tertiary-fixed/30 rounded-full blur-xl group-hover:scale-125 transition-transform pointer-events-none"></div>
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-title-md text-title-md text-on-surface-variant">Beban &amp; Pengeluaran</span>
                <div class="w-9 h-9 rounded-lg bg-tertiary-fixed text-tertiary-container flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">payments</span>
                </div>
            </div>
            <div class="font-metric-lg text-metric-lg text-tertiary-container tracking-tight">
                Rp {{ number_format($kpi['beban'], 0, ',', '.') }}
            </div>
        </div>

        <!-- KPI 3: Laba Bersih Konsolidasi -->
        <div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
            <div class="absolute -right-3 -bottom-3 w-20 h-20 bg-primary-fixed/40 rounded-full blur-xl group-hover:scale-125 transition-transform pointer-events-none"></div>
            <div class="flex items-center justify-between mb-space-sm">
                <span class="font-title-md text-title-md text-on-surface-variant">Laba Bersih Konsolidasi</span>
                <div class="w-9 h-9 rounded-lg bg-primary-fixed text-on-primary-fixed-variant flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                </div>
            </div>
            <div class="font-metric-lg text-metric-lg text-primary tracking-tight">
                Rp {{ number_format($kpi['laba_bersih'], 0, ',', '.') }}
            </div>
        </div>
    </div>

    <!-- Deep Analytics Row: Trends & Sector Distribution -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop mb-space-xl">
        <!-- 6-Month Comparative Trend Chart -->
        <div class="lg:col-span-8 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm mb-space-md">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface">Tren Pendapatan, Beban &amp; Laba</h3>
                        <span class="font-caption text-caption px-2 py-0.5 rounded bg-surface-container text-on-surface-variant">{{ $trendRangeLabel }}</span>
                    </div>
                    <p class="font-caption text-caption text-on-surface-variant">Visualisasi performa fiskal semester berjalan dalam jutaan Rupiah (Jt)</p>
                </div>
                <div class="flex items-center gap-space-md font-caption text-caption">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-primary"></span>
                        <span class="text-on-surface-variant">Pendapatan</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-tertiary-fixed-dim"></span>
                        <span class="text-on-surface-variant">Beban</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-sm bg-secondary"></span>
                        <span class="text-on-surface-variant">Laba Bersih</span>
                    </div>
                </div>
            </div>

            <!-- Custom SVG Chart Canvas -->
            <div class="w-full h-64 relative flex items-end">
                <svg class="w-full h-full" fill="none" preserveAspectRatio="none" viewBox="0 0 680 240">
                    <!-- Horizontal Grid Lines -->
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="3 3" x1="40" x2="670" y1="20" y2="20"></line>
                    <text class="text-[10px] text-outline" fill="currentColor" x="10" y="24">{{ $chartTicks[0] }}</text>
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="3 3" x1="40" x2="670" y1="75" y2="75"></line>
                    <text class="text-[10px] text-outline" fill="currentColor" x="10" y="79">{{ $chartTicks[1] }}</text>
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="3 3" x1="40" x2="670" y1="130" y2="130"></line>
                    <text class="text-[10px] text-outline" fill="currentColor" x="10" y="134">{{ $chartTicks[2] }}</text>
                    <line class="text-surface-container-high" stroke="currentColor" stroke-dasharray="3 3" x1="40" x2="670" y1="185" y2="185"></line>
                    <text class="text-[10px] text-outline" fill="currentColor" x="10" y="189">{{ $chartTicks[3] }}</text>
                    <line class="text-outline-variant" stroke="currentColor" x1="40" x2="670" y1="220" y2="220"></line>

                    @foreach($trendChart as $bar)
                        <g transform="translate({{ $bar['x'] }}, 0)">
                            <rect class="fill-primary" height="{{ $bar['pendapatan_h'] }}" opacity="{{ $bar['active'] ? '1' : '0.9' }}" rx="2" width="16" x="0" y="{{ 220 - $bar['pendapatan_h'] }}"></rect>
                            <rect class="{{ $bar['active'] ? 'fill-tertiary-fixed' : 'fill-tertiary-fixed-dim' }}" height="{{ $bar['beban_h'] }}" rx="2" width="16" x="18" y="{{ 220 - $bar['beban_h'] }}"></rect>
                            <rect class="fill-secondary" height="{{ $bar['laba_h'] }}" rx="2" width="16" x="36" y="{{ 220 - $bar['laba_h'] }}"></rect>
                            @if($bar['active'])
                                <circle class="fill-secondary-container" cx="8" cy="{{ 220 - $bar['pendapatan_h'] }}" r="3"></circle>
                            @endif
                            <text class="text-[11px] {{ $bar['active'] ? 'text-primary font-body-semibold' : 'text-on-surface-variant font-label-sm' }}" fill="currentColor" text-anchor="middle" x="26" y="235">{{ $bar['bulan'] }}</text>
                        </g>
                    @endforeach
                </svg>
            </div>

            <div class="mt-space-md pt-space-sm border-t-0 flex flex-wrap items-center justify-between font-caption text-caption text-on-surface-variant">
                <span>*Catatan: {{ $trendActiveLabel }} merupakan periode berjalan pada grafik.</span>
                <span class="font-body-semibold text-primary">Rata-rata Margin Bulanan: {{ $averageMarginLabel }}</span>
            </div>
        </div>

        <!-- Sector Profit Contribution Donut & Analytics -->
        <div class="lg:col-span-4 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-space-sm">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Kontribusi Laba Unit</h3>
                    <span class="material-symbols-outlined text-outline text-[20px]" title="Distribusi laba bersih per unit usaha">pie_chart</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mb-space-md">Pangsa pembentukan laba bersih total Rp {{ number_format($totalLaba, 0, ',', '.') }}</p>

                <!-- Donut Visualization -->
                <div class="relative w-56 h-56 mx-auto my-2 flex items-center justify-center">
                    <svg class="w-full h-full transform -rotate-90" viewBox="0 0 100 100">
                        <circle class="text-surface-container" cx="50" cy="50" fill="transparent" r="38" stroke="currentColor" stroke-width="14"></circle>
                        @foreach($donutSegments as $segment)
                            <circle class="{{ $segment['stroke_class'] }}" cx="50" cy="50" fill="transparent" r="38" stroke="currentColor" stroke-dasharray="{{ $segment['dash'] }} 238.76" stroke-dashoffset="{{ $segment['offset'] }}" stroke-width="14"></circle>
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-4">
                        <span class="font-caption text-caption text-on-surface-variant">Penopang Utama</span>
                        @if($donutTop)
                            <span class="font-metric-lg text-metric-lg text-primary leading-tight">{{ $donutTop['persen'] }}</span>
                            <span class="font-label-sm text-label-sm text-secondary font-body-semibold leading-tight break-words max-w-[150px]">{{ \Illuminate\Support\Str::limit($donutTop['nama'], 30) }}</span>
                        @else
                            <span class="font-metric-lg text-metric-lg text-outline leading-tight">0,0%</span>
                            <span class="font-label-sm text-label-sm text-outline font-body-semibold">Belum ada data</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Sector Breakdown List -->
            <div class="space-y-space-xs mt-space-sm">
                @foreach($donutSegments as $segment)
                    <div class="flex items-center justify-between p-2 rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full {{ $segment['dot_class'] }} shrink-0"></span>
                            <span class="font-label-md text-label-md text-on-surface truncate">{{ $segment['nama'] }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-body-semibold text-body-semibold text-on-surface">Rp {{ number_format($segment['nominal'], 0, ',', '.') }}</span>
                            <span class="font-caption text-caption text-outline ml-1">({{ $segment['persen'] }})</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Master Unit Performance Matrix (Executive Level) -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-xl">
        <div class="p-space-lg bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-space-md">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Matriks Performa Seluruh Unit Usaha</h3>
                    <span class="font-caption text-caption px-2 py-0.5 rounded-full bg-primary-fixed text-on-primary-fixed font-body-semibold">{{ $jumlahUnit }} Unit Terdata</span>
                </div>
            </div>
        </div>

        <!-- Table Container -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="tabel-matriks-unit">
                <thead>
                    <tr class="bg-surface-container font-label-md text-label-md text-on-surface uppercase tracking-wider">
                        <th class="py-3.5 px-space-lg">Unit Usaha &amp; Penanggung Jawab</th>
                        <th class="py-3.5 px-space-md text-right">Pendapatan Kotor</th>
                        <th class="py-3.5 px-space-md text-right">Beban Operasional</th>
                        <th class="py-3.5 px-space-md text-right">Laba Bersih</th>
                        <th class="py-3.5 px-space-md text-center">Jumlah Transaksi</th>
                        <th class="py-3.5 px-space-md text-center">Rasio Profitabilitas</th>
                        <th class="py-3.5 px-space-md text-center">Status Data Unit</th>
                        <th class="py-3.5 px-space-lg text-center">Tindakan Direksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y-0 text-body-md font-body-md text-on-surface">
                    @foreach($unitMatrix as $unitRow)
                        <tr class="hover:bg-surface-container-low transition-colors searchable-executive-item {{ $unitRow['row_bg'] }}">
                            <td class="py-4 px-space-lg">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg {{ $unitRow['icon_bg'] }} flex items-center justify-center shrink-0">
                                        <span class="material-symbols-outlined text-[20px]">{{ $unitRow['icon'] }}</span>
                                    </div>
                                    <div>
                                        <div class="font-body-semibold text-body-semibold text-on-surface">{{ $unitRow['nama'] }}</div>
                                        <div class="font-caption text-caption text-on-surface-variant">{{ $unitRow['pj'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-space-md text-right {{ $unitRow['aktif'] ? 'font-body-semibold text-primary' : 'text-outline' }}">
                                Rp {{ number_format($unitRow['pendapatan'], 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-space-md text-right {{ $unitRow['aktif'] ? 'text-tertiary-container' : 'text-outline' }}">
                                Rp {{ number_format($unitRow['beban'], 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-space-md text-right {{ $unitRow['aktif'] ? 'font-body-semibold text-secondary' : 'text-outline' }}">
                                Rp {{ number_format($unitRow['laba'], 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-space-md text-center {{ $unitRow['aktif'] ? 'text-on-surface font-body-semibold' : 'text-outline' }}">
                                {{ number_format($unitRow['jumlah_transaksi'], 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-space-md text-center">
                                @if($unitRow['aktif'])
                                    <span class="inline-flex items-center gap-1 font-body-semibold {{ $unitRow['rasio_class'] }} font-label-sm text-label-sm px-2 py-0.5 rounded">
                                        {{ $unitRow['rasio_label'] }}
                                    </span>
                                @else
                                    <span class="font-caption text-caption text-outline">{{ $unitRow['rasio_label'] }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-space-md text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full {{ $unitRow['audit_class'] }} font-label-sm text-label-sm">
                                    <span class="material-symbols-outlined text-[14px]">{{ $unitRow['audit_icon'] }}</span> {{ $unitRow['audit_label'] }}
                                </span>
                            </td>
                            <td class="py-4 px-space-lg text-center">
                                @if($unitRow['aktif'])
                                    <a href="{{ route('laporan-laba-rugi', array_filter(['unit' => $unitRow['key'], 'preset' => $selectedPeriod])) }}" class="px-3 py-1.5 rounded-lg bg-surface-container hover:bg-surface-variant text-primary font-label-sm text-label-sm transition-colors inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">pageview</span>
                                        Rincian Akun
                                    </a>
                                @else
                                    <button type="button" disabled class="px-3 py-1.5 rounded-lg bg-surface-container text-outline font-label-sm text-label-sm cursor-not-allowed">
                                        Tidak Ada Data
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Table Footer / Summary -->
        <div class="p-space-md bg-surface-container flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-md text-label-md">
            <div class="flex items-center gap-2 text-on-surface-variant">
                <span class="material-symbols-outlined text-[18px]">balance</span>
                <span>Total Konsolidasian: <strong class="text-on-surface">{{ $jumlahUnit }} Unit Bisnis</strong> ({{ $unitAktif }} Aktif Beroperasi)</span>
            </div>
            <div class="flex items-center gap-space-lg">
                <div class="text-right">
                    <span class="font-caption text-caption text-outline">Jumlah Transaksi:</span>
                    <span class="font-body-semibold text-body-semibold text-on-surface ml-1">{{ number_format($totalTransaksi, 0, ',', '.') }}</span>
                </div>
                <div class="text-right">
                    <span class="font-caption text-caption text-outline">Akumulasi Omzet:</span>
                    <span class="font-body-semibold text-body-semibold text-primary ml-1">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</span>
                </div>
                <div class="text-right">
                    <span class="font-caption text-caption text-outline">Total Laba Bersih:</span>
                    <span class="font-body-semibold text-body-semibold text-secondary ml-1">Rp {{ number_format($totalLaba, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Executive Fast Access & Operational Governance Notice -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-desktop mb-space-lg">
        <!-- Quick Access Hub for Director (Read-Only) -->
        <div class="lg:col-span-12 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
            <div class="flex items-center justify-between mb-space-md">
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Akses Cepat</h3>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-space-md">
                <a class="p-space-md rounded-xl bg-surface-container hover:bg-surface-container-high transition-colors group flex flex-col justify-between h-36" href="{{ route('transaksi-keuangan.index') }}">
                    <div class="w-10 h-10 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center group-hover:scale-105 transition-transform shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">find_in_page</span>
                    </div>
                    <div>
                        <div class="font-body-semibold text-body-semibold text-on-surface leading-tight">Pantau Transaksi</div>
                        <div class="font-caption text-caption text-on-surface-variant mt-0.5">Penelusuran multi-filter hanya baca</div>
                    </div>
                </a>

                <a class="p-space-md rounded-xl bg-surface-container hover:bg-surface-container-high transition-colors group flex flex-col justify-between h-36" href="{{ route('laporan-laba-rugi') }}">
                    <div class="w-10 h-10 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center group-hover:scale-105 transition-transform shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">bar_chart</span>
                    </div>
                    <div>
                        <div class="font-body-semibold text-body-semibold text-on-surface leading-tight">Laba Rugi Komprehensif</div>
                        <div class="font-caption text-caption text-on-surface-variant mt-0.5">Laporan laba rugi</div>
                    </div>
                </a>

                <a class="p-space-md rounded-xl bg-surface-container hover:bg-surface-container-high transition-colors group flex flex-col justify-between h-36" href="{{ route('audit-log.index') }}">
                    <div class="w-10 h-10 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center group-hover:scale-105 transition-transform shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">history_edu</span>
                    </div>
                    <div>
                        <div class="font-body-semibold text-body-semibold text-on-surface leading-tight">Audit Log</div>
                        <div class="font-caption text-caption text-on-surface-variant mt-0.5">Jejak kronologis perbaikan data</div>
                    </div>
                </a>

                <a class="p-space-md rounded-xl bg-surface-container hover:bg-surface-container-high transition-colors group flex flex-col justify-between h-36" href="{{ route('ekspor-laporan') }}">
                    <div class="w-10 h-10 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center group-hover:scale-105 transition-transform shadow-sm">
                        <span class="material-symbols-outlined text-[22px]">print</span>
                    </div>
                    <div>
                        <div class="font-body-semibold text-body-semibold text-on-surface leading-tight">Ekspor &amp; Musdes</div>
                        <div class="font-caption text-caption text-on-surface-variant mt-0.5">Berkas PDF/XLSX siap cetak</div>
                    </div>
                </a>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    function applyUnitFilter(unitKey) {
        document.getElementById('filter-unit-input').value = unitKey;
        document.getElementById('executive-filter-form').submit();
    }

    function applyPeriodFilter(periodKey) {
        document.getElementById('filter-period-input').value = periodKey;
        document.getElementById('executive-filter-form').submit();
    }

    // Pencarian cepat pada tabel matriks unit, audit log, dan transaksi signifikan
    document.getElementById('global-executive-search')?.addEventListener('input', function (e) {
        const keyword = e.target.value.toLowerCase();
        document.querySelectorAll('.searchable-executive-item').forEach(el => {
            el.style.display = el.textContent.toLowerCase().includes(keyword) ? '' : 'none';
        });
    });
</script>
@endpush
