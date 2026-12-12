<?php

namespace App\Http\Controllers;

use App\Models\BumdesProfile;
use App\Support\AuditTrail;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfilBumdesController extends Controller
{
    /**
     * Mengambil data profil BUMDes dari view kompatibilitas baca.
     */
    protected function resolveProfile(): BumdesProfile
    {
        $profil = BumdesProfile::query()->first();

        if ($profil) {
            return $profil;
        }

        return new BumdesProfile(BumdesProfile::defaultAttributes());
    }

    /**
     * Menampilkan halaman utama Profil BUMDes.
     */
    public function index(): View
    {
        $profil = $this->resolveProfile();

        return view('profil-bumdes.index', compact('profil'));
    }

    /**
     * Memperbarui data Profil BUMDes beserta unggahan logo (jika ada).
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_bumdes' => ['required', 'string', 'max:150'],
            'nama_desa' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten' => ['required', 'string', 'max:100'],
            'kontak' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'file', 'mimes:png,svg,jpg,jpeg', 'max:2048'],
        ], [
            'nama_bumdes.required' => 'Nama resmi BUMDes wajib diisi.',
            'nama_desa.required' => 'Nama desa induk wajib diisi.',
            'kecamatan.required' => 'Nama kecamatan wajib diisi.',
            'kabupaten.required' => 'Nama kabupaten/kota wajib diisi.',
            'logo.mimes' => 'Format logo harus berupa PNG, SVG, JPG, atau JPEG.',
            'logo.max' => 'Ukuran berkas logo maksimal 2MB.',
        ]);

        $profil = $this->resolveProfile();

        // Logo hanya disimpan sebagai berkas; skema resmi `bumdes` belum memiliki kolom logo.
        if ($request->hasFile('logo')) {
            $request->file('logo')->store('bumdes/logo', 'public');
        }

        DB::table('bumdes')
            ->where('bumdes_id', $profil->id ?: Tenant::requireId())
            ->update([
                'nama_bumdes' => $validated['nama_bumdes'],
                'desa' => $validated['nama_desa'],
                'kecamatan' => $validated['kecamatan'],
                'kabupaten' => $validated['kabupaten'],
                'no_telepon' => $validated['kontak'] ?? null,
            ]);

        $bumdesId = (int) ($profil->id ?: Tenant::requireId());
        AuditTrail::updated('bumdes', $bumdesId, [
            'nama_bumdes' => $profil->nama_bumdes,
            'desa' => $profil->nama_desa,
            'kecamatan' => $profil->kecamatan,
            'kabupaten' => $profil->kabupaten,
            'no_telepon' => $profil->kontak,
        ], [
            'nama_bumdes' => $validated['nama_bumdes'],
            'desa' => $validated['nama_desa'],
            'kecamatan' => $validated['kecamatan'],
            'kabupaten' => $validated['kabupaten'],
            'no_telepon' => $validated['kontak'] ?? null,
        ]);

        return redirect()
            ->route('profil-bumdes.index')
            ->with('success', 'Perubahan data profil BUMDes berhasil disimpan.');
    }

    /**
     * Menampilkan halaman pratinjau/cetak template Kop Surat Resmi BUMDes.
     */
    public function cetakKop(): View
    {
        $profil = $this->resolveProfile();

        return view('profil-bumdes.cetak-kop', compact('profil'));
    }
}
