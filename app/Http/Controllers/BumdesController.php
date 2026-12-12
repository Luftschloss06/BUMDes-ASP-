<?php

namespace App\Http\Controllers;

use App\Mail\RegistrasiBumdesMail;
use App\Models\AuditLog;
use App\Models\Bumdes;
use App\Models\Pengguna;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class BumdesController extends Controller
{
    public function create()
    {
        return view('bumdes.create', [
            'nextKodeBumdes' => $this->nextKodeBumdes(),
        ]);
    }

    /**
     * Memeriksa ketersediaan username admin BUMDes secara langsung (AJAX).
     */
    public function checkUsername(Request $request)
    {
        $username = Str::lower(ltrim(trim((string) $request->query('username', '')), '@'));

        if ($username === '' || ! preg_match('/^[a-zA-Z0-9._-]+$/', $username) || mb_strlen($username) > 50) {
            return response()->json([
                'valid' => false,
                'available' => false,
                'username' => $username,
            ]);
        }

        return response()->json([
            'valid' => true,
            'available' => ! DB::table('pengguna')->where('username', $username)->exists(),
            'username' => $username,
        ]);
    }

    /**
     * Kode BUMDes berikutnya, dipakai untuk pratinjau di halaman registrasi.
     */
    private function nextKodeBumdes(): string
    {
        $lastNumber = (int) DB::table('bumdes')
            ->pluck('kode_bumdes')
            ->map(fn ($kode) => (int) preg_replace('/\D+/', '', (string) $kode))
            ->max();

        return 'BD' . str_pad((string) ($lastNumber + 1), 2, '0', STR_PAD_LEFT);
    }

    public function store(Request $request)
    {
        if ($request->filled('username')) {
            $request->merge(['username' => Str::lower(ltrim(trim($request->username), '@'))]);
        }

        $validated = $request->validate([
            'nama_bumdes'   => 'required|string|max:255',
            'desa'          => 'required|string|max:100',
            'kecamatan'     => 'required|string|max:100',
            'kabupaten'     => 'required|string|max:100',
            'nama_direktur' => 'required|string|max:150',
            'telepon'       => 'required|string|max:25',
            'email'         => 'required|email|max:150',
            'alamat'        => 'required|string',
            'nama_admin'    => 'required|string|max:150',
            'username'      => ['required', 'regex:/^[a-zA-Z0-9._-]+$/', 'max:50', Rule::unique('pengguna', 'username')],
            'password'      => 'required|string|min:8|confirmed',
        ], [
            'username.unique' => 'Username tersebut sudah digunakan pengguna lain.',
        ]);

        try {
            [$bumdes, $accounts] = DB::transaction(function () use ($validated) {
                $templateBumdesId = (int) DB::table('bumdes')->orderBy('bumdes_id')->value('bumdes_id');
                $templateAccounts = DB::table('akun')
                    ->where('bumdes_id', $templateBumdesId)
                    ->get(['kategori_akun_id', 'kode_akun', 'nama_akun', 'akun_kas', 'status']);

                if ($templateAccounts->isEmpty()) {
                    throw new RuntimeException('Template akun standar belum tersedia.');
                }

                $lastNumber = (int) DB::table('bumdes')
                    ->selectRaw('MAX(CAST(SUBSTRING(kode_bumdes, 3) AS UNSIGNED)) AS nomor')
                    ->value('nomor');
                $kodeBumdes = 'BD' . str_pad((string) ($lastNumber + 1), 2, '0', STR_PAD_LEFT);

                $bumdes = Bumdes::create([
                    'kode_bumdes' => $kodeBumdes,
                    'nama_bumdes' => $validated['nama_bumdes'],
                    'desa'        => $validated['desa'],
                    'kecamatan'   => $validated['kecamatan'],
                    'kabupaten'   => $validated['kabupaten'],
                    'provinsi'    => 'Jambi',
                    'no_telepon'  => $validated['telepon'],
                    'status'      => 'aktif',
                    'tgl_daftar'  => now()->toDateString(),
                ]);

                DB::table('akun')->insert(
                    $templateAccounts->map(fn ($akun) => [
                        'bumdes_id'        => $bumdes->bumdes_id,
                        'kategori_akun_id' => $akun->kategori_akun_id,
                        'kode_akun'        => $akun->kode_akun,
                        'nama_akun'        => $akun->nama_akun,
                        'akun_kas'         => $akun->akun_kas,
                        'status'           => $akun->status,
                    ])->all()
                );

                AuditLog::record([
                    'bumdes_id'     => $bumdes->bumdes_id,
                    'pengguna_id'   => auth()->id(),
                    'aksi'          => 'BUAT',
                    'entitas'       => 'bumdes',
                    'entitas_id'    => $bumdes->bumdes_id,
                    'nilai_sesudah' => [
                        'kode_bumdes' => $kodeBumdes,
                        'nama_bumdes' => $bumdes->nama_bumdes,
                        'desa'        => $bumdes->desa,
                        'kecamatan'   => $bumdes->kecamatan,
                        'kabupaten'   => $bumdes->kabupaten,
                        'status'      => $bumdes->status,
                    ],
                ]);

                $peranIds = DB::table('peran')
                    ->whereIn('kode_peran', ['PENGELOLA', 'DIREKTUR', 'PEMERINTAH_DESA'])
                    ->pluck('peran_id', 'kode_peran');

                foreach (['PENGELOLA', 'DIREKTUR', 'PEMERINTAH_DESA'] as $kodePeran) {
                    if (!isset($peranIds[$kodePeran])) {
                        throw new RuntimeException("Peran {$kodePeran} belum tersedia.");
                    }
                }

                $passwordHash = Hash::make($validated['password']);
                $namaPemdes = Str::startsWith(Str::lower($validated['desa']), 'desa ')
                    ? 'Pemerintah ' . $validated['desa']
                    : 'Pemerintah Desa ' . $validated['desa'];

                $definisiAkun = [
                    [
                        'kode_peran' => 'PENGELOLA',
                        'label'      => 'Pengelola BUMDes',
                        'nama'       => $validated['nama_admin'],
                        'username'   => $validated['username'],
                    ],
                    [
                        'kode_peran' => 'DIREKTUR',
                        'label'      => 'Direktur BUMDes',
                        'nama'       => $validated['nama_direktur'],
                        'username'   => 'direktur.' . Str::lower($kodeBumdes),
                    ],
                    [
                        'kode_peran' => 'PEMERINTAH_DESA',
                        'label'      => 'Pemerintah Desa',
                        'nama'       => $namaPemdes,
                        'username'   => 'pemdes.' . Str::lower($kodeBumdes),
                    ],
                ];

                $accounts = [];

                foreach ($definisiAkun as $definisi) {
                    $username = $definisi['kode_peran'] === 'PENGELOLA'
                        ? $definisi['username']
                        : $this->uniqueUsername($definisi['username']);

                    $pengguna = Pengguna::create([
                        'bumdes_id'     => $bumdes->bumdes_id,
                        'peran_id'      => (int) $peranIds[$definisi['kode_peran']],
                        'nama_lengkap'  => $definisi['nama'],
                        'username'      => $username,
                        'email'         => $username . '@' . Str::lower($kodeBumdes) . '.desatirta.id',
                        'password_hash' => $passwordHash,
                        'status'        => 'aktif',
                    ]);

                    $accounts[] = [
                        'label'    => $definisi['label'],
                        'nama'     => $definisi['nama'],
                        'username' => $username,
                    ];

                    AuditLog::record([
                        'bumdes_id'     => $bumdes->bumdes_id,
                        'pengguna_id'   => auth()->id(),
                        'aksi'          => 'BUAT',
                        'entitas'       => 'pengguna',
                        'entitas_id'    => $pengguna->pengguna_id,
                        'nilai_sesudah' => [
                            'nama_lengkap' => $pengguna->nama_lengkap,
                            'username'     => $pengguna->username,
                            'peran'        => $definisi['kode_peran'],
                            'status'       => $pengguna->status,
                        ],
                    ]);
                }

                return [$bumdes, $accounts];
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (QueryException $e) {
            report($e);

            return back()->withInput()->withErrors([
                'registrasi' => 'Registrasi gagal: nama BUMDes dan desa mungkin sudah terdaftar.',
            ]);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors([
                'registrasi' => 'Registrasi gagal diproses. Silakan periksa kembali data yang diisi.',
            ]);
        }

        $mailSent = false;
        $mailWarning = null;

        try {
            Mail::to($validated['email'])->send(new RegistrasiBumdesMail(
                namaBumdes: $bumdes->nama_bumdes,
                kodeBumdes: $bumdes->kode_bumdes,
                desa: $validated['desa'],
                accounts: $accounts,
                password: $validated['password'],
                loginUrl: route('login'),
            ));
            $mailSent = true;
        } catch (Throwable $e) {
            report($e);
            $mailWarning = 'Registrasi berhasil, tetapi email berisi kredensial belum dapat dikirim. Silakan hubungi administrator sistem.';
        }

        $ringkasanAkun = collect($accounts)
            ->map(fn ($akun) => "{$akun['label']}: {$akun['username']}")
            ->implode(', ');

        $pesan = "BUMDes {$bumdes->nama_bumdes} ({$bumdes->kode_bumdes}) berhasil didaftarkan. "
            . "Tiga akun dibuat ({$ringkasanAkun}) dan 32 akun standar telah disalin.";

        if ($mailSent) {
            if (config('mail.default') === 'log') {
                $mailWarning = 'Registrasi berhasil. Email berisi kredensial belum dapat dikirim; silakan hubungi administrator sistem.';
            } else {
                $pesan .= " Kredensial telah dikirim ke {$validated['email']}.";
            }
        }

        return redirect()
            ->route('bumdes.create')
            ->with('success', $pesan)
            ->with('mail_warning', $mailWarning);
    }

    private function uniqueUsername(string $base): string
    {
        $candidate = $base;
        $counter = 2;

        while (DB::table('pengguna')->where('username', $candidate)->exists()) {
            $candidate = $base . '.' . $counter;
            $counter++;
        }

        return $candidate;
    }
}
