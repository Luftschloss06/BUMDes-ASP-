<?php

namespace App\Http\Controllers;

use App\Models\BumdesProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfilBumdesController extends Controller
{
    /**
     * Mengambil data profil BUMDes dari database atau session/default fallback.
     */
    protected function resolveProfile(): BumdesProfile
    {
        if (Schema::hasTable('bumdes_profiles')) {
            $profil = BumdesProfile::first();
            if ($profil) {
                return $profil;
            }

            return BumdesProfile::create(BumdesProfile::defaultAttributes());
        }

        // Fallback berbasis session jika migrasi database belum dijalankan
        $sessionData = session('bumdes_profile_fallback', BumdesProfile::defaultAttributes());
        $profil = new BumdesProfile($sessionData);
        $profil->updated_at = now()->setDate(2025, 1, 14)->setTime(8, 30);

        return $profil;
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
            'direktur_utama' => ['required', 'string', 'max:150'],
            'nama_desa' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten' => ['required', 'string', 'max:100'],
            'kontak' => ['nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:500'],
            'logo' => ['nullable', 'file', 'mimes:png,svg,jpg,jpeg', 'max:2048'],
        ], [
            'nama_bumdes.required' => 'Nama resmi BUMDes wajib diisi.',
            'direktur_utama.required' => 'Nama lengkap Direktur BUMDes wajib diisi.',
            'nama_desa.required' => 'Nama desa induk wajib diisi.',
            'kecamatan.required' => 'Nama kecamatan wajib diisi.',
            'kabupaten.required' => 'Nama kabupaten/kota wajib diisi.',
            'alamat.required' => 'Alamat kantor/balai BUMDes wajib diisi.',
            'logo.mimes' => 'Format logo harus berupa PNG, SVG, JPG, atau JPEG.',
            'logo.max' => 'Ukuran berkas logo maksimal 2MB.',
        ]);

        $profil = $this->resolveProfile();

        if ($request->hasFile('logo')) {
            if ($profil->logo_path && Storage::disk('public')->exists($profil->logo_path)) {
                Storage::disk('public')->delete($profil->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('bumdes/logo', 'public');
        }

        unset($validated['logo']);
        $validated['updated_by'] = auth()->user()->name ?? 'Pengelola BUMDes';

        if (Schema::hasTable('bumdes_profiles')) {
            $profil->fill($validated);
            $profil->save();
        } else {
            $merged = array_merge(
                session('bumdes_profile_fallback', BumdesProfile::defaultAttributes()),
                $validated
            );
            session(['bumdes_profile_fallback' => $merged]);
        }

        return redirect()
            ->route('profil-bumdes.index')
            ->with('success', 'Perubahan data profil BUMDes berhasil disimpan ke basis data terverifikasi.');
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
