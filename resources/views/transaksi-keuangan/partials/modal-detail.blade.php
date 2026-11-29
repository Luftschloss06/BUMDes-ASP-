<div id="modal-detail" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-on-surface/50 backdrop-blur-xs p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 bg-primary-container text-on-primary flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                <h3 class="font-title-md text-title-md">Detail &amp; Audit Trail Transaksi</h3>
            </div>
            <button onclick="closeModal('modal-detail')" class="text-on-primary-container hover:text-on-primary" type="button">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-outline-variant/40">
                <div>
                    <span class="font-caption text-caption text-outline block">Nomor Transaksi</span>
                    <span id="detail-nomor" class="font-headline-sm text-headline-sm text-primary font-bold"></span>
                </div>
                <span id="detail-status"></span>
            </div>

            <div class="grid grid-cols-2 gap-3 text-body-md">
                <div>
                    <span class="font-caption text-caption text-outline block">Waktu Pencatatan</span>
                    <span id="detail-tanggal" class="font-body-semibold text-on-surface"></span>
                </div>
                <div>
                    <span class="font-caption text-caption text-outline block">Unit Usaha</span>
                    <span id="detail-unit" class="font-body-semibold text-on-surface"></span>
                </div>
                <div>
                    <span class="font-caption text-caption text-outline block">Jenis &amp; Kode Akun</span>
                    <span id="detail-jenis" class="font-body-semibold text-on-surface block"></span>
                    <span id="detail-akun" class="font-caption text-caption text-on-surface-variant"></span>
                </div>
                <div>
                    <span class="font-caption text-caption text-outline block">Nominal</span>
                    <span id="detail-nominal" class="font-headline-sm text-headline-sm text-primary font-bold"></span>
                </div>
            </div>

            <div class="p-3 rounded-lg bg-surface-container-low">
                <span class="font-caption text-caption text-outline block mb-1">Uraian / Keterangan</span>
                <p id="detail-uraian" class="font-body-md text-on-surface"></p>
            </div>

            <div id="detail-void-info" class="hidden p-3 rounded-lg bg-error-container/60 text-on-error-container">
                <span class="font-label-sm font-semibold block">Catatan Pembatalan (Void Audit):</span>
                <p id="detail-void-reason" class="font-caption mt-0.5"></p>
            </div>

            <div>
                <span class="font-caption text-caption text-outline block">Pencatat</span>
                <span id="detail-pencatat" class="font-body-semibold text-on-surface"></span>
            </div>

            <div>
                <span class="font-label-sm text-label-sm text-on-surface-variant block mb-1.5">Riwayat Audit Log</span>
                <ul id="detail-audit-logs" class="space-y-2 max-h-36 overflow-y-auto"></ul>
            </div>

            <div class="flex justify-end pt-2">
                <button type="button" onclick="closeModal('modal-detail')"
                        class="h-10 px-5 rounded-lg bg-primary text-on-primary font-body-semibold text-body-md">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
