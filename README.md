# Lab10Web — Praktikum 11: Autentikasi dan Manajemen Sesi PHP

Aplikasi PHP berbasis OOP dengan struktur modular (**class library**, **front controller + routing whitelist**, **template**, **URL rewrite**). Pada **Praktikum 11**, project Praktikum 10 yang sama dilanjutkan dengan fitur **registrasi, login, logout, session, pembatasan akses route, dan role admin**. Seluruh CRUD Praktikum 10 (Artikel, Kategori, Pengguna) tetap berjalan.

| | |
|---|---|
| Nama | Gina Mutmainah |
| NIM | 312510490 |
| Kelas | I252A |
| Dosen Pengampu | Agung Nugroho, S.Kom., M.Kom. |
| Program Studi | Teknik Informatika, Fakultas Teknik |
| Universitas | Universitas Pelita Bangsa |

## Daftar Isi
1. [Ringkasan Fitur](#1-ringkasan-fitur)
2. [Kebutuhan dan Instalasi](#2-kebutuhan-dan-instalasi)
3. [Konfigurasi](#3-konfigurasi)
4. [Skema Tabel `users`](#4-skema-tabel-users)
5. [Struktur Direktori](#5-struktur-direktori)
6. [Perubahan pada Project Praktikum 10](#6-perubahan-pada-project-praktikum-10)
7. [Daftar Route dan Hak Akses](#7-daftar-route-dan-hak-akses)
8. [Alur Autentikasi](#8-alur-autentikasi)
9. [Fitur Keamanan](#9-fitur-keamanan)
10. [Persiapan dan Pengecekan Awal](#10-persiapan-dan-pengecekan-awal)
11. [Pengujian dan Hasil](#11-pengujian-dan-hasil)
12. [Akun Uji](#12-akun-uji)
13. [Kendala dan Solusi](#13-kendala-dan-solusi)
14. [Catatan](#14-catatan)
15. [Lampiran: Dokumentasi Praktikum 10](#15-lampiran-dokumentasi-praktikum-10)

---

## 1. Ringkasan Fitur
| Fitur | Keterangan |
|---|---|
| Registrasi | Form nama, email, password, konfirmasi. Validasi server (email valid, password minimal 8 karakter, email unik). Password disimpan dengan `password_hash()` |
| Login | Pengguna dicari lewat `findUserByEmail()`, password diperiksa dengan `password_verify()`, ID session diganti dengan `session_regenerate_id(true)` |
| Session | Hanya `id`, `nama`, `email`, `role` yang disimpan di `$_SESSION["user"]`. Password dan hash **tidak** disimpan |
| Logout | Metode POST + token CSRF: kosongkan `$_SESSION`, hapus cookie session, `session_destroy()`, kembali ke login |
| Pembatasan akses | Route terproteksi diperiksa di sisi server oleh router (`Auth::requireLogin()`), bukan hanya dengan menyembunyikan menu |
| Role admin | `Auth::requireRole("admin")` untuk `/admin/kelola` dan CRUD `/user/*`. Role admin hanya diatur manual lewat phpMyAdmin |
| Dashboard dan Profil | Menampilkan nama, email, dan role dari session (di-escape dengan `e()`, pembungkus `htmlspecialchars(ENT_QUOTES, "UTF-8")`) |
| Navigasi dinamis | `template/sidebar.php` berubah sesuai status login dan role |

## 2. Kebutuhan dan Instalasi
**Kebutuhan:** PHP 7.4+ (dengan ekstensi `mysqli`), Apache dengan `mod_rewrite` aktif, MySQL/MariaDB (XAMPP atau Laragon), browser, dan Visual Studio Code.

1. Jalankan **Apache** dan **MySQL**.
2. Salin folder `lab10_php_oop` ke docroot:
   - XAMPP: `C:\xampp\htdocs\lab10_php_oop`
   - Laragon: `C:\laragon\www\lab10_php_oop`
3. Siapkan database (pilih salah satu):
   - **Instalasi baru:** phpMyAdmin → tab *Import* → pilih `lab10_php_oop/sql/database.sql` → *Go*.
   - **Database Praktikum 10 sudah berisi data:** phpMyAdmin → database `latihan_oop` → tab *SQL* → jalankan `lab10_php_oop/sql/migration_users_p11.sql`.
4. Buka **http://localhost/lab10_php_oop/** (otomatis menuju `/artikel/index`).

## 3. Konfigurasi
`lab10_php_oop/config.php`:
```php
$config = [
    "host"     => "localhost",
    "username" => "root",
    "password" => "",          // isi bila MySQL memakai password
    "db_name"  => "latihan_oop"
];
```
`lab10_php_oop/.htaccess` (samakan dengan nama folder project):
```apache
RewriteBase /lab10_php_oop/
```
URL dasar aplikasi dihitung otomatis lewat konstanta `BASE_URL` di `index.php`, jadi tidak ada nama folder yang ditulis manual di kode PHP.

## 4. Skema Tabel `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT | Primary key, AUTO_INCREMENT |
| `nama` | VARCHAR(100) | NOT NULL |
| `email` | VARCHAR(120) | NOT NULL, **UNIQUE** |
| `password_hash` | VARCHAR(255) | NOT NULL, hasil `password_hash()` |
| `role` | VARCHAR(20) | NOT NULL, DEFAULT `'user'` |

Migrasi bertahap untuk tabel yang sudah berisi data (`sql/migration_users_p11.sql`):
```sql
ALTER TABLE users ADD COLUMN password_hash VARCHAR(255) NULL;
UPDATE users SET password_hash = '!' WHERE password_hash IS NULL;   -- placeholder, bukan plain text
ALTER TABLE users MODIFY password_hash VARCHAR(255) NOT NULL;
ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user';
```
Indeks UNIQUE pada `email` sudah ada sejak Praktikum 10. Akun data awal bernilai `'!'` (bukan hash valid) sehingga **tidak dapat dipakai login**.

## 5. Struktur Direktori
```
Lab10Web/
├── README.md
├── screenshots/                  # hasil Praktikum 10 (tanpa awalan) dan Praktikum 11 (p11_*.png)
└── lab10_php_oop/
    ├── .htaccess                 # URL rewrite
    ├── config.php                # konfigurasi database
    ├── index.php                 # front controller, routing whitelist, proteksi route   [DIUBAH]
    ├── assets/style.css
    ├── class/
    │   ├── Auth.php              # check, user, requireLogin, requireRole                [BARU]
    │   ├── Database.php          # + findUserByEmail, registerUser                       [DIUBAH]
    │   ├── Form.php              # field password mendukung minlength                    [DIUBAH]
    │   └── helpers.php           # e(), CSRF, flash message, redirect
    ├── module/
    │   ├── artikel/              # CRUD artikel (Praktikum 10)
    │   ├── kategori/             # CRUD kategori (Praktikum 10)
    │   ├── user/                 # CRUD pengguna (khusus admin, tambah user memakai password) [DIUBAH]
    │   ├── auth/                 # register.php, login.php, logout.php                   [BARU]
    │   ├── dashboard/            # index.php, profil.php                                 [BARU]
    │   └── admin/kelola.php      # halaman khusus admin                                  [BARU]
    ├── template/                 # header.php, footer.php, sidebar.php (menu dinamis)    [sidebar DIUBAH]
    └── sql/
        ├── database.sql          # skema lengkap (instalasi baru)                        [DIUBAH]
        └── migration_users_p11.sql  # migrasi tabel users                                [BARU]
```

## 6. Perubahan pada Project Praktikum 10
| File | Perubahan |
|---|---|
| `class/Auth.php` | Class baru: `check()`, `user()`, `requireLogin()` (redirect + pesan "Silakan login terlebih dahulu."), `requireRole()` (HTTP 403) |
| `class/Database.php` | Method baru `findUserByEmail()` dan `registerUser()` (prepared statement). `getAllUsers()` kini menyertakan `role`. Constructor, koneksi, dan CRUD lama tidak diubah |
| `class/Form.php` | Field `password` mendukung atribut HTML5 `minlength` |
| `index.php` | `session_start()` paling awal (cookie `HttpOnly`, `SameSite=Lax`, `use_strict_mode`), memuat `Auth.php`, menambah route autentikasi/dashboard/admin ke whitelist, serta `$protectedRoutes` dan `$adminRoutes` |
| `module/auth/*` | Registrasi, login, dan logout |
| `module/dashboard/*` | Dashboard dan profil dari data session |
| `module/admin/kelola.php` | Daftar pengguna beserta role, hanya untuk admin |
| `module/user/*` | Dibatasi untuk admin. Tambah pengguna kini meminta password yang di-hash dan role otomatis `user`. Admin tidak dapat menghapus akunnya sendiri |
| `template/sidebar.php` | Menu berbeda untuk tamu, user, dan admin |
| `sql/*` | Skema `users` baru dan skrip migrasi |

## 7. Daftar Route dan Hak Akses
URL aplikasi: `http://localhost/lab10_php_oop/<modul>/<halaman>`

| Route | Akses |
|---|---|
| `/artikel/index` (default), `/kategori/index` | Publik |
| `/artikel/tambah`, `/artikel/ubah?id=N`, `/artikel/hapus` | Harus login |
| `/kategori/tambah`, `/kategori/ubah?id=N`, `/kategori/hapus` | Harus login |
| `/auth/register`, `/auth/login` | Publik (jika sudah login diarahkan ke dashboard) |
| `/auth/logout` | POST + token CSRF |
| `/dashboard/index`, `/dashboard/profil` | Harus login |
| `/admin/kelola`, `/user/index`, `/user/tambah`, `/user/ubah?id=N`, `/user/hapus` | Role **admin** (user biasa mendapat **403**) |
| Route lain (mis. `/admin/rahasia`) | **404** (tidak ada di whitelist) |

## 8. Alur Autentikasi
1. Browser mengirim email dan password (POST + token CSRF) ke `/auth/login`.
2. Server mencari akun dengan `findUserByEmail()` (prepared statement).
3. `password_verify()` mencocokkan password dengan `password_hash` di database.
4. Jika cocok: `session_regenerate_id(true)`, lalu `$_SESSION["user"]` diisi (id, nama, email, role) dan pengguna diarahkan ke `/dashboard/index`.
5. Setiap request ke route terproteksi diperiksa di `index.php` sebelum template menghasilkan output.
6. Logout mengosongkan session, menghapus cookie, dan menghancurkan session di server.

## 9. Fitur Keamanan
- Password disimpan dengan `password_hash(PASSWORD_DEFAULT)` dan diperiksa dengan `password_verify()`. Password asli dan hash tidak masuk ke session.
- Prepared statement pada semua query. Nama tabel dibatasi whitelist dan nama kolom dibatasi pola regex.
- `session_start()` paling awal, `session_regenerate_id(true)` setelah login (mencegah *session fixation*), cookie `HttpOnly` dan `SameSite=Lax`.
- Pemeriksaan autentikasi dan role di **sisi server** (router dan `Auth`), bukan hanya dengan menyembunyikan menu.
- Pesan gagal login yang generik: *"Email atau password tidak sesuai."* (tidak membocorkan apakah email terdaftar).
- Router whitelist (mencegah *Local File Inclusion*), escaping output (XSS), token CSRF pada form dan logout.
- Role admin tidak dapat dipilih lewat form registrasi (mencegah *privilege escalation*). Role admin hanya diatur manual lewat SQL.
- Error teknis dicatat lewat `error_log()`, pengguna hanya melihat pesan umum.

## 10. Persiapan dan Pengecekan Awal
**XAMPP: Apache dan MySQL berjalan**

<img src="screenshots/p11_01_xampp_running.png" alt="XAMPP Control Panel" width="700">

**Folder project di `htdocs`**

<img src="screenshots/p11_02_folder_htdocs.png" alt="Folder project di htdocs" width="700">

**Struktur tabel `users` di phpMyAdmin**

<img src="screenshots/p11_03_struktur_tabel_users.png" alt="Struktur tabel users" width="700">

Tabel `users` memiliki kolom `id`, `nama`, `email` (UNIQUE), `password_hash`, dan `role`.

**Praktikum 10 tetap berjalan (`/artikel/index`)**

<img src="screenshots/p11_04_artikel_index_publik.png" alt="Daftar artikel" width="700">

Daftar artikel tetap tampil dengan template yang sama. Sebelum login, sidebar hanya menampilkan menu Login dan Registrasi.

**Struktur direktori di VS Code**

<img src="screenshots/p11_05_struktur_direktori.png" alt="Struktur direktori project" width="300">

File baru dan yang diubah: `Auth.php`, `module/auth/`, `module/dashboard/`, `module/admin/`, dan `migration_users_p11.sql`.

## 11. Pengujian dan Hasil
### 11.1 Ringkasan 12 skenario modul
| No | Skenario | Hasil yang diharapkan | Bukti |
|---|---|---|---|
| 1 | Akses `/auth/register` | Form registrasi tampil | SS-06 |
| 2 | Data kosong / email tidak valid | Validasi server menolak | SS-08 |
| 3 | Password kurang dari 8 karakter | Registrasi ditolak | SS-07 |
| 4 | Email sudah digunakan | Pesan "Email sudah terdaftar." | SS-08b |
| 5 | Registrasi valid | Data tersimpan, password berupa hash | SS-09, SS-10 |
| 6 | Login dengan password salah | Ditolak dengan pesan umum | SS-11 |
| 7 | Login benar | Session dibuat, dashboard terbuka | SS-13 |
| 8 | Akses dashboard tanpa login | Dialihkan ke login | SS-12 |
| 9 | Refresh dashboard | Status login tetap aktif | SS-13 (session bertahan) |
| 10 | Logout lalu akses dashboard | Session berakhir, akses ditolak | SS-18, SS-19 |
| 11 | Akses route tidak terdaftar | Router menampilkan 404 | SS-20 |
| 12 | Role `user` membuka route admin | Server menolak dengan 403 | SS-15 |

### 11.2 Pengujian registrasi
**Form registrasi (`/auth/register`)**

<img src="screenshots/p11_06_register_form.png" alt="Form registrasi" width="700">

Form berisi Nama Lengkap, Email, Password, dan Konfirmasi Password. Tidak ada pilihan role.

**Password kurang dari 8 karakter**

<img src="screenshots/p11_07_register_password_pendek.png" alt="Password kurang dari 8 karakter" width="700">

Validasi server menolak password pendek (atribut `minlength` dihapus lewat Inspect untuk membuktikan validasi tidak hanya di browser). Data nama dan email yang sudah diisi tidak hilang.

**Data kosong / email tidak valid**

<img src="screenshots/p11_08_register_data_kosong.png" alt="Data kosong ditolak" width="700">

Pesan *"Nama dan email yang valid wajib diisi."* tampil ketika nama kosong atau email tidak valid.

**Email sudah terdaftar**

<img src="screenshots/p11_08b_register_email_duplikat.png" alt="Email sudah terdaftar" width="700">

Registrasi dengan email yang sudah ada ditolak dengan pesan *"Email sudah terdaftar."* Pengecekan dilakukan oleh `findUserByEmail()` dan diperkuat indeks UNIQUE pada kolom `email`. Nama dan email yang sudah diisi tidak hilang.

**Registrasi berhasil**

<img src="screenshots/p11_09_register_sukses.png" alt="Registrasi berhasil" width="700">

Setelah data valid disimpan, pengguna diarahkan ke halaman login dengan pesan sukses (flash message).

**Password tersimpan sebagai hash**

<img src="screenshots/p11_10_hash_password_db.png" alt="Kolom password_hash di phpMyAdmin" width="700">

Kolom `password_hash` akun baru berisi hash bcrypt berawalan `$2y$`, bukan password asli. Akun data awal berisi placeholder `!`, dan semua akun berrole `user`.

### 11.3 Pengujian login, dashboard, dan session
**Login gagal (pesan umum)**

<img src="screenshots/p11_11_login_gagal.png" alt="Login gagal" width="700">

Password salah menghasilkan pesan *"Email atau password tidak sesuai."* Email tetap terisi dan pesan tidak membedakan email tidak terdaftar dengan password salah.

**Dashboard tanpa login dialihkan ke login**

<img src="screenshots/p11_12_dashboard_tanpa_login.png" alt="Dashboard tanpa login" width="700">

Router memeriksa session di sisi server lalu mengalihkan ke `/auth/login` dengan pesan *"Silakan login terlebih dahulu."*

**Login berhasil dan dashboard tampil**

<img src="screenshots/p11_13_dashboard_login.png" alt="Dashboard setelah login" width="700">

Dashboard menampilkan nama, email, dan role dari session. Sidebar berubah menjadi Dashboard, Profil, Tambah Artikel, dan tombol Logout. Refresh (F5) tetap mempertahankan status login.

**Halaman profil**

<img src="screenshots/p11_14_profil.png" alt="Halaman profil" width="700">

Profil membaca nama, email, dan role dari `$_SESSION["user"]`.

**Cookie session**

<img src="screenshots/p11_21_cookie_phpsessid.png" alt="Cookie PHPSESSID di DevTools" width="800">

Cookie `PHPSESSID` bertanda **HttpOnly** dan **SameSite = Lax**.

### 11.4 Pengujian role dan hak akses
**User biasa ditolak di route admin (403)**

<img src="screenshots/p11_15_admin_403.png" alt="403 pada admin/kelola" width="700">

Akun berrole `user` yang membuka `/admin/kelola` ditolak server dengan HTTP 403.

**Menjadikan akun sebagai admin lewat phpMyAdmin**

<img src="screenshots/p11_16_update_role_admin.png" alt="UPDATE role admin" width="700">

```sql
UPDATE users SET role = 'admin' WHERE email = 'admin@example.com';
```
Role admin hanya diatur manual lewat SQL dan tidak dapat dipilih pada form registrasi publik.

**Admin berhasil membuka `/admin/kelola`**

<img src="screenshots/p11_17_admin_kelola.png" alt="Admin membuka halaman kelola" width="700">

Setelah login ulang sebagai admin, sidebar menampilkan menu Pengguna dan Kelola (Admin), dan tabel seluruh pengguna beserta role tampil.

### 11.5 Pengujian logout dan route tidak terdaftar
**Logout kembali ke halaman login**

<img src="screenshots/p11_18_logout.png" alt="Setelah logout" width="700">

Session dikosongkan, cookie dihapus, `session_destroy()` dipanggil, lalu pengguna kembali ke halaman login. Sidebar hanya menampilkan Login dan Registrasi.

**Dashboard setelah logout ditolak**

<img src="screenshots/p11_19_dashboard_setelah_logout.png" alt="Dashboard setelah logout" width="700">

Mengakses `/dashboard/index` setelah logout kembali dialihkan ke login.

**Route tidak terdaftar (404)**

<img src="screenshots/p11_20_route_404.png" alt="Halaman 404" width="700">

`/admin/rahasia` tidak ada di whitelist sehingga router tidak memuat file apa pun dan menampilkan 404.

## 12. Akun Uji
| Email | Role | Keterangan |
|---|---|---|
| `uji@example.com` | `user` | Akun uji untuk registrasi, login, dashboard, dan pengujian 403 |
| `admin@example.com` | `admin` | Dijadikan admin lewat `UPDATE` di phpMyAdmin |
| `budi@example.com`, `siti@example.com` | `user` | Data awal Praktikum 10, hash `!` (tidak bisa login) |

Password akun uji sengaja **tidak** dicantumkan di repository. Buat akun sendiri lewat `/auth/register`.

## 13. Kendala dan Solusi
| Kendala | Penyebab | Solusi |
|---|---|---|
| Tambah pengguna di modul Praktikum 10 gagal setelah tabel `users` diubah | Kolom `password_hash` kini `NOT NULL` sedangkan form lama tidak mengisinya | Form tambah pengguna ditambah field password yang di-hash lewat `registerUser()`, dan modul `user` dibatasi untuk admin |
| Akun data awal tidak bisa login | Akun lama tidak punya password | Hash diisi placeholder `!` pada migrasi (bukan plain text) dan akun baru dibuat lewat registrasi |
| Role admin tidak terbaca setelah `UPDATE` | Role disimpan di session saat login, sehingga session lama tidak berubah | Logout lalu login ulang setelah role diubah |
| URL berubah jika nama folder berbeda dari contoh modul (`/Lab10Web/`) | Modul memakai URL tetap | Memakai konstanta `BASE_URL` otomatis dan helper `redirect()`, sehingga hanya `RewriteBase` di `.htaccess` yang perlu disesuaikan |

## 14. Catatan
- Halaman latihan lama `user_form.php` memakai `insertUser()` tanpa password sehingga tidak cocok dengan skema baru. Gunakan `/auth/register` atau modul `/user/tambah` (admin).
- Logout memakai POST dan token CSRF karena mengubah state aplikasi.

---

## 15. Lampiran: Dokumentasi Praktikum 10
Dokumentasi berikut adalah hasil Praktikum 10 yang menjadi fondasi Praktikum 11.

### 15.1 Kebutuhan Perangkat
- PHP 7.4+ (diuji pada PHP 8.3) dengan ekstensi `mysqli`
- Apache dengan `mod_rewrite` aktif (XAMPP / Laragon)
- MySQL / MariaDB
- Browser dan Visual Studio Code
- Git

### 15.2 Instalasi
1. Jalankan **Apache** dan **MySQL** (XAMPP Control Panel / Laragon → *Start All*).
2. Salin folder **`lab10_php_oop`** ke docroot web server:
   - XAMPP: `C:\xampp\htdocs\lab10_php_oop`
   - Laragon: `C:\laragon\www\lab10_php_oop`
3. Buat database (pilih salah satu):
   - **phpMyAdmin**: buka `http://localhost/phpmyadmin` → tab *Import* → pilih `lab10_php_oop/sql/database.sql` → *Go*.
   - **Terminal**: `mysql -u root -p < lab10_php_oop/sql/database.sql`
4. Buka aplikasi di **http://localhost/lab10_php_oop/**

### 15.3 Konfigurasi Database
Edit `lab10_php_oop/config.php`:

```php
$config = [
    "host"     => "localhost",
    "username" => "root",
    "password" => "",          // isi bila MySQL Anda memakai password
    "db_name"  => "latihan_oop"
];
```

Konfigurasi URL rewrite pada `lab10_php_oop/.htaccess`:

```apache
RewriteBase /lab10_php_oop/   # samakan dengan nama folder project
```

Pastikan `mod_rewrite` aktif dan `AllowOverride All` berlaku untuk docroot (default pada XAMPP/Laragon sudah aktif).

### 15.4 Struktur Folder
```
lab10_php_oop/
├── .htaccess              # aturan URL rewrite
├── config.php             # konfigurasi koneksi database
├── index.php              # front controller + router (whitelist)
├── class/
│   ├── Database.php       # class library: koneksi & CRUD (prepared statement)
│   ├── Form.php           # class library: form dinamis
│   └── helpers.php        # e(), CSRF, flash message, redirect
├── module/
│   ├── artikel/           # index, tambah, ubah, hapus (+ _form.php)
│   ├── kategori/          # index, tambah, ubah, hapus (+ _form.php)
│   └── user/              # index, tambah, ubah, hapus (+ _form.php)
├── template/              # header.php, sidebar.php, footer.php
├── assets/style.css
├── sql/database.sql       # skema + data awal
└── (file latihan)  mobil.php, mahasiswa.php, produk.php,
                    form_input.php, form_terima.php,
                    test_koneksi.php, user_form.php
```

### 15.5 Daftar Route
URL aplikasi: `http://localhost/lab10_php_oop/<modul>/<halaman>`

| Route | Fungsi |
|---|---|
| `/artikel/index` (default) | Daftar artikel |
| `/artikel/tambah` | Form tambah artikel |
| `/artikel/ubah?id=N` | Form ubah artikel |
| `/artikel/hapus` | Hapus artikel (POST + token CSRF) |
| `/kategori/index` · `tambah` · `ubah?id=N` · `hapus` | CRUD kategori |
| `/user/index` · `tambah` · `ubah?id=N` · `hapus` | CRUD pengguna |
| route lain (mis. `/admin/rahasia`) | **404** (tidak ada di whitelist) |

Halaman latihan (langsung dibuka tanpa router):

| URL | Latihan |
|---|---|
| `/mobil.php` | Class Mobil (materi 2.2) |
| `/mahasiswa.php` | Latihan 1 — class Mahasiswa |
| `/form_input.php` → `/form_terima.php` | Latihan 2 — Form dinamis |
| `/test_koneksi.php` | Latihan 3 — uji koneksi database |
| `/user_form.php` | Integrasi Form + Database (baca, insert, delete) |
| `/produk.php` | Pengayaan A — class Produk |

### 15.6 Langkah Pengujian
1. Buka `/artikel/index` → daftar artikel tampil dengan template (header, sidebar, footer).
2. **Create**: `/artikel/tambah` → isi form → *Simpan* → muncul pesan sukses, data masuk daftar.
3. **Validasi**: kosongkan judul/kategori/status → pesan kesalahan tampil dan data lain **tidak hilang**.
4. **Update**: klik *Ubah* → form terisi data lama → ubah → *Perbarui*.
5. **Delete**: klik *Hapus* → konfirmasi → data terhapus.
6. **Karakter khusus**: isi judul dengan `O'Reilly "PHP"; DROP TABLE artikel;--` → tersimpan sebagai teks biasa, tabel tetap aman.
7. **404**: buka `/admin/rahasia` dan `/artikel/index/x` → halaman 404.
8. Ulangi langkah 2–5 pada `/kategori/index` dan `/user/index` (email duplikat/tidak valid ditolak).

### 15.7 Fitur Keamanan yang Diterapkan
- **Prepared statement** pada semua operasi database; nama tabel dibatasi *whitelist*, nama kolom dibatasi pola regex.
- **Router whitelist** — path file tidak pernah dibentuk langsung dari input URL.
- **Escaping HTML** (`htmlspecialchars`) pada semua output → mencegah XSS.
- **Token CSRF** pada semua form tambah/ubah/hapus; hapus hanya via POST.
- Error teknis dicatat ke `error_log`, pengguna hanya melihat pesan umum.

### 15.8 Tampilan Hasil
Berikut hasil tampilan aplikasi beserta penjelasan singkat untuk setiap gambar.

#### Latihan Class dan Object

**Class Mobil (`mobil.php`)**

<img src="screenshots/01b_hasil_mobil.png" alt="Class Mobil (mobil.php)" width="700">

Halaman ini menampilkan dua object dari class `Mobil`. `$mobilA` dibuat tanpa argumen sehingga memakai nilai default (BMW, Biru), lalu warnanya diganti lewat `gantiWarna("Merah")`. `$mobilB` (Toyota, Hijau) tidak ikut berubah, sehingga terbukti setiap object menyimpan datanya sendiri.

**Latihan 1 — Class Mahasiswa (`mahasiswa.php`)**

<img src="screenshots/02b_hasil_mahasiswa.png" alt="Latihan 1 — Class Mahasiswa (mahasiswa.php)" width="700">

Tiga object `Mahasiswa` ditampilkan dengan `tampilkanData()`. Setelah `ubahProgramStudi()` dipanggil pada object kedua, hanya data object tersebut yang berubah, sedangkan object pertama dan ketiga tetap.

**Pengayaan A — Class Produk (`produk.php`)**

<img src="screenshots/03b_hasil_produk.png" alt="Pengayaan A — Class Produk (produk.php)" width="700">

Output class `Produk` yang menampilkan data awal, lalu data setelah method `ubahHarga()` dan `tambahStok()` dijalankan. Property bersifat `private`, sehingga perubahan hanya bisa dilakukan melalui method.

#### Class Form dan Database

**Form dinamis (`form_input.php`)**

<img src="screenshots/05b_hasil_form_input.png" alt="Form dinamis (form_input.php)" width="700">

Seluruh form dibangun oleh class `Form` melalui `addField()` dan `displayForm()`. Field yang tampil mencakup text, email, password, tanggal lahir, radio, select, checkbox, dan textarea, lengkap dengan atribut `required` dan nilai default.

**Halaman penerima POST (`form_terima.php`)**

<img src="screenshots/05c_hasil_form_terima.png" alt="Halaman penerima POST (form_terima.php)" width="700">

Data hasil kiriman form ditampilkan kembali. Input yang mengandung tag HTML tampil sebagai teks biasa karena di-escape dengan `htmlspecialchars`, checkbox hobi terkirim sebagai array, dan password tidak ditampilkan.

**Database `latihan_oop`**

<img src="screenshots/07a_terminal_db.png" alt="Database latihan_oop" width="700">

Tampilan phpMyAdmin yang memperlihatkan tabel hasil import `sql/database.sql` (`users`, `kategori`, `artikel`) di panel kiri, serta isi tabel `users` berupa data awal.

**Uji koneksi database (`test_koneksi.php`)**

<img src="screenshots/07b_test_koneksi.png" alt="Uji koneksi database (test_koneksi.php)" width="700">

Halaman ini membuat object `Database` dan menampilkan pesan bahwa koneksi ke database `latihan_oop` berhasil. Pengaturan koneksi diambil dari `config.php`.

**Insert user berhasil (`user_form.php`)**

<img src="screenshots/08b_user_form_sukses.png" alt="Insert user berhasil (user_form.php)" width="700">

Form dibuat oleh class `Form`, data disimpan oleh `insertUser()` memakai prepared statement. Setelah disimpan muncul pesan sukses dan user baru tampil pada daftar di bawah form.

**Validasi email tidak valid**

<img src="screenshots/08c_user_form_invalid.png" alt="Validasi email tidak valid" width="700">

Validasi dilakukan di sisi server dengan `filter_var(FILTER_VALIDATE_EMAIL)`. Email yang formatnya salah ditolak dan pesan kesalahan ditampilkan, sehingga data tidak masuk ke database.

**Email duplikat ditangani**

<img src="screenshots/08d_user_form_duplikat.png" alt="Email duplikat ditangani" width="700">

Email yang sudah terdaftar melanggar `UNIQUE constraint`. Error tersebut ditangkap dengan `try/catch` dan ditampilkan sebagai pesan yang ramah, bukan pesan error teknis dari database.

#### Routing

**Uji routing: 200 dan 404**

<img src="screenshots/09e_uji_route.png" alt="Uji routing: 200 dan 404" width="700">

Hasil pengujian route lewat terminal. Route yang terdaftar pada whitelist (`/artikel/index`, `/artikel/tambah`, `/artikel/ubah?id=1`) menghasilkan kode 200, sedangkan route yang tidak terdaftar atau berbahaya menghasilkan 404.

**Halaman 404**

<img src="screenshots/12_halaman_404.png" alt="Halaman 404" width="700">

Tampilan ketika membuka route yang tidak ada di whitelist, misalnya `/admin/rahasia`. Router tidak memuat file apa pun dari path tersebut dan menampilkan halaman 404 beserta menu navigasi.

#### CRUD Artikel

**Daftar artikel (`/artikel/index`)**

<img src="screenshots/10a_artikel_index.png" alt="Daftar artikel (/artikel/index)" width="700">

Halaman utama modul artikel yang menampilkan data dalam tabel. Tampilan memakai template bersama, yaitu header, sidebar, dan footer, serta menyediakan tombol Tambah, Ubah, dan Hapus.

**Form tambah artikel (`/artikel/tambah`)**

<img src="screenshots/10b_artikel_tambah.png" alt="Form tambah artikel (/artikel/tambah)" width="700">

Form berisi judul, kategori, status, tag, dan isi. Seluruh elemen form dibuat oleh class `Form`, dan daftar kategori diambil dari database.

**Validasi form tambah artikel**

<img src="screenshots/10c_artikel_tambah_error.png" alt="Validasi form tambah artikel" width="700">

Saat ada field wajib yang kosong, pesan kesalahan tampil pada field terkait. Data yang sudah diisi pada field lain tidak hilang, sehingga pengguna tidak perlu mengetik ulang.

**Tambah artikel berhasil**

<img src="screenshots/10d_artikel_tambah_sukses.png" alt="Tambah artikel berhasil" width="700">

Setelah data valid disimpan, aplikasi mengarahkan kembali ke daftar artikel dan menampilkan pesan sukses (flash message). Artikel baru terlihat pada daftar.

**Form ubah artikel (`/artikel/ubah?id=1`)**

<img src="screenshots/10e_artikel_ubah_form.png" alt="Form ubah artikel (/artikel/ubah?id=1)" width="700">

Form ubah otomatis terisi dengan data lama artikel yang dipilih berdasarkan `id`. Jika `id` tidak ditemukan, aplikasi menampilkan halaman 404.

**Ubah artikel berhasil**

<img src="screenshots/10f_artikel_ubah_sukses.png" alt="Ubah artikel berhasil" width="700">

Setelah data diperbarui, muncul pesan sukses dan perubahan langsung terlihat pada daftar artikel.

**Hapus artikel**

<img src="screenshots/10g_artikel_hapus.png" alt="Hapus artikel" width="700">

Penghapusan hanya dilakukan lewat request POST yang disertai token CSRF, bukan lewat link biasa. Setelah berhasil, muncul pesan sukses dan artikel hilang dari daftar.

**Uji karakter khusus**

<img src="screenshots/10h_uji_sql_injection.png" alt="Uji karakter khusus" width="700">

Judul diisi tanda kutip, `DROP TABLE artikel;--`, dan tag `<script>`. Semuanya tersimpan sebagai teks biasa berkat prepared statement dan escaping output, tabel `artikel` tetap aman, dan skrip tidak dieksekusi.

#### CRUD Kategori

**Daftar kategori (`/kategori/index`)**

<img src="screenshots/11a_kategori_index.png" alt="Daftar kategori (/kategori/index)" width="700">

Halaman modul kategori yang menampilkan seluruh kategori dan menyediakan aksi tambah, ubah, serta hapus.

**Validasi nama kategori duplikat**

<img src="screenshots/11b_kategori_duplikat.png" alt="Validasi nama kategori duplikat" width="700">

Nama kategori yang sudah ada ditolak dan aplikasi menampilkan pesan bahwa nama tersebut sudah digunakan, tanpa menampilkan error teknis.

### 15.9 Catatan
Project CRUD dari praktikum sebelumnya dapat dipindahkan ke `module/<nama>/` lalu didaftarkan pada array `$routes` di `index.php` (lihat modul `artikel` sebagai contoh).
