<div id="modal-audit-log" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-on-surface/50 backdrop-blur-xs p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden">
        <div class="px-6 py-4 bg-primary text-on-primary flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">history_edu</span>
                <h3 class="font-title-md text-title-md">Audit Log Lengkap (Immutable Ledger) — {{ $transaksi->nomor_transaksi }}</h3>
            </div>
            <button onclick="closeModal('modal-audit-log')" class="text-primary-fixed hover:text-on-primary" type="button">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="p-6 max-h-[70vh] overflow-y-auto space-y-3">
            @foreach($transaksi->auditLogs as $log)
                <div class="p-4 rounded-xl bg-surface-container-low space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-primary text-on-primary font-mono text-[11px] font-semibold">
                                {{ $log->aksi }}
                            </span>
                            <span class="font-body-semibold text-body-semibold text-on-surface">{{ $log->judul }}</span>
                        </div>
                        <span class="font-caption text-caption text-outline">
                            {{ $log->waktu_kejadian->translatedFormat('d M Y, H:i:s') }} WIB
                        </span>
                    </div>

                    <div class="font-caption text-caption text-on-surface-variant">
                        Aktor: <strong class="text-on-surface">{{ $log->aktor_nama }}</strong> ({{ $log->aktor_peran }} • {{ $log->aktor_kode ?? '-' }})
                    </div>

                    @if($log->catatan)
                        <p class="font-body-md text-body-md text-on-surface bg-surface-container-lowest p-2.5 rounded-lg">
                            {{ $log->catatan }}
                        </p>
                    @endif

                    @if($log->data_lama || $log->data_baru)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1 text-[11px] font-mono">
                            @if($log->data_lama)
                                <div class="p-2 rounded bg-error-container/30 text-on-surface-variant overflow-x-auto">
                                    <span class="font-bold text-error block mb-1">Data Sebelum:</span>
                                    <pre class="whitespace-pre-wrap">{{ json_encode($log->data_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @endif
                            @if($log->data_baru)
                                <div class="p-2 rounded bg-secondary-container/40 text-on-surface-variant overflow-x-auto">
                                    <span class="font-bold text-primary block mb-1">Data Sesudah / Tercatat:</span>
                                    <pre class="whitespace-pre-wrap">{{ json_encode($log->data_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="px-6 py-3 bg-surface-container-lowest flex items-center justify-between">
            <span class="font-caption text-caption text-outline flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px] text-primary">lock</span>
                Log bersifat abadi dan tidak dapat dimodifikasi.
            </span>
            <button type="button" onclick="closeModal('modal-audit-log')"
                    class="h-10 px-5 rounded-lg bg-primary text-on-primary font-body-semibold text-body-md">
                Tutup
            </button>
        </div>
    </div>
</div>
