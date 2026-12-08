<?php

namespace App\Services;

use App\Support\Tenant;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sumber tunggal perhitungan laporan keuangan.
 *
 * Semua angka diambil dari jurnal resmi (`jurnal` + `jurnal_detail`) yang
 * terhubung ke transaksi berstatus aktif. Dengan demikian Laporan Laba Rugi,
 * Dashboard Direktur, dan ekspor memakai definisi yang sama sehingga tidak
 * ada selisih antar-halaman (K2 / US04 AC7-AC8 / US05 AC4).
 */
class LaporanKeuanganService
{
    private ?int $bumdesId;

    public function __construct(?int $bumdesId = null)
    {
        $this->bumdesId = $bumdesId ?? Tenant::id();
    }

    /**
     * Unit usaha milik tenant aktif.
     */
    public function units(): Collection
    {
        $query = DB::table('unit_usaha as u')
            ->leftJoin('jenis_usaha as j', 'j.jenis_usaha_id', '=', 'u.jenis_usaha_id')
            ->orderBy('u.unit_usaha_id');

        if ($this->bumdesId !== null) {
            $query->where('u.bumdes_id', $this->bumdesId);
        }

        return $query->get([
            'u.unit_usaha_id as id',
            'u.nama_unit',
            'u.status',
            'j.nama_jenis',
        ]);
    }

    /**
     * Pilihan filter unit: 'all' + id unit sebagai string.
     *
     * @return array<string, string>
     */
    public function unitOptions(bool $withCategory = true): array
    {
        $units = $this->units();
        $options = ['all' => 'Semua Unit Usaha (' . $units->count() . ')'];

        foreach ($units as $unit) {
            $label = $unit->nama_unit;

            if ($withCategory && $unit->nama_jenis) {
                $label .= ' (' . $unit->nama_jenis . ')';
            }

            $options[(string) $unit->id] = $label;
        }

        return $options;
    }

    /**
     * Tanggal transaksi terakhir sebagai jangkar periode default.
     */
    public function latestAnchor(): Carbon
    {
        $query = DB::table('transaksi');

        if ($this->bumdesId !== null) {
            $query->where('bumdes_id', $this->bumdesId);
        }

        $latest = $query->max('tanggal');

        return $latest ? Carbon::parse($latest)->startOfDay() : Carbon::now()->startOfDay();
    }

    /**
     * Ringkasan laba rugi per akun dan per unit.
     *
     * @return array{
     *   pendapatan_items: array<int, array{kode: string, uraian: string, unit_key: string, unit_nama: string, jumlah: float}>,
     *   beban_items: array<int, array{kode: string, uraian: string, unit_key: string, unit_nama: string, jumlah: float}>,
     *   total_pendapatan: float,
     *   total_beban: float,
     *   laba_bersih: float,
     *   jumlah_jurnal: int,
     *   unit_agg: array<int, array{id: int, nama: string, pendapatan: float, beban: float, laba: float}>,
     *   jumlah_jurnal_seimbang: int,
     *   total_jurnal_diperiksa: int
     * }
     */
    public function labaRugi(?int $unitId, CarbonInterface $start, CarbonInterface $end): array
    {
        $start = Carbon::parse($start)->startOfDay();
        $end = Carbon::parse($end)->endOfDay();

        $rows = $this->jurnalQuery($start, $end, $unitId)
            ->selectRaw('
                a.akun_id,
                a.kode_akun,
                a.nama_akun,
                ka.nama_kategori,
                u.unit_usaha_id,
                u.nama_unit,
                SUM(jd.debit) AS total_debit,
                SUM(jd.kredit) AS total_kredit
            ')
            ->groupBy('a.akun_id', 'a.kode_akun', 'a.nama_akun', 'ka.nama_kategori', 'u.unit_usaha_id', 'u.nama_unit')
            ->orderBy('a.kode_akun')
            ->get();

        $pendapatanItems = [];
        $bebanItems = [];
        $unitAgg = [];

        foreach ($rows as $row) {
            $debit = (float) $row->total_debit;
            $kredit = (float) $row->total_kredit;
            $kategori = (string) $row->nama_kategori;

            if ($kategori === 'Pendapatan') {
                $jumlah = $kredit - $debit;
                $bucket = 'pendapatan';
            } elseif ($kategori === 'Beban') {
                $jumlah = $debit - $kredit;
                $bucket = 'beban';
            } else {
                continue;
            }

            if (abs($jumlah) < 0.005) {
                continue;
            }

            $rowUnitId = (int) $row->unit_usaha_id;

            if (! isset($unitAgg[$rowUnitId])) {
                $unitAgg[$rowUnitId] = [
                    'id' => $rowUnitId,
                    'nama' => (string) $row->nama_unit,
                    'pendapatan' => 0.0,
                    'beban' => 0.0,
                    'laba' => 0.0,
                ];
            }

            $unitAgg[$rowUnitId][$bucket] += $jumlah;

            $item = [
                'kode' => (string) $row->kode_akun,
                'uraian' => (string) $row->nama_akun,
                'unit_key' => (string) $rowUnitId,
                'unit_nama' => (string) $row->nama_unit,
                'jumlah' => $jumlah,
            ];

            if ($bucket === 'pendapatan') {
                $pendapatanItems[] = $item;
            } else {
                $bebanItems[] = $item;
            }
        }

        foreach ($unitAgg as &$agg) {
            $agg['laba'] = $agg['pendapatan'] - $agg['beban'];
        }
        unset($agg);

        uasort($unitAgg, static fn (array $a, array $b): int => $b['laba'] <=> $a['laba']);

        $totalPendapatan = array_sum(array_column($pendapatanItems, 'jumlah'));
        $totalBeban = array_sum(array_column($bebanItems, 'jumlah'));

        $jumlahJurnal = (int) $this->jurnalQuery($start, $end, $unitId)
            ->distinct()
            ->count('j.jurnal_id');

        [$seimbang, $diperiksa] = $this->balanceCheck($start, $end, $unitId);

        return [
            'pendapatan_items' => $pendapatanItems,
            'beban_items' => $bebanItems,
            'total_pendapatan' => $totalPendapatan,
            'total_beban' => $totalBeban,
            'laba_bersih' => $totalPendapatan - $totalBeban,
            'jumlah_jurnal' => $jumlahJurnal,
            'unit_agg' => array_values($unitAgg),
            'jumlah_jurnal_seimbang' => $seimbang,
            'total_jurnal_diperiksa' => $diperiksa,
        ];
    }

    /**
     * Tren pendapatan/beban/laba beberapa bulan terakhir berakhir di $end.
     *
     * @return array<int, array{key: string, bulan: string, label: string, pendapatan: float, beban: float, laba: float, active: bool}>
     */
    public function trenBulanan(?int $unitId, CarbonInterface $end, int $bulan = 6): array
    {
        $end = Carbon::parse($end);
        $start = $end->copy()->startOfMonth()->subMonthsNoOverflow($bulan - 1)->startOfMonth();
        $endOfRange = $end->copy()->endOfMonth();

        $rows = $this->jurnalQuery($start, $endOfRange, $unitId)
            ->selectRaw("
                DATE_FORMAT(j.tanggal, '%Y-%m') AS periode,
                SUM(CASE WHEN ka.nama_kategori = 'Pendapatan' THEN jd.kredit - jd.debit ELSE 0 END) AS pendapatan,
                SUM(CASE WHEN ka.nama_kategori = 'Beban' THEN jd.debit - jd.kredit ELSE 0 END) AS beban
            ")
            ->groupBy(DB::raw("DATE_FORMAT(j.tanggal, '%Y-%m')"))
            ->get()
            ->keyBy('periode');

        $result = [];

        for ($i = 0; $i < $bulan; $i++) {
            $month = $start->copy()->addMonthsNoOverflow($i);
            $key = $month->format('Y-m');
            $row = $rows->get($key);

            $pendapatan = (float) ($row->pendapatan ?? 0);
            $beban = (float) ($row->beban ?? 0);

            $result[] = [
                'key' => $key,
                'bulan' => $month->copy()->translatedFormat('M'),
                'label' => $month->copy()->translatedFormat('M Y'),
                'pendapatan' => $pendapatan,
                'beban' => $beban,
                'laba' => $pendapatan - $beban,
                'active' => $month->isSameMonth($end),
            ];
        }

        return $result;
    }

    /**
     * Kontribusi laba per unit dalam format siap tampil.
     *
     * Persentase dihitung terhadap total laba positif unit, sehingga donut
     * selalu berjumlah 100% meskipun ada unit yang sedang merugi.
     *
     * @param array<int, array{id: int, nama: string, pendapatan: float, beban: float, laba: float}> $unitAgg
     * @return array<int, array{nama: string, nominal: float, persentase: float, dot_color: string, bar_color: string, text_color: string}>
     */
    public function kontribusiUnit(array $unitAgg): array
    {
        $palette = [
            ['dot' => 'bg-primary', 'bar' => 'bg-primary', 'text' => 'text-primary'],
            ['dot' => 'bg-secondary', 'bar' => 'bg-secondary', 'text' => 'text-secondary'],
            ['dot' => 'bg-tertiary-fixed-dim', 'bar' => 'bg-tertiary-container', 'text' => 'text-on-surface-variant'],
            ['dot' => 'bg-outline', 'bar' => 'bg-outline', 'text' => 'text-on-surface-variant'],
            ['dot' => 'bg-secondary-fixed-dim', 'bar' => 'bg-secondary-fixed-dim', 'text' => 'text-on-surface-variant'],
        ];

        $positiveTotal = 0.0;
        foreach ($unitAgg as $agg) {
            if ($agg['laba'] > 0) {
                $positiveTotal += $agg['laba'];
            }
        }

        $items = [];

        foreach (array_values($unitAgg) as $index => $agg) {
            if (abs($agg['pendapatan']) < 0.005 && abs($agg['beban']) < 0.005) {
                continue;
            }

            $persentase = $positiveTotal > 0 && $agg['laba'] > 0
                ? round(($agg['laba'] / $positiveTotal) * 100, 1)
                : 0.0;

            $color = $palette[$index % count($palette)];

            $items[] = [
                'nama' => $agg['nama'],
                'nominal' => $agg['laba'],
                'persentase' => $persentase,
                'dot_color' => $color['dot'],
                'bar_color' => $color['bar'],
                'text_color' => $color['text'],
            ];
        }

        return $items;
    }

    /**
     * Jumlah transaksi aktif pada periode.
     */
    public function jumlahTransaksi(?int $unitId, CarbonInterface $start, CarbonInterface $end): int
    {
        $query = DB::table('transaksi')
            ->where('status', 'aktif')
            ->whereBetween('tanggal', [
                Carbon::parse($start)->toDateString(),
                Carbon::parse($end)->toDateString(),
            ]);

        if ($this->bumdesId !== null) {
            $query->where('bumdes_id', $this->bumdesId);
        }

        if ($unitId !== null) {
            $query->where('unit_usaha_id', $unitId);
        }

        return (int) $query->count();
    }

    /**
     * Transaksi bernilai besar untuk pengawasan direksi.
     */
    public function transaksiSignifikan(
        ?int $unitId,
        CarbonInterface $start,
        CarbonInterface $end,
        float $ambang = 3000000,
        int $limit = 6
    ): Collection {
        $query = DB::table('transaksi as t')
            ->join('unit_usaha as u', 'u.unit_usaha_id', '=', 't.unit_usaha_id')
            ->where('t.status', 'aktif')
            ->where('t.jumlah', '>', $ambang)
            ->whereBetween('t.tanggal', [
                Carbon::parse($start)->toDateString(),
                Carbon::parse($end)->toDateString(),
            ])
            ->orderByDesc('t.tanggal')
            ->orderByDesc('t.transaksi_id')
            ->limit($limit);

        if ($this->bumdesId !== null) {
            $query->where('t.bumdes_id', $this->bumdesId);
        }

        if ($unitId !== null) {
            $query->where('t.unit_usaha_id', $unitId);
        }

        return $query->get([
            't.transaksi_id',
            't.nomor_transaksi',
            't.tanggal',
            't.unit_usaha_id',
            't.jenis',
            't.jumlah',
            't.keterangan',
            'u.nama_unit',
        ]);
    }

    /**
     * Entri audit log terbaru untuk tenant aktif.
     */
    public function auditTerbaru(?int $unitId = null, int $limit = 5): Collection
    {
        $query = DB::table('audit_log as al')
            ->leftJoin('pengguna as p', 'p.pengguna_id', '=', 'al.pengguna_id')
            ->leftJoin('unit_usaha as u', 'u.unit_usaha_id', '=', 'al.unit_usaha_id')
            ->orderByDesc('al.waktu')
            ->orderByDesc('al.audit_id')
            ->limit($limit);

        if ($this->bumdesId !== null) {
            $query->where('al.bumdes_id', $this->bumdesId);
        }

        if ($unitId !== null) {
            $query->where('al.unit_usaha_id', $unitId);
        }

        return $query->get([
            'al.audit_id',
            'al.waktu',
            'al.aksi',
            'al.entitas',
            'al.entitas_id',
            'al.nilai_sebelum',
            'al.nilai_sesudah',
            'p.nama_lengkap as pengguna_nama',
            'u.nama_unit',
        ]);
    }

    /**
     * Hitung transaksi per unit pada periode (untuk matriks dashboard).
     *
     * @return array<int, int> unit_usaha_id => jumlah
     */
    public function jumlahTransaksiPerUnit(CarbonInterface $start, CarbonInterface $end): array
    {
        $query = DB::table('transaksi')
            ->selectRaw('unit_usaha_id, COUNT(*) AS jumlah')
            ->where('status', 'aktif')
            ->whereBetween('tanggal', [
                Carbon::parse($start)->toDateString(),
                Carbon::parse($end)->toDateString(),
            ])
            ->groupBy('unit_usaha_id');

        if ($this->bumdesId !== null) {
            $query->where('bumdes_id', $this->bumdesId);
        }

        return $query->pluck('jumlah', 'unit_usaha_id')
            ->map(static fn ($value): int => (int) $value)
            ->all();
    }

    /**
     * Query dasar jurnal: normal + transaksi aktif saja.
     *
     * Jurnal pembalik dan transaksi batal tidak dihitung karena transaksi
     * pengganti (bila ada) sudah tercatat sebagai transaksi aktif tersendiri.
     */
    private function jurnalQuery(CarbonInterface $start, CarbonInterface $end, ?int $unitId): Builder
    {
        $query = DB::table('jurnal as j')
            ->join('jurnal_detail as jd', 'jd.jurnal_id', '=', 'j.jurnal_id')
            ->join('akun as a', 'a.akun_id', '=', 'jd.akun_id')
            ->join('kategori_akun as ka', 'ka.kategori_akun_id', '=', 'a.kategori_akun_id')
            ->join('transaksi as t', 't.transaksi_id', '=', 'j.transaksi_id')
            ->join('unit_usaha as u', 'u.unit_usaha_id', '=', 't.unit_usaha_id')
            ->where('j.jenis_jurnal', 'normal')
            ->where('t.status', 'aktif')
            ->whereBetween('j.tanggal', [
                Carbon::parse($start)->toDateString(),
                Carbon::parse($end)->toDateString(),
            ]);

        if ($this->bumdesId !== null) {
            $query->where('j.bumdes_id', $this->bumdesId);
        }

        if ($unitId !== null) {
            $query->where('t.unit_usaha_id', $unitId);
        }

        return $query;
    }

    /**
     * @return array{0: int, 1: int} [jumlah jurnal seimbang, total jurnal]
     */
    private function balanceCheck(CarbonInterface $start, CarbonInterface $end, ?int $unitId): array
    {
        $rows = $this->jurnalQuery($start, $end, $unitId)
            ->selectRaw('j.jurnal_id, SUM(jd.debit) AS total_debit, SUM(jd.kredit) AS total_kredit')
            ->groupBy('j.jurnal_id')
            ->get();

        $total = $rows->count();
        $seimbang = $rows->filter(
            static fn ($row): bool => abs((float) $row->total_debit - (float) $row->total_kredit) < 0.005
        )->count();

        return [$seimbang, $total];
    }
}
