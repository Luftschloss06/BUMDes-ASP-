<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// Layar 01: Login
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::redirect('/', '/login');

// Alur: Login -> beranda sesuai role (layar 03 / 18 / 19 / 20)
Route::middleware('auth')->group(function () {
    Route::get('/akun', function() { return redirect()->route('akun-peran.index'); })->middleware('role:admin')->name('akun.index');
    Route::view('/dashboard/admin', 'dashboard.show', ['judul' => 'Dashboard Admin'])->middleware('role:admin')->name('dashboard.admin');
    Route::view('/dashboard/pengelola', 'dashboard.show', ['judul' => 'Dashboard Pengelola BUMDes'])->middleware('role:pengelola')->name('dashboard.pengelola');
    Route::view('/dashboard/direktur', 'dashboard.show', ['judul' => 'Dashboard Direktur BUMDes'])->middleware('role:direktur')->name('dashboard.direktur');
    Route::view('/dashboard/pemdes', 'dashboard.show', ['judul' => 'Dashboard Pemerintah Desa'])->middleware('role:pemdes')->name('dashboard.pemdes');

    // Registrasi BUMDes — hanya admin
    Route::get('/bumdes/registrasi', [App\Http\Controllers\BumdesController::class, 'create'])->middleware('role:admin')->name('bumdes.create');
    Route::post('/bumdes/registrasi', [App\Http\Controllers\BumdesController::class, 'store'])->middleware('role:admin')->name('bumdes.store');

    // Manajemen Akun dan Peran — hanya admin
    Route::prefix('administrasi')->middleware('role:admin')->group(function () {
        Route::get('/akun-peran', [App\Http\Controllers\AkunPeranController::class, 'index'])->name('akun-peran.index');
        Route::post('/akun-peran', [App\Http\Controllers\AkunPeranController::class, 'store'])->name('akun-peran.store');
        Route::put('/akun-peran/{pengguna}', [App\Http\Controllers\AkunPeranController::class, 'update'])->name('akun-peran.update');
        Route::patch('/akun-peran/{pengguna}/toggle-status', [App\Http\Controllers\AkunPeranController::class, 'toggleStatus'])->name('akun-peran.toggle-status');
        Route::get('/akun-peran/ekspor', [App\Http\Controllers\AkunPeranController::class, 'ekspor'])->name('akun-peran.ekspor');
    });
});
