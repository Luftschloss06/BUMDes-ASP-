<?php

namespace App\Http\Controllers;

use App\Models\MasterData;
use App\Models\TemplateLayananConfig;
use App\Models\UnitUsaha;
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
            'profile' => DB::table('bumdes_profiles')->first(),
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

        $config = TemplateLayananConfig::updateOrCreate(
            ['unit_usaha_id' => $validated['unit_id']],
            [
                'template_key' => $validated['selected_template'],
                'is_active' => $request->boolean('is_active'),
                'siklus_catat' => $validated['siklus_catat'],
                'jatuh_tempo' => $validated['jatuh_tempo'],
                'denda_keterlambatan' => $validated['denda_keterlambatan'],
                'invoice_format' => $validated['invoice_format'],
                'updated_by' => auth()->id(),
            ]
        );

        UnitUsaha::whereKey($validated['unit_id'])->update([
            'use_subscription_template' => $config->is_active,
            'pasang_struktur_meteran' => $config->is_active,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Konfigurasi template layanan tersimpan di server.',
                'last_saved_at' => $config->updated_at->format('d M Y, H:i') . ' WIB',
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
        $exists = MasterData::withTrashed()
            ->where('unit_usaha_id', $validated['unit_id'])
            ->where('code', $code)
            ->exists();

        if ($exists) {
            return back()->withErrors(['kode' => 'Kode golongan sudah digunakan pada unit ini.'])->withInput();
        }

        MasterData::create([
            'bumdes_code' => 'ID-5301',
            'unit_usaha_id' => $validated['unit_id'],
            'category' => 'layanan',
            'code' => $code,
            'name' => trim($validated['nama']),
            'description' => trim($validated['deskripsi']),
            'price' => $validated['tarif'],
            'unit' => 'm³',
            'service_fee' => $validated['tarif'],
            'admin_fee' => $validated['beban_adm'],
            'billing_cycle' => 'Bulanan',
            'status' => 'active',
            'is_draft' => $validated['status'] !== 'Aktif',
            'extra_metadata' => ['skema' => trim($validated['skema']), 'label_status' => $validated['status']],
            'created_by' => auth()->id(),
        ]);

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
            'BUMDes: ' . (DB::table('bumdes_profiles')->value('nama_bumdes') ?: 'Belum diatur'),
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
            'template_key' => $config?->template_key ?: 'pam',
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
        return DB::table('master_data')->where('unit_usaha_id', $unit->id)->where('category', 'pelanggan')->where('status', 'active')->count();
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
