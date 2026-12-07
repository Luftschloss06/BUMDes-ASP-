<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login', ['roles' => config('bumdes.roles')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'role' => ['required', 'in:' . implode(',', array_keys(config('bumdes.roles')))],
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->with('peran')
            ->where('username', $data['username'])
            ->where('status', 'aktif')
            ->first();

        if (! $user
            || ! Hash::check($data['password'], $user->getAuthPassword())
            || $user->role !== $data['role']) {
            return back()
                ->withErrors(['username' => 'NIK/akun, kata sandi, atau wewenang tidak cocok.'])
                ->onlyInput('username', 'role');
        }

        // Skema resmi tidak menyimpan remember_token; sesi tetap berbasis file.
        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route(config("bumdes.roles.{$data['role']}.home"));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
