<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    /**
     * Kunci sesi yang menyimpan identitas akun yang sudah lolos verifikasi.
     */
    private const SESI = 'pemulihan_sandi';

    /**
     * Batas waktu penyelesaian pembuatan kata sandi baru (menit).
     */
    private const MASA_BERLAKU_MENIT = 15;

    public function showRequest()
    {
        // Membuka halaman ini selalu memulai ulang alur verifikasi.
        session()->forget(self::SESI);

        return view('auth.lupa-sandi');
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:40'],
            'email' => ['required', 'string', 'email', 'max:150'],
        ], [
            'username.required' => 'Username akun wajib diisi.',
            'username.max' => 'Username akun terlalu panjang.',
            'email.required' => 'Email terdaftar wajib diisi.',
            'email.email' => 'Format email terdaftar tidak valid.',
        ]);

        $user = User::query()
            ->where('username', trim($data['username']))
            ->where('status', 'aktif')
            ->first();

        $emailCocok = $user
            && hash_equals(
                Str::lower(trim((string) $user->email)),
                Str::lower(trim($data['email']))
            );

        if (! $emailCocok) {
            return back()
                ->withErrors(['akun' => 'Kombinasi username dan email tidak cocok dengan akun aktif. Periksa kembali data Anda.'])
                ->onlyInput('username', 'email');
        }

        $request->session()->put(self::SESI, [
            'pengguna_id' => $user->pengguna_id,
            'username' => $user->username,
            'token' => Str::random(48),
            'kedaluwarsa' => now()->addMinutes(self::MASA_BERLAKU_MENIT)->timestamp,
        ]);

        $request->session()->regenerate();

        return redirect()->route('password.reset');
    }

    public function showReset(Request $request)
    {
        $sesi = $request->session()->get(self::SESI);

        if (! $this->sesiValid($sesi)) {
            $request->session()->forget(self::SESI);

            return redirect()->route('password.request')
                ->with('status', 'Sesi pemulihan tidak ditemukan atau sudah berakhir. Silakan verifikasi ulang.');
        }

        return view('auth.reset-sandi', [
            'token' => $sesi['token'],
            'username' => $sesi['username'],
            'menit' => self::MASA_BERLAKU_MENIT,
        ]);
    }

    public function update(Request $request)
    {
        $sesi = $request->session()->get(self::SESI);
        $token = (string) $request->input('token', '');

        if (! $this->sesiValid($sesi) || ! hash_equals($sesi['token'], $token)) {
            $request->session()->forget(self::SESI);

            return redirect()->route('password.request')
                ->with('status', 'Sesi pemulihan tidak valid atau sudah berakhir. Silakan verifikasi ulang.');
        }

        $data = $request->validate([
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'regex:/[A-Za-z]/', 'regex:/\d/'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.regex' => 'Kata sandi harus mengandung huruf dan angka.',
        ]);

        $user = User::query()
            ->whereKey($sesi['pengguna_id'])
            ->where('status', 'aktif')
            ->first();

        if (! $user) {
            $request->session()->forget(self::SESI);

            return redirect()->route('password.request')
                ->with('status', 'Akun tidak lagi aktif. Hubungi Admin Platform untuk bantuan.');
        }

        $user->password_hash = Hash::make($data['password']);
        $user->save();

        $this->catatAudit($request, $user);

        $request->session()->forget(self::SESI);
        $request->session()->regenerate();

        return redirect()->route('login')
            ->with('sukses', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }

    /**
     * @param  array<string, mixed>|null  $sesi
     */
    private function sesiValid(?array $sesi): bool
    {
        return is_array($sesi)
            && isset($sesi['pengguna_id'], $sesi['token'], $sesi['kedaluwarsa'])
            && now()->timestamp <= (int) $sesi['kedaluwarsa'];
    }

    /**
     * Catat perubahan kata sandi pada audit trail resmi tanpa menyimpan nilainya.
     */
    private function catatAudit(Request $request, User $user): void
    {
        try {
            DB::table('audit_log')->insert([
                'bumdes_id' => $user->bumdes_id,
                'pengguna_id' => $user->pengguna_id,
                'waktu' => now(),
                'aksi' => 'UBAH',
                'entitas' => 'pengguna',
                'entitas_id' => $user->pengguna_id,
                'nilai_sesudah' => json_encode([
                    'kata_sandi' => 'diperbarui melalui lupa kata sandi',
                ], JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            // Reset tetap berhasil walau audit trail sedang tidak tersedia.
            Log::warning('Gagal mencatat audit reset kata sandi: ' . $e->getMessage());
        }
    }
}
