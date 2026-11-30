<div id="modal-void" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-on-surface/50 backdrop-blur-xs p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 bg-error text-on-error flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">cancel</span>
                <h3 class="font-title-md text-title-md">Batalkan Transaksi (Void Jurnal)</h3>
            </div>
            <button onclick="closeModal('modal-void')" class="text-on-error/80 hover:text-on-error" type="button">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <form action="{{ route('transaksi-keuangan.detail.void', $transaksi->nomor_transaksi) }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Kategori Alasan <span class="text-error">*</span></label>
                <select name="cancellation_reason" required class="w-full p-3 rounded-lg bg-surface-container-low text-on-surface">
                    <option value="dobel_entri">Kesalahan Nominal / Dobel Entri</option>
                    <option value="kuitansi_batal">Kuitansi Fisik Dibatalkan</option>
                    <option value="salah_unit">Salah Unit Usaha / Akun COA</option>
                    <option value="lainnya">Alasan Lainnya</option>
                </select>
            </div>
            <div class="p-3 rounded-lg bg-error-container/40 text-on-surface">
                <div class="flex justify-between items-center">
                    <span class="font-body-semibold text-error">{{ $transaksi->nomor_transaksi }}</span>
                    <span class="font-body-semibold text-on-surface">{{ $transaksi->nominal_rupiah }}</span>
                </div>
                <p class="font-caption text-caption text-on-surface-variant mt-1">{{ $transaksi->uraian }}</p>
            </div>

            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">
                    Berita Acara Alasan Pembatalan <span class="text-error">*</span>
                </label>
                <textarea name="cancellation_notes" rows="3" required minlength="20"
                          placeholder="Contoh: Koreksi duplikasi input setoran warga RT 02 oleh kasir loket."
                          class="w-full p-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none"></textarea>
                <p class="font-caption text-caption text-outline mt-1">
                    Tidak ada penghapusan permanen (<em>hard delete</em>). Pembatalan hanya menandai status batal pada jurnal {{ $transaksi->nomor_jurnal }}.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-void')"
                        class="h-10 px-4 rounded-lg bg-surface-container-high text-on-surface font-body-semibold text-body-md">
                    Tutup
                </button>
                <button type="submit"
                        class="h-10 px-5 rounded-lg bg-error hover:bg-on-error-container text-on-error font-body-semibold text-body-md shadow-sm">
                    Konfirmasi Batalkan
                </button>
            </div>
        </form>
    </div>
</div>
