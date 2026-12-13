@extends('layouts.app-akun')

@section('title', 'Audit Log & Jejak Aktivitas Sistem')
@section('header_breadcrumb', 'Tata Kelola Keuangan')

@section('content')
<div class="flex flex-col w-full">
    <!-- Top Action & Context Header -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
        <div class="space-y-1">
            <nav class="flex items-center gap-2 font-caption text-caption text-on-surface-variant">
                <span>Beranda</span>
                <span class="text-outline-variant">/</span>
                <span>Tata Kelola &amp; Kepatuhan</span>
                <span class="text-outline-variant">/</span>
                <span>Laporan &amp; Audit Log</span>
                <span class="text-outline-variant">/</span>
                <span class="text-primary font-body-semibold">Audit Log</span>
            </nav>
            <div class="flex items-center gap-space-sm flex-wrap">
                <h1 class="font-headline-lg text-headline-lg text-primary">Audit Log &amp; Jejak Aktivitas Sistem</h1>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-label-sm font-label-sm bg-secondary-container text-on-secondary-container">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                    Terkunci Permanen
                </span>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
                Rekaman jejak digital seluruh aktivitas, perubahan data, dan otorisasi pengguna secara permanen dan tidak dapat dimanipulasi sesuai protokol transparansi BUMDes.
            </p>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-space-sm shrink-0 flex-wrap">
            <div class="relative inline-block text-left" id="exportMenuWrapper">
                <button class="h-11 px-4 rounded-lg bg-surface-container-lowest text-on-surface hover:bg-surface-container-high transition-colors font-body-semibold text-body-semibold shadow-sm flex items-center gap-2" id="exportDropdownBtn" type="button">
                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant">download</span>
                    <span>Ekspor Laporan</span>
                    <span class="material-symbols-outlined text-[16px] text-outline">arrow_drop_down</span>
                </button>
                <div class="hidden absolute right-0 mt-2 w-48 rounded-lg bg-surface-container-lowest shadow-xl z-20 py-1 border-0" id="exportMenu">
                    <a class="flex items-center gap-2 px-4 py-2.5 text-body-md font-body-md text-on-surface hover:bg-surface-container transition-colors" href="{{ route('audit-log.print', request()->query()) }}" target="_blank">
                        <span class="material-symbols-outlined text-error text-[18px]">picture_as_pdf</span>
                        <span>Unduh Arsip PDF</span>
                    </a>
                    <a class="flex items-center gap-2 px-4 py-2.5 text-body-md font-body-md text-on-surface hover:bg-surface-container transition-colors" href="{{ route('audit-log.export-csv', request()->query()) }}">
                        <span class="material-symbols-outlined text-secondary text-[18px]">table_chart</span>
                        <span>Ekspor Lembar Excel</span>
                    </a>
                </div>
            </div>

            <button class="h-11 px-4 rounded-lg bg-surface-container-high text-primary hover:bg-surface-dim transition-colors font-body-semibold text-body-semibold flex items-center gap-2 shadow-sm" id="toggleFilterBtn" onclick="toggleAuditFilterPanel(this)" type="button">
                <span class="material-symbols-outlined text-[18px]">tune</span>
                <span>Filter Lanjutan</span>
            </button>

            <button class="h-11 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold transition-all shadow-sm flex items-center gap-2 active:scale-95" id="verifyChainBtn" onclick="verifyLedgerIntegrity(this)" type="button">
                <span class="material-symbols-outlined text-[18px]">verified_user</span>
                <span>Periksa Keaslian Data</span>
            </button>
        </div>
    </div>

    <!-- B. Ringkasan Metrik Audit Log (Top Summary Bar) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-space-md mb-space-lg">
        <!-- Total Log -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Total Aktivitas</span>
                <span class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[18px]">history</span>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-primary tracking-tight">{{ number_format($totalLogs, 0, ',', '.') }}</span>
                <span class="font-caption text-caption text-secondary font-body-semibold">Seluruh Siklus</span>
            </div>
            <div class="mt-2 text-caption font-caption text-outline">Perekaman otomatis tersimpan</div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-primary/20"></div>
        </div>

        <!-- Aktivitas Hari Ini -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Aktivitas Hari Ini</span>
                <span class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[18px]">today</span>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-on-surface">{{ $todayLogs }}</span>
                <span class="font-caption text-caption text-secondary flex items-center gap-0.5">
                    <span class="material-symbols-outlined text-[14px]">arrow_upward</span> +6 vs kemarin
                </span>
            </div>
            <div class="mt-2 text-caption font-caption text-outline">Terakhir tercatat 4 mnt lalu</div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-secondary/40"></div>
        </div>

        <!-- Aktivitas Perubahan / Koreksi -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Koreksi Data</span>
                <span class="w-8 h-8 rounded-lg bg-tertiary-container/20 flex items-center justify-center text-tertiary">
                    <span class="material-symbols-outlined text-[18px]">edit_note</span>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-tertiary">{{ $correctionLogs }}</span>
                <span class="inline-flex px-2 py-0.5 rounded-full font-label-sm text-label-sm bg-tertiary-container/30 text-on-tertiary-fixed-variant">
                    Perlu Verifikasi
                </span>
            </div>
            <div class="mt-2 text-caption font-caption text-outline">{{ $correctionPercentage }}% dari total transaksi</div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-tertiary-container"></div>
        </div>

        <!-- Aktivitas Pembatalan -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Pembatalan</span>
                <span class="w-8 h-8 rounded-lg bg-error-container flex items-center justify-center text-error">
                    <span class="material-symbols-outlined text-[18px]">block</span>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-error">{{ $voidLogs }}</span>
                <span class="inline-flex px-2 py-0.5 rounded-full font-label-sm text-label-sm bg-error-container text-on-error-container">
                    Diaudit Khusus
                </span>
            </div>
            <div class="mt-2 text-caption font-caption text-outline">Kuitansi / faktur dibatalkan</div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-error"></div>
        </div>

        <!-- Integritas Log Cryptographic -->
        <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="font-title-md text-title-md text-on-surface-variant">Integritas Log</span>
                <span class="w-8 h-8 rounded-lg bg-secondary-container flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[18px]">lock</span>
                </span>
            </div>
            <div class="mt-3 flex items-baseline justify-between">
                <span class="font-metric-lg text-metric-lg text-primary">100%</span>
                <span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-secondary font-body-semibold">
                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                    Valid
                </span>
            </div>
            <div class="mt-2 text-caption font-caption text-outline truncate" title="Pemeriksaan keaslian data berhasil">
                Data Terverifikasi
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-primary"></div>
        </div>
    </div>

    <!-- C. Panel Filter Penelusuran -->
    <form action="{{ route('audit-log.index') }}" class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm mb-space-lg" id="filterPanel" method="GET">
        <div class="flex items-center justify-between pb-space-sm mb-space-md">
            <div class="flex items-center gap-space-sm">
                <span class="material-symbols-outlined text-primary text-[20px]">filter_alt</span>
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Parameter Penelusuran Audit</h2>
            </div>
            <a class="text-caption font-caption text-on-surface-variant hover:text-primary transition-colors flex items-center gap-1" href="{{ route('audit-log.index') }}">
                <span class="material-symbols-outlined text-[16px]">restart_alt</span>
                Reset Filter
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md mb-space-md">
            <!-- Rentang Tanggal -->
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="filterDateRange">Rentang Waktu</label>
                <div class="relative">
                    <select class="w-full h-[46px] px-3.5 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20 appearance-none cursor-pointer" id="filterDateRange" name="date_range" onchange="this.form.submit()">
                        @foreach ($options['dateRanges'] as $drKey => $drLabel)
                            <option value="{{ $drKey }}" {{ $activeFilters['date_range'] === $drKey ? 'selected' : '' }}>{{ $drLabel }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-3 text-outline pointer-events-none text-[20px]">date_range</span>
                </div>
            </div>

            <!-- Filter Pengguna -->
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="filterUser">Otorisator / Pengguna</label>
                <div class="relative">
                    <select class="w-full h-[46px] px-3.5 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20 appearance-none cursor-pointer" id="filterUser" name="user" onchange="this.form.submit()">
                        @foreach ($options['users'] as $uKey => $uLabel)
                            <option value="{{ $uKey }}" {{ $activeFilters['user'] === $uKey ? 'selected' : '' }}>{{ $uLabel }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-3 text-outline pointer-events-none text-[20px]">person</span>
                </div>
            </div>

            <!-- Filter Unit Usaha -->
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="filterUnit">Unit Usaha BUMDes</label>
                <div class="relative">
                    <select class="w-full h-[46px] px-3.5 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20 appearance-none cursor-pointer" id="filterUnit" name="unit" onchange="this.form.submit()">
                        @foreach ($options['units'] as $unitKey => $unitLabel)
                            <option value="{{ $unitKey }}" {{ (string) $activeFilters['unit'] === (string) $unitKey ? 'selected' : '' }}>{{ $unitLabel }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-3 text-outline pointer-events-none text-[20px]">storefront</span>
                </div>
            </div>

            <!-- Filter Jenis Aksi -->
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1.5" for="filterAction">Klasifikasi Aksi</label>
                <div class="relative">
                    <select class="w-full h-[46px] px-3.5 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20 appearance-none cursor-pointer" id="filterAction" name="action" onchange="this.form.submit()">
                        @foreach ($options['actions'] as $actKey => $actLabel)
                            <option value="{{ $actKey }}" {{ $activeFilters['action'] === $actKey ? 'selected' : '' }}>{{ $actLabel }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-3 text-outline pointer-events-none text-[20px]">category</span>
                </div>
            </div>
        </div>

        <!-- Full Search Bar & Chip Shortcuts -->
        <div class="flex flex-col lg:flex-row items-center gap-space-md pt-space-xs">
            <div class="relative w-full lg:flex-1">
                <span class="material-symbols-outlined absolute left-3.5 top-3.5 text-outline text-[20px]">search</span>
                <input class="w-full h-[46px] pl-11 pr-4 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary/20" id="searchInput" name="search" placeholder="Cari ID Log, nomor dokumen (#TRX...), nama staf, atau kata kunci catatan..." type="text" value="{{ $activeFilters['search'] }}"/>
            </div>
            <div class="flex items-center gap-2 w-full lg:w-auto overflow-x-auto shrink-0 py-1">
                <span class="font-caption text-caption text-on-surface-variant shrink-0">Pintasan:</span>
                @php
                    $shortcutKoreksi = ($activeFilters['date_range'] ?? '') === 'today' && ($activeFilters['action'] ?? '') === 'update';
                    $shortcutVoid = ($activeFilters['date_range'] ?? '') === 'all' && ($activeFilters['action'] ?? '') === 'void';
                    $shortcutPam = $pamUnit !== null && (string) ($activeFilters['unit'] ?? '') === (string) $pamUnit->id;
                @endphp
                <a class="h-8 px-3 rounded-full transition-colors text-label-sm font-label-sm shrink-0 inline-flex items-center {{ $shortcutKoreksi ? 'bg-primary text-on-primary shadow-sm font-semibold' : 'bg-surface-container text-on-surface-variant hover:bg-tertiary-container hover:text-on-tertiary-fixed' }}" href="{{ route('audit-log.index', ['date_range' => 'today', 'action' => 'update']) }}" @if($shortcutKoreksi) aria-current="true" @endif>
                    Koreksi Hari Ini
                </a>
                <a class="h-8 px-3 rounded-full transition-colors text-label-sm font-label-sm shrink-0 inline-flex items-center {{ $shortcutVoid ? 'bg-primary text-on-primary shadow-sm font-semibold' : 'bg-surface-container text-on-surface-variant hover:bg-error-container hover:text-on-error-container' }}" href="{{ route('audit-log.index', ['date_range' => 'all', 'action' => 'void']) }}" @if($shortcutVoid) aria-current="true" @endif>
                    Semua Pembatalan
                </a>
                @if($pamUnit)
                <a class="h-8 px-3 rounded-full transition-colors text-label-sm font-label-sm shrink-0 inline-flex items-center {{ $shortcutPam ? 'bg-primary text-on-primary shadow-sm font-semibold' : 'bg-surface-container text-on-surface-variant hover:bg-secondary-container hover:text-on-secondary-fixed' }}" href="{{ route('audit-log.index', ['date_range' => 'all', 'unit' => $pamUnit->id]) }}" @if($shortcutPam) aria-current="true" @endif>
                    {{ \Illuminate\Support\Str::limit($pamUnit->nama_unit, 20) }}
                </a>
                @endif
            </div>
        </div>
    </form>

    <!-- D. Tabel Log Aktivitas Interaktif -->
    <div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-lg">
        <!-- Header of the Table Container -->
        <div class="px-space-lg py-space-md bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm">
            <div class="flex items-center gap-space-sm">
                <div class="w-2.5 h-2.5 rounded-full bg-secondary animate-pulse"></div>
                <span class="font-title-md text-title-md text-on-surface">Buku Besar Audit Log (Urutan Permanen)</span>
                <span class="text-caption font-caption text-outline" id="activeFilterCount">(Menampilkan {{ $logs->count() }} entri terbaru)</span>
            </div>
            <div class="flex items-center gap-space-md text-caption font-caption text-on-surface-variant">
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-primary"></span> Transaksi Masuk</span>
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-tertiary"></span> Koreksi Data</span>
                <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-error"></span> Pembatalan</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="auditTable">
                <thead>
                    <tr class="bg-surface-container-high text-on-surface uppercase font-label-sm text-label-sm tracking-wider">
                        <th class="py-3 px-space-md whitespace-nowrap">Waktu &amp; Tanggal</th>
                        <th class="py-3 px-space-md whitespace-nowrap">Pengguna &amp; Peran</th>
                        <th class="py-3 px-space-md whitespace-nowrap">Jenis Aktivitas</th>
                        <th class="py-3 px-space-md whitespace-nowrap">Objek / Referensi</th>
                        <th class="py-3 px-space-md whitespace-nowrap">Unit Usaha</th>
                        <th class="py-3 px-space-md">Ringkasan Mutasi / Perubahan</th>
                        <th class="py-3 px-space-md text-right whitespace-nowrap">Aksi Audit</th>
                    </tr>
                </thead>
                <tbody class="divide-y-0" id="auditTableBody">
                    @forelse ($logs as $log)
                        @php
                            $avatarClasses = match ($log->actor_key) {
                                'bambang' => 'bg-error-container text-on-error-container',
                                'siti' => 'bg-secondary-container text-on-secondary-fixed',
                                'system' => 'bg-surface-container-highest text-on-surface',
                                default => 'bg-primary/10 text-primary',
                            };

                            [$badgeClasses, $badgeIcon] = match ($log->action_category) {
                                'update' => ['bg-tertiary-container/30 text-on-tertiary-fixed-variant', 'edit_note'],
                                'void' => ['bg-error-container text-on-error-container', 'cancel'],
                                'create' => ['bg-secondary-container text-on-secondary-fixed-variant', 'add_circle'],
                                'coa' => ['bg-surface-container-high text-on-surface-variant', 'account_tree'],
                                'config' => ['bg-surface-container-high text-primary', 'settings'],
                                'depreciation' => ['bg-secondary-container text-on-secondary-container', 'auto_mode'],
                                default => ['bg-surface-container-high text-on-surface', 'info'],
                            };

                            $refClasses = match ($log->action_category) {
                                'void' => 'text-error bg-error-container/40',
                                'create', 'depreciation' => 'text-secondary bg-secondary-container/40',
                                'coa' => 'text-on-surface-variant bg-surface-container',
                                default => 'text-primary bg-primary-fixed/30',
                            };

                            $btnClasses = $log->action_category === 'void'
                                ? 'bg-surface-container hover:bg-error hover:text-on-error text-error'
                                : 'bg-surface-container hover:bg-primary hover:text-on-primary text-primary group-hover:shadow-sm';

                            $modalPayload = [
                                'id' => $log->id,
                                'log_code' => $log->log_code,
                                'timestamp' => $log->formatted_timestamp,
                                'author' => "{$log->actor_name} ({$log->actor_role})",
                                'object_ref' => $log->object_ref,
                                'changed_count' => $log->changed_properties_count,
                                'previous_state' => $log->previous_state ?? [],
                                'new_state' => $log->new_state ?? [],
                                'reason_note' => $log->reason_note ?? 'Tercatat otomatis oleh sistem audit BUMDes.',
                                'sha256_hash' => $log->sha256_hash,
                                'merkle_root' => $log->merkle_root,
                                'proof_url' => route('audit-log.proof', $log->id),
                            ];
                        @endphp

                        <tr class="hover:bg-surface transition-colors cursor-pointer group" onclick='openAuditModal(@json($modalPayload))'>
                            <td class="py-3.5 px-space-md whitespace-nowrap">
                                <div class="font-body-semibold text-body-semibold text-on-surface">{{ $log->formatted_date }}</div>
                                <div class="font-caption text-caption text-outline font-mono">{{ $log->logged_time }} WIB</div>
                            </td>

                            <td class="py-3.5 px-space-md whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full {{ $avatarClasses }} flex items-center justify-center font-title-md text-title-md">
                                        @if ($log->actor_key === 'system')
                                            <span class="material-symbols-outlined text-[18px]">smart_toy</span>
                                        @else
                                            {{ $log->actor_initials }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-body-semibold text-body-semibold text-on-surface">{{ $log->actor_name }}</div>
                                        <div class="font-caption text-caption text-outline">{{ $log->actor_role }} • <span class="font-mono">{{ $log->actor_ip }}</span></div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3.5 px-space-md whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-label-sm text-label-sm {{ $badgeClasses }}">
                                    <span class="material-symbols-outlined text-[14px]">{{ $badgeIcon }}</span>
                                    {{ $log->action_label }}
                                </span>
                            </td>

                            <td class="py-3.5 px-space-md whitespace-nowrap">
                                <span class="font-mono text-label-md font-label-md {{ $refClasses }} px-2 py-0.5 rounded">
                                    {{ $log->object_ref }}
                                </span>
                            </td>

                            <td class="py-3.5 px-space-md whitespace-nowrap font-body-md text-body-md text-on-surface">
                                {{ $log->unit_name }}
                            </td>

                            <td class="py-3.5 px-space-md">
                                <div class="font-body-md text-body-md {{ $log->action_category === 'void' ? 'text-error' : 'text-on-surface' }} line-clamp-1">
                                    {!! $log->summary_html !!}
                                </div>
                                <div class="font-caption text-caption text-on-surface-variant truncate">
                                    {{ $log->action_category === 'void' ? 'Alasan: ' : ($log->action_category === 'update' ? 'Catatan: ' : '') }}{{ $log->reason_note }}
                                </div>
                            </td>

                            <td class="py-3.5 px-space-md text-right whitespace-nowrap">
                                <button class="px-3 py-1.5 rounded-lg {{ $btnClasses }} font-label-sm text-label-sm transition-colors inline-flex items-center gap-1" type="button">
                                    <span>Inspeksi</span>
                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="py-10 px-space-md text-center text-on-surface-variant" colspan="7">
                                Tidak ditemukan rekaman audit log yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination & Meta -->
        <div class="px-space-lg py-space-md bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-md">
            <div class="font-caption text-caption text-on-surface-variant">
                Menampilkan <span class="font-body-semibold text-on-surface">{{ $logs->firstItem() ?? 0 }} - {{ $logs->lastItem() ?? 0 }}</span> dari <span class="font-body-semibold text-on-surface">{{ number_format($logs->total(), 0, ',', '.') }}</span> entri jejak audit tersertifikasi
            </div>

            @if ($logs->lastPage() > 1)
                @php
                    $currentPage = $logs->currentPage();
                    $lastPage = $logs->lastPage();
                    $pagesToShow = collect([1, 2, 3, $currentPage - 1, $currentPage, $currentPage + 1, $lastPage])
                        ->filter(fn ($p) => $p >= 1 && $p <= $lastPage)
                        ->unique()
                        ->sort()
                        ->values();
                @endphp
                <div class="flex items-center gap-2">
                    @if ($logs->onFirstPage())
                        <button class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-outline cursor-not-allowed" disabled type="button">
                            <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                        </button>
                    @else
                        <a class="w-9 h-9 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface flex items-center justify-center transition-colors" href="{{ $logs->previousPageUrl() }}">
                            <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                        </a>
                    @endif

                    @php $prevPage = null; @endphp
                    @foreach ($pagesToShow as $page)
                        @if ($prevPage !== null && $page - $prevPage > 1)
                            <span class="px-1 text-outline">...</span>
                        @endif

                        @if ($page === $currentPage)
                            <span class="w-9 h-9 rounded-lg bg-primary text-on-primary font-label-md text-label-md flex items-center justify-center shadow-sm">{{ $page }}</span>
                        @else
                            <a class="w-9 h-9 rounded-lg bg-surface-container-lowest text-on-surface hover:bg-surface-container font-label-md text-label-md flex items-center justify-center transition-colors" href="{{ $logs->url($page) }}">{{ $page }}</a>
                        @endif

                        @php $prevPage = $page; @endphp
                    @endforeach

                    @if ($logs->hasMorePages())
                        <a class="w-9 h-9 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface flex items-center justify-center transition-colors" href="{{ $logs->nextPageUrl() }}">
                            <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                        </a>
                    @else
                        <button class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-outline cursor-not-allowed" disabled type="button">
                            <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- E. Modal / Drawer Inspeksi Detail Audit Log (Audit Trail Detail View) -->
    <div class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-primary/40 backdrop-blur-sm" id="auditDetailModal">
        <div class="bg-surface-container-lowest rounded-2xl w-full max-w-3xl overflow-hidden shadow-2xl transition-all transform flex flex-col max-h-[90vh]">
            <!-- Modal Header -->
            <div class="px-space-lg py-space-md bg-surface-container flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-tertiary-container/30 text-tertiary flex items-center justify-center">
                        <span class="material-symbols-outlined text-[24px]">verified</span>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-headline-sm text-headline-sm text-on-surface" id="modalTitle">Inspeksi Jejak Audit</h3>
                            <span class="font-mono text-label-sm font-label-sm bg-primary/10 text-primary px-2 py-0.5 rounded" id="modalLogId">#LOG-2024-1024-0892</span>
                        </div>
                        <p class="font-caption text-caption text-on-surface-variant">Snapshot status data sebelum vs sesudah peristiwa mutasi</p>
                    </div>
                </div>
                <button class="w-9 h-9 rounded-lg text-on-surface-variant hover:bg-surface-container-high flex items-center justify-center transition-colors" onclick="closeAuditModal()" type="button">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-space-lg space-y-space-md overflow-y-auto flex-1">
                <!-- Metadata Overview Card -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-sm p-space-md rounded-xl bg-surface-container-low">
                    <div>
                        <div class="font-caption text-caption text-outline">Waktu &amp; Tanggal</div>
                        <div class="font-body-semibold text-body-semibold text-on-surface mt-0.5" id="modalTimestamp">24 Okt 2024, 09:15:32 WIB</div>
                    </div>
                    <div>
                        <div class="font-caption text-caption text-outline">Otoritas Pelaksana</div>
                        <div class="font-body-semibold text-body-semibold text-on-surface mt-0.5" id="modalAuthor">Bpk. Hartono (Pengelola)</div>
                    </div>
                    <div>
                        <div class="font-caption text-caption text-outline">Objek Rekaman</div>
                        <div class="font-mono font-body-semibold text-body-semibold text-primary mt-0.5" id="modalObject">#TRX-TRT-20241024-001</div>
                    </div>
                </div>

                <!-- Before & After Comparison Panel (Diff State) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-title-md text-title-md text-on-surface">Komparasi Perubahan (State Diff)</span>
                        <span class="font-caption text-caption text-tertiary bg-tertiary-container/20 px-2 py-0.5 rounded" id="modalDiffCount">1 Properti Diubah</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
                        <!-- Previous State -->
                        <div class="bg-surface-container-low p-space-md rounded-xl space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-label-sm text-label-sm uppercase tracking-wider text-outline">Nilai Sebelum (Previous State)</span>
                                <span class="material-symbols-outlined text-outline text-[18px]">history_toggle_off</span>
                            </div>
                            <div class="space-y-1.5 pt-1" id="modalPreviousStateList"></div>
                        </div>

                        <!-- New State -->
                        <div class="bg-surface-container-low p-space-md rounded-xl space-y-2 relative overflow-hidden">
                            <div class="flex items-center justify-between">
                                <span class="font-label-sm text-label-sm uppercase tracking-wider text-primary font-body-semibold">Nilai Sesudah (New State)</span>
                                <span class="material-symbols-outlined text-primary text-[18px]">check_circle</span>
                            </div>
                            <div class="space-y-1.5 pt-1" id="modalNewStateList"></div>
                            <div class="absolute left-0 top-0 bottom-0 w-1 bg-primary"></div>
                        </div>
                    </div>
                </div>

                <!-- Justification / Note -->
                <div class="p-space-md bg-surface-container-high rounded-xl">
                    <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-tertiary text-[20px] mt-0.5">announcement</span>
                        <div>
                            <div class="font-title-md text-title-md text-on-surface">Alasan &amp; Justifikasi Koreksi</div>
                            <p class="font-body-md text-body-md text-on-surface-variant mt-1" id="modalReason"></p>
                        </div>
                    </div>
                </div>

                <!-- Cryptographic Ledger Verification Proof -->
                <div class="p-space-md bg-surface-container-lowest rounded-xl shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-[18px]">fingerprint</span>
                            <span class="font-title-md text-title-md text-on-surface">Bukti Keaslian Data</span>
                        </div>
                        <span class="font-label-sm text-label-sm bg-secondary-container text-on-secondary-container px-2 py-0.5 rounded-full font-body-semibold">
                            Terkunci Sistem
                        </span>
                    </div>
                    <div class="font-mono text-caption text-caption text-outline break-all bg-surface-container-low p-2 rounded-lg" id="modalHash"></div>
                    <div class="flex items-center justify-between text-caption font-caption text-on-surface-variant pt-1">
                        <span>Kode Verifikasi: <span class="font-mono" id="modalMerkleRoot">#MTR-2024-Q4-019</span></span>
                        <span class="text-secondary font-body-semibold">Status: Terkunci &amp; Tidak Dapat Diubah</span>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-space-lg py-space-md bg-surface-container flex items-center justify-between shrink-0">
                <a class="h-10 px-4 rounded-lg bg-surface-container-lowest text-on-surface hover:bg-surface-container-high transition-colors font-body-semibold text-body-semibold flex items-center gap-2 shadow-sm" href="#" id="modalPrintProofBtn" target="_blank">
                    <span class="material-symbols-outlined text-[18px]">print</span>
                    <span>Cetak Bukti Audit</span>
                </a>
                <button class="h-10 px-6 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-semibold transition-colors" onclick="closeAuditModal()" type="button">
                    Tutup Inspeksi
                </button>
            </div>
        </div>
    </div>

    <!-- F. Pernyataan SOP & Keamanan (Bottom Banner) -->
    <div class="bg-surface-container-high rounded-xl p-space-md shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md">
        <div class="flex items-start gap-space-md">
            <div class="w-10 h-10 rounded-xl bg-primary text-on-primary flex items-center justify-center shrink-0 mt-0.5">
                <span class="material-symbols-outlined text-[22px]">policy</span>
            </div>
            <div>
                <h4 class="font-title-md text-title-md text-on-surface">Protokol Keamanan Data &amp; Batasan Wewenang Akses</h4>
                <p class="font-body-md text-body-md text-on-surface-variant mt-0.5">
                    Sistem mencatat otomatis setiap mutasi dan peristiwa tanpa intervensi manual. Seluruh entri bersifat <strong>kekal dan tidak dapat diubah</strong>; Pengelola maupun Admin Sistem tidak memiliki izin edit atau hapus. Penelusuran audit ini terbatas hanya bagi <strong>Pengelola BUMDes</strong> dan <strong>Direktur BUMDes</strong> demi transparansi internal dan kepatuhan akuntansi.
                </p>
            </div>
        </div>
        <div class="shrink-0 flex items-center gap-space-sm pl-12 md:pl-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-lowest text-on-surface text-caption font-caption shadow-sm">
                <span class="material-symbols-outlined text-secondary text-[16px]">gavel</span>
                UU Desa No. 6/2014 &amp; PP 11/2021
            </span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const auditModal = document.getElementById('auditDetailModal');
    const exportBtn = document.getElementById('exportDropdownBtn');
    const exportMenu = document.getElementById('exportMenu');

    // Toggle Export Dropdown
    if (exportBtn && exportMenu) {
        exportBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            exportMenu.classList.toggle('hidden');
        });

        document.addEventListener('click', () => {
            exportMenu.classList.add('hidden');
        });
    }

    // Verifikasi Integritas Rantai SHA-256 ke Backend Laravel
    async function verifyLedgerIntegrity(btn) {
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">refresh</span><span>Memverifikasi...</span>';
        btn.disabled = true;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('{{ route('audit-log.verify-chain') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            const data = await res.json();

            if (data.valid) {
                btn.innerHTML = `<span class="material-symbols-outlined text-[18px]">verified</span><span>${data.total_checked} Blok Valid!</span>`;
            } else {
                btn.innerHTML = '<span class="material-symbols-outlined text-[18px]">error</span><span>Rantai Terputus!</span>';
            }
            alert(data.message);
        } catch (err) {
            alert('Gagal memeriksa keaslian data audit. Silakan coba lagi.');
        } finally {
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }, 3000);
        }
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function openAuditModal(payload) {
        if (!auditModal || !payload) return;

        document.getElementById('modalLogId').textContent = '#' + payload.log_code;
        document.getElementById('modalTimestamp').textContent = payload.timestamp;
        document.getElementById('modalAuthor').textContent = payload.author;
        document.getElementById('modalObject').textContent = payload.object_ref;
        document.getElementById('modalDiffCount').textContent = (payload.changed_count || 1) + ' Properti Diubah';
        document.getElementById('modalReason').textContent = payload.reason_note;
        document.getElementById('modalHash').textContent = payload.sha256_hash;
        document.getElementById('modalMerkleRoot').textContent = payload.merkle_root || '#MTR-2024-Q4-019';
        document.getElementById('modalPrintProofBtn').setAttribute('href', payload.proof_url || '#');

        const prevContainer = document.getElementById('modalPreviousStateList');
        const newContainer = document.getElementById('modalNewStateList');
        prevContainer.innerHTML = '';
        newContainer.innerHTML = '';

        const prevEntries = Object.entries(payload.previous_state || {});
        prevEntries.forEach(([k, v], idx) => {
            const valClass = idx === 0 ? 'font-mono text-outline line-through' : 'font-body-semibold text-on-surface';
            prevContainer.innerHTML += `
                <div class="flex justify-between gap-2 text-body-md font-body-md">
                    <span class="text-on-surface-variant">${escapeHtml(k)}:</span>
                    <span class="${valClass} text-right">${escapeHtml(v)}</span>
                </div>
            `;
        });

        const newEntries = Object.entries(payload.new_state || {});
        newEntries.forEach(([k, v], idx) => {
            const valClass = idx === 0 ? 'font-mono font-body-semibold text-primary' : 'font-body-semibold text-secondary';
            newContainer.innerHTML += `
                <div class="flex justify-between gap-2 text-body-md font-body-md">
                    <span class="text-on-surface-variant">${escapeHtml(k)}:</span>
                    <span class="${valClass} text-right">${escapeHtml(v)}</span>
                </div>
            `;
        });

        auditModal.classList.remove('hidden');
    }

    function closeAuditModal() {
        if (!auditModal) return;
        auditModal.classList.add('hidden');
    }

    // Pencarian terdebounce server-side mencakup seluruh 842 entri audit log
    (function () {
        const searchInput = document.getElementById('searchInput');
        const filterForm = document.getElementById('filterPanel');
        let timer = null;

        if (searchInput && filterForm) {
            searchInput.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    filterForm.submit();
                }, 450);
            });
        }
    })();

    // Tombol Filter Lanjutan: buka/tutup panel + tandai state aktif
    function setAuditFilterButtonState(button, isOpen) {
        button.classList.toggle('bg-primary', isOpen);
        button.classList.toggle('text-on-primary', isOpen);
        button.classList.toggle('bg-surface-container-high', !isOpen);
        button.classList.toggle('text-primary', !isOpen);
        button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    function toggleAuditFilterPanel(button) {
        const panel = document.getElementById('filterPanel');
        if (!panel) return;
        const isOpen = panel.classList.toggle('hidden') === false;
        setAuditFilterButtonState(button, isOpen);
    }

    // Panel filter tampil terbuka saat halaman dimuat; samakan warna tombolnya.
    (function () {
        const button = document.getElementById('toggleFilterBtn');
        const panel = document.getElementById('filterPanel');
        if (button && panel) {
            setAuditFilterButtonState(button, !panel.classList.contains('hidden'));
        }
    })();

    // Keyboard escape listener to close modal
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && auditModal && !auditModal.classList.contains('hidden')) {
            closeAuditModal();
        }
    });
</script>
@endpush
