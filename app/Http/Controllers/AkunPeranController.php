<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UnduhanXlsx;
use App\Models\Bumdes;
use App\Models\Pengguna;
use App\Support\AuditTrail;
use App\Support\Tenant;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AkunPeranController extends Controller
{
    use UnduhanXlsx;

    private const KAPASITAS_TENANCY = 30;
    private const PER_HALAMAN = 6;

    public function index(Request $request)
    {
        $penggunas = $this->query($request)->paginate(self::PER_HALAMAN)->withQueryString();

        $total = $this->scopedUsers()->count();
        $aktif = $this->scopedUsers()->aktif()->count();
        $dibekukan = $total - $aktif;

        $stat = [
            'total' => $total,
            'aktif' => $aktif,
            'dibekukan' => $dibekukan,
            'persen_aktif' => $total ? round($aktif / $total * 100, 1) : 0,
            'persen_beku' => $total ? round($dibekukan / $total * 100, 1) : 0,
            'kapasitas' => self::KAPASITAS_TENANCY,
        ];

        $distribusi = [
            'unit' => $this->countPeran('PENGELOLA'),
            'direktur' => $this->countPeran('DIREKTUR'),
            'pemdes' => $this->countPeran('PEMERINTAH_DESA'),
        ];

        return view('akun-peran.index', [
            'penggunas' => $penggunas,
            'stat' => $stat,
            'distribusi' => $distribusi,
            'filter' => $request->only(['q', 'peran', 'status']),
            'bumdesList' => $this->isPengelola()
                ? collect()
                : Bumdes::query()->orderBy('nama_bumdes')->get(['bumdes_id', 'kode_bumdes', 'nama_bumdes']),
        ]);
    }

    public function store(Request $request)
    {
        $jumlahAkun = $this->isPengelola()
            ? $this->scopedUsers()->count()
            : Pengguna::query()->where('bumdes_id', (int) $request->input('bumdes_id'))->count();

        if ($jumlahAkun >= self::KAPASITAS_TENANCY) {
            return back()->withErrors(['kapasitas' => 'Jumlah akun pengguna sudah mencapai batas maksimum (' . self::KAPASITAS_TENANCY . ' akun).']);
        }

        // Bersihkan awalan '@' jika pengguna mengetikkannya.
        if ($request->filled('username')) {
            $request->merge(['username' => ltrim(trim($request->username), '@')]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'digits:16'],
            'username' => ['required', 'regex:/^[a-zA-Z0-9._-]+$/', 'max:40', 'unique:pengguna,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'peran' => ['required', Rule::in($this->peranYangBoleh())],
            'bumdes_id' => $this->isPengelola()
                ? ['nullable']
                : ['required', 'integer', 'exists:bumdes,bumdes_id'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'bumdes_id.required' => 'Pilih BUMDes untuk akun ini.',
            'bumdes_id.exists' => 'BUMDes yang dipilih tidak ditemukan.',
        ]);

        $peranId = $this->peranId($data['peran']);

        $penggunaBaru = Pengguna::create([
            'bumdes_id' => $this->isPengelola() ? Tenant::id() : (int) $data['bumdes_id'],
            'peran_id' => $peranId,
            'nama_lengkap' => $data['nama'],
            'username' => $data['username'],
            'email' => $data['username'] . '@desatirta.example.id',
            'password_hash' => Hash::make($data['password']),
            'status' => $data['status'] ?? 'aktif',
        ]);

        AuditTrail::created('pengguna', $penggunaBaru->pengguna_id, [
            'nama_lengkap' => $penggunaBaru->nama_lengkap,
            'username' => $penggunaBaru->username,
            'peran' => $data['peran'],
            'status' => $penggunaBaru->status,
        ]);

        return redirect()->route('akun-peran.index')->with('sukses', 'Pengguna baru berhasil didaftarkan.');
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        $this->pastikanBolehKelola($pengguna);

        if ($request->filled('username')) {
            $request->merge(['username' => ltrim(trim($request->username), '@')]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'digits:16'],
            'username' => ['required', 'regex:/^[a-zA-Z0-9._-]+$/', 'max:40', Rule::unique('pengguna', 'username')->ignore($pengguna->pengguna_id, 'pengguna_id')],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'peran' => ['required', Rule::in($this->peranYangBoleh())],
            'bumdes_id' => $this->isPengelola()
                ? ['nullable']
                : ['required', 'integer', 'exists:bumdes,bumdes_id'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'bumdes_id.required' => 'Pilih BUMDes untuk akun ini.',
            'bumdes_id.exists' => 'BUMDes yang dipilih tidak ditemukan.',
        ]);

        $payload = [
            'nama_lengkap' => $data['nama'],
            'username' => $data['username'],
            'peran_id' => $this->peranId($data['peran']),
            'status' => $data['status'],
        ];

        if (! $this->isPengelola()) {
            $payload['bumdes_id'] = (int) $data['bumdes_id'];
        }

        if (!empty($data['password'])) {
            $payload['password_hash'] = Hash::make($data['password']);
        }

        $before = [
            'nama_lengkap' => $pengguna->nama_lengkap,
            'username' => $pengguna->username,
            'peran' => $pengguna->role,
            'status' => $pengguna->status,
        ];

        $pengguna->update($payload);

        AuditTrail::updated('pengguna', $pengguna->pengguna_id, $before, [
            'nama_lengkap' => $pengguna->nama_lengkap,
            'username' => $pengguna->username,
            'peran' => $pengguna->role,
            'status' => $pengguna->status,
        ]);

        return redirect()->route('akun-peran.index', $request->only(['q', 'peran', 'status', 'page']))
            ->with('sukses', 'Data & otorisasi pengguna ' . $pengguna->nama . ' berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Pengguna $pengguna)
    {
        $this->pastikanBolehKelola($pengguna);

        $before = ['nama_lengkap' => $pengguna->nama_lengkap, 'status' => $pengguna->status];
        $pengguna->status = $pengguna->status === 'aktif' ? 'nonaktif' : 'aktif';
        $pengguna->save();

        AuditTrail::updated('pengguna', $pengguna->pengguna_id, $before, [
            'nama_lengkap' => $pengguna->nama_lengkap,
            'status' => $pengguna->status,
        ]);

        $pesan = $pengguna->status === 'aktif'
            ? "Akses login pengguna {$pengguna->nama} telah diaktifkan kembali."
            : "Akses login pengguna {$pengguna->nama} berhasil ditangguhkan.";

        return redirect()->route('akun-peran.index', $request->only(['q', 'peran', 'status', 'page']))
            ->with('sukses', $pesan);
    }

    public function ekspor(Request $request): BinaryFileResponse|StreamedResponse
    {
        $rows = $this->query($request)->get();
        $baseName = 'akun-otorisasi-' . now()->format('Ymd');

        $headers = ['Nama', 'Username', 'Email', 'Peran', 'Status', 'Tanggal Dibuat'];

        if ($this->bisaUnduhXlsx()) {
            $writer = (new XlsxWriter('Akun & Peran'))->setWidths([30, 24, 34, 20, 14, 16]);
            $writer->addTitleRow('DAFTAR AKUN DAN PERAN', count($headers));
            $writer->addMetaRow('Dicetak', now()->format('d/m/Y H:i') . ' WIB', count($headers));
            $writer->addMetaRow('Jumlah Akun', $rows->count() . ' akun', count($headers));
            $writer->addEmptyRow();
            $writer->addHeaderRow($headers);

            foreach ($rows as $p) {
                $writer->addDataRow([
                    $p->nama,
                    '@' . $p->username,
                    $p->email,
                    $p->label_peran,
                    ucfirst($p->status),
                    optional($p->tanggal_dibuat)->format('Y-m-d') ?? '-',
                ]);
            }

            return $this->unduhXlsx($writer, $baseName . '.xlsx');
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nama', 'Username', 'Email', 'Peran', 'Status', 'Tanggal Dibuat']);
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->nama,
                    '@' . $p->username,
                    $p->email,
                    $p->label_peran,
                    ucfirst($p->status),
                    optional($p->tanggal_dibuat)->format('Y-m-d'),
                ]);
            }
            fclose($out);
        }, $baseName . '.csv', ['Content-Type' => 'text/csv']);
    }

    private function countPeran(string $kodePeran): int
    {
        return $this->scopedUsers()
            ->whereHas('peran', fn ($q) => $q->where('kode_peran', $kodePeran))
            ->count();
    }

    private function peranId(string $slug): int
    {
        $kode = Pengguna::KODE_PERAN[$slug] ?? 'PENGELOLA';

        return (int) \App\Models\Peran::query()->where('kode_peran', $kode)->value('peran_id');
    }

    private function query(Request $request)
    {
        return $this->scopedUsers()
            ->when($request->filled('q'), function ($b) use ($request) {
                $s = ltrim(trim($request->q), '@');
                $b->where(fn ($w) => $w->where('nama_lengkap', 'like', "%{$s}%")
                    ->orWhere('username', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%"));
            })
            ->when($request->filled('peran'), function ($b) use ($request) {
                $kode = Pengguna::KODE_PERAN[$request->peran] ?? null;
                if ($kode) {
                    $b->whereHas('peran', fn ($q) => $q->where('kode_peran', $kode));
                }
            })
            ->when($request->filled('status'), fn ($b) => $b->where('status', $request->status))
            ->orderBy('pengguna_id');
    }

    private function isPengelola(): bool
    {
        return auth()->user()?->role === 'pengelola';
    }

    private function scopedUsers()
    {
        $query = Pengguna::query()->with('peran');

        if ($this->isPengelola()) {
            $query->where('bumdes_id', Tenant::id());
        }

        return $query;
    }

    /**
     * Peran yang boleh dibuat atau diubah oleh pengguna yang sedang login.
     *
     * @return array<int, string>
     */
    private function peranYangBoleh(): array
    {
        return $this->isPengelola()
            ? ['direktur', 'pemdes']
            : array_keys(Pengguna::PERAN);
    }

    private function pastikanBolehKelola(Pengguna $pengguna): void
    {
        if (! $this->isPengelola()) {
            return;
        }

        abort_unless(
            (int) $pengguna->bumdes_id === Tenant::id()
                && in_array($pengguna->role, ['direktur', 'pemdes'], true),
            403,
            'Pengelola hanya dapat mengelola akun Direktur dan Pemerintah Desa pada BUMDes-nya.'
        );
    }
}
