<div id="modal-create" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-on-surface/50 backdrop-blur-xs p-4">
    <div class="bg-surface-container-lowest rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 bg-primary text-on-primary flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">add_circle</span>
                <h3 class="font-title-md text-title-md">Catat Transaksi Kas Baru</h3>
            </div>
            <button onclick="closeModal('modal-create')" class="text-primary-fixed hover:text-on-primary" type="button">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <form action="{{ route('transaksi-keuangan.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Tanggal &amp; Waktu</label>
                    <input type="datetime-local" name="tanggal_transaksi" value="{{ now()->format('Y-m-d\TH:i') }}" required
                           class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">
                </div>
                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Jenis Arus Kas</label>
                    <select name="jenis_arus" required class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">
                        <option value="in">Pemasukan (+)</option>
                        <option value="out">Pengeluaran (-)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Unit Usaha</label>
                    <select name="unit_usaha_id" required class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">
                        @foreach($unitUsahas as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Kategori Kode Akun</label>
                    <select name="akun_keuangan_id" required class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none">
                        @foreach($akunKeuangans as $akun)
                            <option value="{{ $akun->id }}">{{ $akun->label_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Nominal Transaksi (Rp)</label>
                <input type="number" name="nominal" min="100" step="100" placeholder="Contoh: 1500000" required
                       class="w-full h-10 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-semibold text-body-md focus:outline-none">
            </div>

            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1">Uraian / Keterangan Bukti Kas</label>
                <textarea name="uraian" rows="3" required placeholder="Tuliskan rincian transaksi secara jelas sesuai bukti kas..."
                          class="w-full p-3 rounded-lg bg-surface-container-low text-on-surface text-body-md focus:outline-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modal-create')"
                        class="h-10 px-4 rounded-lg bg-surface-container-high text-on-surface font-body-semibold text-body-md">
                    Batal
                </button>
                <button type="submit"
                        class="h-10 px-5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-body-semibold text-body-md shadow-sm">
                    Simpan Transaksi
                </button>
            </div>
        </form>
    </div>
</div>
