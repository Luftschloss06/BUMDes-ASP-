<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AkunPeranController extends Controller
{
    private const KAPASITAS_TENANCY = 30;
    private const PER_HALAMAN = 6;

    public function index(Request $request)
    {
        $penggunas = $this->query($request)->paginate(self::PER_HALAMAN)->withQueryString();

        $total = Pengguna::count();
        $aktif = Pengguna::aktif()->count();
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
            'unit' => Pengguna::where('peran', 'pengelola')->count(),
            'direktur' => Pengguna::where('peran', 'direktur')->count(),
            'pemdes' => Pengguna::where('peran', 'pemdes')->count(),
        ];

        return view('akun-peran.index', [
            'penggunas' => $penggunas,
            'stat' => $stat,
            'distribusi' => $distribusi,
            'filter' => $request->only(['q', 'peran', 'status']),
        ]);
    }

    public function store(Request $request)
    {
        if (Pengguna::count() >= self::KAPASITAS_TENANCY) {
            return back()->withErrors(['kapasitas' => 'Kapasitas tenancy sudah penuh (maks. ' . self::KAPASITAS_TENANCY . ' akun).']);
        }

        // Bersihkan awalan '@' jika pengguna mengetikkannya
        if ($request->filled('username')) {
            $request->merge(['username' => ltrim(trim($request->username), '@')]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nik' => ['nullable', 'digits:16', 'unique:pengguna,nik'],
            'username' => ['required', 'regex:/^[a-zA-Z0-9._-]+$/', 'max:60', 'unique:pengguna,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'peran' => ['required', Rule::in(array_keys(Pengguna::PERAN))],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $peran = $data['peran'];

        Pengguna::create([
            'nama' => $data['nama'],
            'nik' => $data['nik'] ?: null,
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'peran' => $peran,
            'label_peran' => Pengguna::PERAN[$peran],
            'jabatan' => !empty($data['jabatan']) ? $data['jabatan'] : Pengguna::DEFAULT_JABATAN[$peran],
            'ikon' => Pengguna::IKON_PERAN[$peran],
            'status' => $data['status'] ?? 'aktif',
            'tanggal_dibuat' => now(),
        ]);

        return redirect()->route('akun-peran.index')->with('sukses', 'Pengguna baru berhasil didaftarkan ke tenancy BUMDes Tirta Mandiri.');
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        if ($request->filled('username')) {
            $request->merge(['username' => ltrim(trim($request->username), '@')]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'nik' => ['nullable', 'digits:16', Rule::unique('pengguna', 'nik')->ignore($pengguna->id)],
            'username' => ['required', 'regex:/^[a-zA-Z0-9._-]+$/', 'max:60', Rule::unique('pengguna', 'username')->ignore($pengguna->id)],
            'peran' => ['required', Rule::in(array_keys(Pengguna::PERAN))],
            'label_peran' => ['nullable', 'string', 'max:120'],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $peran = $data['peran'];
        $peranBerubah = $pengguna->peran !== $peran;

        $pengguna->update([
            'nama' => $data['nama'],
            'nik' => $data['nik'] ?: null,
            'username' => $data['username'],
            'peran' => $peran,
            'label_peran' => !empty($data['label_peran'])
                ? $data['label_peran']
                : ($peranBerubah ? Pengguna::PERAN[$peran] : $pengguna->label_peran),
            'jabatan' => !empty($data['jabatan'])
                ? $data['jabatan']
                : Pengguna::DEFAULT_JABATAN[$peran],
            'ikon' => $peranBerubah ? Pengguna::IKON_PERAN[$peran] : $pengguna->ikon,
            'status' => $data['status'],
        ]);

        return redirect()->route('akun-peran.index', $request->only(['q', 'peran', 'status', 'page']))
            ->with('sukses', 'Data & otorisasi pengguna ' . $pengguna->nama . ' berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Pengguna $pengguna)
    {
        $pengguna->status = $pengguna->status === 'aktif' ? 'nonaktif' : 'aktif';
        $pengguna->save();

        $pesan = $pengguna->status === 'aktif'
            ? "Akses login pengguna {$pengguna->nama} telah diaktifkan kembali."
            : "Akses login pengguna {$pengguna->nama} berhasil ditangguhkan.";

        return redirect()->route('akun-peran.index', $request->only(['q', 'peran', 'status', 'page']))
            ->with('sukses', $pesan);
    }

    public function ekspor(Request $request)
    {
        $rows = $this->query($request)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nama', 'NIK', 'Username', 'Peran', 'Kewenangan', 'Status', 'Tanggal Dibuat']);
            foreach ($rows as $p) {
                fputcsv($out, [
                    $p->nama,
                    $p->nik ?? '-',
                    '@' . $p->username,
                    $p->label_peran,
                    $p->jabatan,
                    ucfirst($p->status),
                    $p->tanggal_dibuat->format('Y-m-d'),
                ]);
            }
            fclose($out);
        }, 'akun-otorisasi-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }

    private function query(Request $request)
    {
        return Pengguna::query()
            ->when($request->filled('q'), function ($b) use ($request) {
                $s = ltrim(trim($request->q), '@');
                $b->where(fn ($w) => $w->where('nama', 'like', "%{$s}%")
                    ->orWhere('username', 'like', "%{$s}%")
                    ->orWhere('nik', 'like', "%{$s}%"));
            })
            ->when($request->filled('peran'), fn ($b) => $b->where('peran', $request->peran))
            ->when($request->filled('status'), fn ($b) => $b->where('status', $request->status))
            ->orderBy('id');
    }
}
