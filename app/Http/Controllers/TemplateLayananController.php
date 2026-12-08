<?php

namespace App\Http\Controllers;

use App\Models\MasterData;
use App\Models\ProdukLayanan;
use App\Models\TemplateLayanan;
use App\Models\TemplateLayananConfig;
use App\Models\UnitTemplate;
use App\Models\UnitUsaha;
use App\Support\AuditTrail;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TemplateLayananController extends Controller
{
    public function index(Request $request): View
    {
        $units = UnitUsaha::where('status', 'aktif')->orderBy('id')->get();
        $unit = $this->selectedUnit($request, $units);
        $configModel = TemplateLayananConfig::where('unit_usaha_id', $unit->id)->first();
        $config = $this->configPayload($configModel, $unit);
        $selectedTemplate = (string) $request->input('template', $config['template_key']);
        $selectedTemplate = array_key_exists($selectedTemplate, $this->templateNames()) ? $selectedTemplate : $config['template_key'];

        return view('layanan.template', [
            'selectedTemplate' => $selectedTemplate,
            'selectedTemplateName' => $this->templateNames()[$selectedTemplate],
            'config' => $config,
            'unit' => $unit,
            'units' => $units,
            'profile' => DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->first(),
            'customerCount' => $this->customerCount($unit),
            'currentYear' => now()->year,
            'katalogTemplate' => $this->katalogTemplate(),
            'siklusOptions' => [
                'Tanggal 1 s.d. 10 setiap bulan',
                'Tanggal 5 s.d. 15 setiap bulan',
                'Tanggal 20 s.d. Akhir bulan',
            ],
            'jatuhTempoOptions' => [
                'Tanggal 15 setiap bulan',
                'Tanggal 20 setiap bulan',
                'Tanggal 25 setiap bulan',
                'Akhir Bulan Kalender',
            ],
            'tarifList' => $this->tarifList($unit),
            'workflowSteps' => $this->workflowSteps(),
        ]);
    }

    public function simpan(Request $request)
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:unit_usahas,id'],
            'selected_template' => ['required', 'string', Rule::in(array_keys($this->templateNames()))],
            'is_active' => ['nullable'],
            'siklus_catat' => ['required', 'string', 'max:120'],
            'jatuh_tempo' => ['required', 'string', 'max:120'],
            'denda_keterlambatan' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'invoice_format' => ['required', 'string', 'max:120'],
        ]);

        $bumdesId = Tenant::requireId();
        $template = TemplateLayanan::query()
            ->where('kode_template', $this->uiKeyToKode($validated['selected_template']))
            ->firstOrFail();

        if ($request->boolean('is_active')) {
            UnitTemplate::query()->updateOrCreate(
                [
                    'unit_usaha_id' => $validated['unit_id'],
                    'template_id' => $template->template_id,
                ],
                [
                    'diaktifkan_oleh' => auth()->id(),
                    'tgl_aktif' => now()->toDateString(),
                ]
            );
        } else {
            UnitTemplate::query()
                ->where('unit_usaha_id', $validated['unit_id'])
                ->where('template_id', $template->template_id)
                ->delete();
        }

        $lastSaved = now();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Konfigurasi template layanan tersimpan di server.',
                'last_saved_at' => $lastSaved->format('d M Y, H:i') . ' WIB',
            ]);
        }

        return redirect()
            ->route('template-layanan', ['unit_id' => $validated['unit_id'], 'template' => $validated['selected_template']])
            ->with('success', 'Konfigurasi template layanan tersimpan di server.');
    }

    public function tambahGolongan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:unit_usahas,id'],
            'kode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'skema' => ['required', 'string', 'max:150'],
            'tarif' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'beban_adm' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'status' => ['required', Rule::in(['Aktif', 'Khusus'])],
        ]);

        $code = strtoupper(trim($validated['kode']));
        $exists = ProdukLayanan::query()
            ->where('unit_usaha_id', $validated['unit_id'])
            ->where('kode_produk', $code)
            ->exists();

        if ($exists) {
            return back()->withErrors(['kode' => 'Kode golongan sudah digunakan pada unit ini.'])->withInput();
        }

        ProdukLayanan::create([
            'bumdes_id' => Tenant::requireId(),
            'unit_usaha_id' => $validated['unit_id'],
            'kode_produk' => $code,
            'nama_produk' => trim($validated['nama']),
            'jenis' => 'jasa',
            'satuan' => 'm³',
            'harga_standar' => $validated['tarif'],
            'status' => $validated['status'] === 'Aktif' ? 'aktif' : 'nonaktif',
        ]);

        $layananId = DB::table('produk_layanan')
            ->where('bumdes_id', Tenant::requireId())
            ->where('unit_usaha_id', $validated['unit_id'])
            ->where('kode_produk', $code)
            ->value('produk_id');

        AuditTrail::created('layanan', $layananId, [
            'kode_produk' => $code,
            'nama_produk' => trim($validated['nama']),
            'harga_standar' => (float) $validated['tarif'],
            'status' => $validated['status'] === 'Aktif' ? 'aktif' : 'nonaktif',
        ], (int) $validated['unit_id']);

        return redirect()
            ->route('template-layanan', ['unit_id' => $validated['unit_id']])
            ->with('success', "Golongan tarif {$code} tersimpan di katalog layanan.");
    }

    public function unduhSop(Request $request)
    {
        $units = UnitUsaha::where('status', 'aktif')->orderBy('id')->get();
        $unit = $this->selectedUnit($request, $units);
        $config = TemplateLayananConfig::where('unit_usaha_id', $unit->id)->first();
        $lines = [
            'PANDUAN SOP TEMPLATE LAYANAN BERLANGGANAN',
            'BUMDes: ' . (DB::table('bumdes_profiles')->where('bumdes_code', Tenant::code())->value('nama_bumdes') ?: 'Belum diatur'),
            'Unit Usaha: ' . $unit->nama_unit,
            'Standar Validasi: Permendesa PDTT No. 3/2021',
            '',
            '1. Status template: ' . ($config?->is_active ? 'Aktif' : 'Belum diaktifkan'),
            '2. Siklus catat meter: ' . ($config?->siklus_catat ?: 'Belum diatur'),
            '3. Jatuh tempo: ' . ($config?->jatuh_tempo ?: 'Belum diatur'),
            '4. Denda keterlambatan: Rp ' . number_format((float) ($config?->denda_keterlambatan ?: 0), 0, ',', '.'),
            '5. Format invoice: ' . ($config?->invoice_format ?: 'Belum diatur'),
        ];

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="SOP_Template_Layanan.txt"',
        ]);
    }

    private function selectedUnit(Request $request, $units): UnitUsaha
    {
        abort_if($units->isEmpty(), 404, 'Belum ada unit usaha aktif.');
        $id = (int) $request->input('unit_id', $units->first()->id);
        return $units->firstWhere('id', $id) ?: $units->first();
    }

    private function configPayload(?TemplateLayananConfig $config, UnitUsaha $unit): array
    {
        return [
            'template_key' => $this->kodeToUiKey($config?->template_key),
            'is_active' => (bool) ($config?->is_active ?? false),
            'unit_usaha' => $unit->nama_unit,
            'siklus_catat' => $config?->siklus_catat ?: 'Tanggal 1 s.d. 10 setiap bulan',
            'jatuh_tempo' => $config?->jatuh_tempo ?: 'Tanggal 20 setiap bulan',
            'denda_keterlambatan' => (string) ($config?->denda_keterlambatan ?: '0'),
            'invoice_format' => $config?->invoice_format ?: 'INV-[UNIT]-[YYYYMM]-[NO_PELANGGAN]',
            'last_saved_at' => $config?->updated_at ? $config->updated_at->format('d M Y, H:i') . ' WIB' : 'Belum disimpan',
        ];
    }

    private function customerCount(UnitUsaha $unit): int
    {
        return (int) DB::table('master_data')
            ->where('unit_usaha_id', $unit->id)
            ->where('category', 'pelanggan')
            ->where('status', 'aktif')
            ->count();
    }

    /**
     * Peta kunci template UI -> kode_template pada tabel resmi.
     */
    private function uiKeyToKode(?string $key): string
    {
        return match ($key) {
            'pam' => 'AIR_BERSIH',
            'sampah' => 'INTERNET_DESA',
            'kios' => 'SEWA_ALAT_TANI',
            default => $key ?: 'AIR_BERSIH',
        };
    }

    /**
     * Peta kode_template tabel resmi -> kunci template UI.
     */
    private function kodeToUiKey(?string $kode): string
    {
        return match ($kode) {
            'AIR_BERSIH' => 'pam',
            'INTERNET_DESA' => 'sampah',
            'SEWA_ALAT_TANI' => 'kios',
            default => (string) ($kode ?: 'pam'),
        };
    }

    private function tarifList(UnitUsaha $unit): array
    {
        return MasterData::where('unit_usaha_id', $unit->id)
            ->where('category', 'layanan')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(function (MasterData $item, int $index): array {
                $metadata = $item->extra_metadata ?: [];
                $status = $metadata['label_status'] ?? ($item->is_draft ? 'Khusus' : 'Aktif');
                return [
                    'kode' => $item->code,
                    'badge_class' => ['bg-primary-fixed text-primary', 'bg-surface-container-high text-on-surface', 'bg-tertiary-fixed text-tertiary', 'bg-secondary-fixed text-on-secondary-fixed'][$index % 4],
                    'nama' => $item->name,
                    'deskripsi' => $item->description ?: '-',
                    'skema_lines' => [$metadata['skema'] ?? 'Tarif layanan'],
                    'tarif_lines' => [['nominal' => 'Rp ' . number_format((float) $item->price, 0, ',', '.'), 'note' => $item->unit ? 'per ' . $item->unit : '', 'highlight' => $index === 0]],
                    'beban_adm' => 'Rp ' . number_format((float) $item->admin_fee, 0, ',', '.'),
                    'beban_note' => $item->billing_cycle ?: 'per periode',
                    'masa_berlaku' => $item->updated_at?->format('d M Y') ?: '-',
                    'masa_note' => 'Terakhir diperbarui',
                    'status' => $status,
                    'is_striped' => $index % 2 === 1,
                ];
            })->all();
    }

    private function templateNames(): array
    {
        return ['pam' => 'Layanan Air Bersih & Saluran Pipa', 'sampah' => 'Iuran Pengelolaan Sampah Warga', 'kios' => 'Sewa Lapak & Kios Pasar Desa'];
    }

    private function katalogTemplate(): array
    {
        return [
            ['key' => 'pam', 'icon' => 'water_ph', 'nama' => 'Layanan Air Bersih & Saluran Pipa', 'deskripsi' => 'Konfigurasi catat meter dan penagihan layanan berulang.', 'tags' => ['Meteran', 'Tarif Berkala']],
            ['key' => 'sampah', 'icon' => 'delete_sweep', 'nama' => 'Iuran Pengelolaan Sampah Warga', 'deskripsi' => 'Konfigurasi iuran sanitasi berkala warga.', 'tags' => ['Iuran Flat', 'Per Dusun']],
            ['key' => 'kios', 'icon' => 'storefront', 'nama' => 'Sewa Lapak & Kios Pasar Desa', 'deskripsi' => 'Konfigurasi periode sewa dan biaya layanan kios.', 'tags' => ['Kontrak', 'Deposit']],
        ];
    }

    private function workflowSteps(): array
    {
        return [
            ['step' => 1, 'icon' => 'phone_android', 'title' => 'Catat Meter', 'desc' => 'Input angka meter sesuai siklus unit.', 'badge' => 'Data Lapangan', 'highlight' => false],
            ['step' => 2, 'icon' => 'receipt_long', 'title' => 'Terbit Tagihan', 'desc' => 'Gunakan parameter invoice tersimpan.', 'badge' => 'Parameter Aktif', 'highlight' => false],
            ['step' => 3, 'icon' => 'point_of_sale', 'title' => 'Pembayaran', 'desc' => 'Pembayaran tercatat lewat transaksi kas.', 'badge' => 'Transaksi Keuangan', 'highlight' => false],
            ['step' => 4, 'icon' => 'auto_stories', 'title' => 'Jurnal Otomatis', 'desc' => 'Pendapatan masuk ke alur akuntansi.', 'badge' => 'Jurnal', 'highlight' => false],
            ['step' => 5, 'icon' => 'query_stats', 'title' => 'Laporan', 'desc' => 'Dampak layanan terlihat di laporan.', 'badge' => 'Data Riil', 'highlight' => true],
        ];
    }
}
