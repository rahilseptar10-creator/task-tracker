# Task Tracker Tugas Kuliah (Laravel 13 + SQLite + Blade)

Aplikasi web sederhana untuk membantu mahasiswa mengelola tugas kuliah dengan penyimpanan database **SQLite** (bukan `localStorage`), tampilan **Blade**, serta validasi input berbahasa Indonesia.

## Fitur Utama
1. **Tambah, ubah, hapus, dan tandai selesai** tugas kuliah dalam satu halaman.
2. **Urutkan otomatis dari deadline terdekat** — tugas yang belum selesai ditampilkan di atas, tugas selesai diletakkan di bawah.
3. **Peringatan deadline jelas** untuk tugas aktif yang sudah lewat, jatuh tempo hari ini, atau tinggal ≤ 2 hari (warna kartu, badge, dan banner ringkasan otomatis di atas).
4. **Saring per mata kuliah** (daftar mata kuliah otomatis terisi dari database dan tidak duplikat walau berbeda huruf besar/kecil).
5. **Saring menurut tanggal** (pilihan rentang cepat + tanggal tertentu) dan **status**, dilengkapi tombol **Reset Filter**.
6. **Status tugas**: `Belum`, `Dikerjakan`, dan `Selesai` (bisa diubah langsung dari dropdown kartu atau tombol cepat).
7. **Validasi input server-side** dengan pesan error bahasa Indonesia dan input lama tetap terjaga saat gagal validasi.
8. **Data persisten di SQLite** (`database/database.sqlite`), tanpa perlu menginstal MySQL atau layanan berbayar.

## Prasyarat
- **PHP >= 8.3** (dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `ctype`, `tokenizer`, `xml`, `fileinfo`, `curl`)
- **Composer**
- *(Tidak memerlukan Node.js / npm build karena CSS dan JavaScript dimuat langsung dari `public/`.)*

## Cara Menjalankan di Komputer Lokal

1. **Masuk ke folder proyek**
   ```powershell
   cd C:\Users\rahil\OneDrive\Desktop\task-tracker
   ```

2. **Pasang dependensi PHP** *(lewati jika folder `vendor/` sudah ada)*
   ```powershell
   composer install
   ```

3. **Siapkan file `.env` dan application key** *(lewati jika `.env` sudah ada dan `APP_KEY` sudah terisi)*
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```
   Pastikan di file `.env` terkonfigurasi SQLite:
   ```env
   DB_CONNECTION=sqlite
   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id
   ```

4. **Buat file database SQLite & jalankan migrasi**
   ```powershell
   if (!(Test-Path database\database.sqlite)) { New-Item -ItemType File -Path database\database.sqlite | Out-Null }
   php artisan migrate
   ```

5. **Jalankan server lokal Laravel**
   ```powershell
   php artisan serve
   ```

6. **Buka aplikasi di browser**
   Akses: `http://127.0.0.1:8000`

## Menjalankan Pengujian Otomatis
```powershell
php artisan test
```

## Struktur File Penting
- `routes/web.php` — Daftar route aplikasi (`GET /`, `POST /tasks`, `PUT /tasks/{task}`, `PATCH /tasks/{task}/status`, `DELETE /tasks/{task}`).
- `app/Http/Controllers/TaskController.php` — Logika tampilan, statistik, filter gabungan, pengurutan otomatis, dan CRUD.
- `app/Http/Requests/TaskRequest.php` — Aturan dan pesan validasi berbahasa Indonesia.
- `app/Models/Task.php` — Model Eloquent, konstanta status, dan kalkulasi peringatan deadline.
- `database/migrations/2026_12_28_000001_create_tasks_table.php` — Skema tabel `tasks` SQLite.
- `resources/views/layouts/app.blade.php` — Kerangka layout utama Blade.
- `resources/views/tasks/index.blade.php` — Tampilan halaman Task Tracker.
- `public/css/style.css` — Gaya responsif aplikasi.
- `public/js/app.js` — Interaksi ringan (auto-submit filter/status, konfirmasi hapus, auto-hide notifikasi; **tanpa `localStorage`**).

## Troubleshooting Umum (Windows)
- **Error `could not find driver` (SQLite):** buka file `php.ini` yang digunakan PHP (`php --ini`), hapus tanda `;` di depan baris `extension=pdo_sqlite` dan `extension=sqlite3`, lalu simpan.
- **Error `bootstrap/cache directory must be present and writable` pada folder OneDrive:** jalankan perintah berikut dari folder proyek:
  ```powershell
  attrib -R bootstrap\cache
  attrib -R storage /S /D
  attrib -R database
  ```
- **Error `No application encryption key has been specified`:** jalankan `php artisan key:generate`.
