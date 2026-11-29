<div id="modal-attachment" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-on-surface/70 backdrop-blur-xs p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-xl overflow-hidden">
        <div class="px-6 py-4 bg-primary-container text-on-primary flex items-center justify-between">
            <div class="flex items-center gap-2 truncate">
                <span class="material-symbols-outlined text-[20px]">receipt</span>
                <h3 class="font-title-md text-title-md truncate">{{ $transaksi->lampiran_nama ?? 'STRUK-PAM-20241024-001.jpg' }}</h3>
            </div>
            <button onclick="closeModal('modal-attachment')" class="text-on-primary-container hover:text-on-primary" type="button">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="p-6 bg-surface-container-low flex flex-col items-center justify-center">
            <img alt="Bukti Fisik Transaksi"
                 class="max-h-[65vh] w-auto rounded-lg shadow-md border border-outline-variant/40"
                 src="{{ asset($transaksi->lampiran_path ?? 'images/struk-pam-sample.svg') }}"/>
            <span class="font-caption text-caption text-on-surface-variant mt-3">
                {{ $transaksi->lampiran_keterangan }} • {{ $transaksi->lampiran_validasi }}
            </span>
        </div>

        <div class="px-6 py-3 bg-surface-container-lowest flex items-center justify-end gap-2">
            <a href="{{ route('transaksi-keuangan.lampiran.download', $transaksi->nomor_transaksi) }}"
               class="inline-flex items-center gap-1.5 h-10 px-4 rounded-lg bg-surface-container-high text-on-surface font-body-semibold text-body-md hover:bg-surface-container-highest">
                <span class="material-symbols-outlined text-[18px]">download</span>
                <span>Unduh Berkas</span>
            </a>
            <button type="button" onclick="closeModal('modal-attachment')"
                    class="h-10 px-5 rounded-lg bg-primary text-on-primary font-body-semibold text-body-md">
                Tutup
            </button>
        </div>
    </div>
</div>
