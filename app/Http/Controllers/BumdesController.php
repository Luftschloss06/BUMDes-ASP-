<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BumdesController extends Controller
{
    public function create()
    {
        return view('bumdes.create');
    }

    public function store(Request $request)
    {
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
            'username'      => 'required|string|alpha_dash|max:50',
            'password'      => 'required|string|min:8|confirmed',
        ]);

        // TODO: Simpan entitas BUMDes, partisi tenant, & user admin ke database di sini

        return redirect()
            ->route('bumdes.create')
            ->with('success', "Entitas {$validated['nama_bumdes']} berhasil didaftarkan ke dalam sistem multi-tenant.");
    }
}
