<div id="modal-edit" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-on-surface/50 backdrop-blur-xs p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 bg-primary text-on-primary flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">edit_note</span>
                <h3 class="font-title-md text-title-md">Edit / Koreksi Transaksi ({{ $transaksi->nomor_transaksi }})</h3>
            </div>
            <button onclick="closeModal('modal-edit')" class="text-primary-fixed hover:text-on-primary" type="button">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <form action="{{ route('transaksi-keuangan.koreksi.update', $transaksi->nomor_transaksi) }}" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Unit Usaha BUMDes</label>
                    <select name="unit_usaha_id" required class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">
                        @foreach($unitUsahas as $unit)
                            <option value="{{ $unit->id }}" {{ $transaksi->unit_usaha_id === $unit->id ? 'selected' : '' }}>
                                {{ $unit->nama_unit }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Metode Pembayaran</label>
                    <input type="text" name="metode_pembayaran" value="{{ $transaksi->metode_pembayaran }}" required
                           class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Kategori Akun Akuntansi</label>
                    <select name="akun_keuangan_id" required class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">
                        @foreach($akunKeuangans as $akun)
                            <option value="{{ $akun->id }}" {{ $transaksi->akun_keuangan_id === $akun->id ? 'selected' : '' }}>
                                {{ $akun->label_lengkap }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Nominal (Rp)</label>
                    <input type="number" name="nominal" value="{{ (int) $transaksi->nominal }}" min="100" required
                           class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-semibold text-body-md focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Entitas Pelanggan / Warga</label>
                <input type="text" name="pelanggan_nama" value="{{ $transaksi->pelanggan_nama }}"
                       class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">
            </div>

            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Keterangan / Catatan Transaksi</label>
                <textarea name="uraian" rows="2" required
                          class="w-full p-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">{{ $transaksi->uraian }}</textarea>
            </div>

            <div class="p-3 rounded-lg bg-tertiary-fixed/40">
                <label class="block font-label-sm text-label-sm text-tertiary font-semibold mb-1">
                    Berita Acara / Alasan Koreksi (Wajib Audit Log) <span class="text-error">*</span>
                </label>
                <textarea name="alasan_koreksi" rows="2" required minlength="10"
                          placeholder="Tuliskan alasan koreksi secara rinci untuk dicatat di Immutable Audit Ledger..."
                          class="w-full p-2.5 rounded-lg bg-surface-container-lowest text-on-surface text-body-md focus:outline-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-edit')"
                        class="h-10 px-4 rounded-lg bg-surface-container-high text-on-surface font-body-semibold text-body-md">
                    Batal
                </button>
                <button type="submit"
                        class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-md shadow-sm">
                    Simpan Koreksi &amp; Jurnal
                </button>
            </div>
        </form>
    </div>
</div>
