<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Bumdes;
use App\Models\Pengguna;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class BumdesController extends Controller
{
    public function create()
    {
        return view('bumdes.create');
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
            $bumdes = DB::transaction(function () use ($validated) {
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
                    'kabupaten'   => $validated['kabupaten'],
                    'provinsi'    => 'Jambi',
                    'no_telepon'  => $validated['telepon'],
                    'status'      => 'aktif',
                    'tgl_daftar'  => now()->toDateString(),
                ]);

                $peranId = (int) DB::table('peran')->where('kode_peran', 'PENGELOLA')->value('peran_id');

                if ($peranId === 0) {
                    throw new RuntimeException('Peran pengelola belum tersedia.');
                }

                $pengguna = Pengguna::create([
                    'bumdes_id'     => $bumdes->bumdes_id,
                    'peran_id'      => $peranId,
                    'nama_lengkap'  => $validated['nama_admin'],
                    'username'      => $validated['username'],
                    'email'         => $validated['username'] . '@' . Str::lower($kodeBumdes) . '.desatirta.id',
                    'password_hash' => Hash::make($validated['password']),
                    'status'        => 'aktif',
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
                        'kabupaten'   => $bumdes->kabupaten,
                        'status'      => $bumdes->status,
                    ],
                ]);

                AuditLog::record([
                    'bumdes_id'     => $bumdes->bumdes_id,
                    'pengguna_id'   => auth()->id(),
                    'aksi'          => 'BUAT',
                    'entitas'       => 'pengguna',
                    'entitas_id'    => $pengguna->pengguna_id,
                    'nilai_sesudah' => [
                        'nama_lengkap' => $pengguna->nama_lengkap,
                        'username'     => $pengguna->username,
                        'peran'        => 'PENGELOLA',
                        'status'       => $pengguna->status,
                    ],
                ]);

                return $bumdes;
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

        return redirect()
            ->route('bumdes.create')
            ->with('success', "BUMDes {$bumdes->nama_bumdes} ({$bumdes->kode_bumdes}) berhasil didaftarkan beserta akun pengelola dan daftar akun standar.");
    }
}
