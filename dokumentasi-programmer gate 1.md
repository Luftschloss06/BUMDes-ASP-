# Dokumentasi Implementasi Login BUMDes
## Dari Desain Figma ke Laravel hingga Push ke GitHub

---

## 1. Konteks Awal

Project **BUMDes Tirta Makmur** memiliki desain UI di Figma ("BUMDes Desa Ibru", 28 layar, lebar 1280px). Desain tersebut sudah diekspor ke dalam folder `laravel-figma-login` yang berisi struktur Laravel siap pakai. Tugas kita adalah menggabungkannya dengan project Laravel utama di repository `BUMDes-ASP-`.

---

## 2. Persiapan Repository

Repository `BUMDes-ASP-` memiliki tiga branch:
- `main` — branch produksi, tidak boleh disentuh sembarangan
- `dev` — branch integrasi untuk review tim
- `feature/setup-laravel` — branch setup awal Laravel

Branch aktif saat memulai pekerjaan adalah `feature/setup-laravel`.

---

## 3. Analisis File dari Figma

Folder `laravel-figma-login/laravel-figma/` berisi komponen-komponen berikut yang perlu dipindahkan:

| File | Fungsi |
|------|--------|
| `public/css/bumdes.css` | Token desain dari Figma (warna, font, layout) |
| `config/bumdes.php` | Konfigurasi peta role dan routing per role |
| `resources/views/auth/login.blade.php` | Halaman login dengan pilihan role |
| `resources/views/layouts/app.blade.php` | Layout utama untuk halaman terautentikasi |
| `resources/views/layouts/guest.blade.php` | Layout untuk halaman publik (login) |
| `resources/views/dashboard/show.blade.php` | Placeholder dashboard per role |
| `app/Http/Controllers/Auth/LoginController.php` | Controller autentikasi |
| `app/Http/Middleware/CheckRole.php` | Middleware penjaga akses berbasis role |
| `routes/web.php` | Definisi semua route login dan dashboard |

---

## 4. Proses Penggabungan (Merge)

### 4.1 Copy Aset dan Konfigurasi
- Dibuat folder `public/css/` karena belum ada di project utama
- File `bumdes.css` dicopy ke `public/css/`
- File `config/bumdes.php` dicopy ke `config/`

### 4.2 Copy Views
Dibuat tiga folder baru di `resources/views/`:
- `auth/` — berisi `login.blade.php`
- `layouts/` — berisi `app.blade.php` dan `guest.blade.php`
- `dashboard/` — berisi `show.blade.php`

### 4.3 Copy Controller dan Middleware
- Dibuat folder `app/Http/Controllers/Auth/` lalu dicopy `LoginController.php`
- Dibuat folder `app/Http/Middleware/` lalu dicopy `CheckRole.php`

### 4.4 Update `routes/web.php`
Route diganti penuh dengan route dari figma yang mencakup:
```
/           → redirect ke /login
/login      → halaman login (GET + POST)
/logout     → logout (POST)
/akun       → dashboard Admin
/dashboard/pengelola → dashboard Pengelola
/dashboard/direktur  → dashboard Direktur
/dashboard/pemdes    → dashboard Pemerintah Desa
```

### 4.5 Update `bootstrap/app.php`
Mendaftarkan alias middleware `role` agar bisa dipakai di route:
```php
$middleware->alias(['role' => \App\Http\Middleware\CheckRole::class]);
```

### 4.6 Update `app/Models/User.php`
Menambahkan kolom `username` dan `role` ke `$fillable`:
```php
protected $fillable = ['name', 'email', 'password', 'username', 'role'];
```

### 4.7 Update Migration Users
Menambahkan dua kolom baru ke tabel `users`:
```php
$table->string('username')->unique();
$table->string('role')->default('pengelola');
```

---

## 5. Sistem Role

Sistem mendukung empat role, masing-masing diarahkan ke dashboard berbeda setelah login:

| Role | Label | Redirect Setelah Login |
|------|-------|----------------------|
| `admin` | Admin | `/akun` |
| `pengelola` | Pengelola | `/dashboard/pengelola` |
| `direktur` | Direktur | `/dashboard/direktur` |
| `pemdes` | Pemdes | `/dashboard/pemdes` |

Peta role disimpan di `config/bumdes.php`. Middleware `CheckRole` memverifikasi bahwa user yang login memiliki role yang sesuai sebelum mengakses halaman tertentu.

---

## 6. Setup Environment

### Install Dependencies
Project belum memiliki folder `vendor`, sehingga perlu dijalankan:
```bash
composer install
```

### Generate APP_KEY
File `.env` belum ada (tidak ter-commit karena masuk `.gitignore`). Dibuat dari template dan di-generate key-nya:
```bash
cp .env.example .env
php artisan key:generate
```

### Migrasi Database
Tabel users dibuat ulang dengan skema baru yang sudah ditambah kolom `username` dan `role`:
```bash
php artisan migrate:fresh
```

### Buat Akun Uji
Akun uji dibuat via Tinker untuk keperluan testing:
```
Nama     : Pengelola Uji
Username : pengelola01
Password : rahasia123
Role     : pengelola
```

---

## 7. Hasil Akhir

Server dijalankan dengan `php artisan serve` dan login berhasil diakses di `http://127.0.0.1:8000`.

Halaman login menampilkan:
- Pilihan role berupa radio button (Admin, Pengelola, Direktur, Pemdes)
- Input username dan password
- Teks "Tujuan Sesi" yang berubah dinamis sesuai role yang dipilih
- Setelah login, user diarahkan ke dashboard sesuai role-nya

---

## 8. Push ke GitHub

### Alasan Tidak Langsung ke `main`
Perubahan ini perlu dikonfirmasi tim terlebih dahulu sebelum masuk ke produksi, sehingga di-push ke branch `dev`.

### Proses
Karena perubahan dilakukan di `feature/setup-laravel`, perlu dipindahkan ke `dev`:
1. Semua perubahan di-stash
2. Checkout ke branch `dev`
3. Stash di-pop (dengan resolve conflict karena `dev` tidak memiliki file Laravel)
4. Semua file di-stage dan di-commit
5. Push ke `origin/dev`

### Hasil Commit
```
Branch : dev
Commit : 43e2fe5
Pesan  : "Pembuatan login + role"
Files  : 13 files changed, 387 insertions(+)
```

---

## 9. Langkah Selanjutnya

Setelah tim melakukan review dan konfirmasi di branch `dev`:
1. Buat **Pull Request** dari `dev` → `main` di GitHub
2. Lanjutkan implementasi layar berikutnya dari Figma (layar 04–28) secara bertahap di branch `dev` atau branch `feature/` baru
