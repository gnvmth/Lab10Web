# Lab10Web — Praktikum 10: PHP OOP dan Framework Modular

Aplikasi PHP berbasis OOP dengan struktur modular: **class library** (`Form`, `Database`), **front controller + routing whitelist**, **template** bersama, dan **URL rewrite** melalui `.htaccess`. Modul fitur: **Artikel**, **Kategori**, dan **Pengguna** (CRUD lengkap).

| | |
|---|---|
| Nama | Gina Mutmainah |
| NIM | 312510490 |
| Kelas | I252A |
| Dosen Pengampu | Agung Nugroho, S.Kom., M.Kom. |
| Program Studi | Teknik Informatika, Fakultas Teknik |
| Universitas | Universitas Pelita Bangsa |

## 1. Kebutuhan Perangkat
- PHP 7.4+ (diuji pada PHP 8.3) dengan ekstensi `mysqli`
- Apache dengan `mod_rewrite` aktif (XAMPP / Laragon)
- MySQL / MariaDB
- Browser dan Visual Studio Code
- Git

## 2. Instalasi
1. Jalankan **Apache** dan **MySQL** (XAMPP Control Panel / Laragon → *Start All*).
2. Salin folder **`lab10_php_oop`** ke docroot web server:
   - XAMPP: `C:\xampp\htdocs\lab10_php_oop`
   - Laragon: `C:\laragon\www\lab10_php_oop`
3. Buat database (pilih salah satu):
   - **phpMyAdmin**: buka `http://localhost/phpmyadmin` → tab *Import* → pilih `lab10_php_oop/sql/database.sql` → *Go*.
   - **Terminal**: `mysql -u root -p < lab10_php_oop/sql/database.sql`
4. Buka aplikasi di **http://localhost/lab10_php_oop/**

## 3. Konfigurasi Database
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

## 4. Struktur Folder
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

## 5. Daftar Route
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

## 6. Langkah Pengujian
1. Buka `/artikel/index` → daftar artikel tampil dengan template (header, sidebar, footer).
2. **Create**: `/artikel/tambah` → isi form → *Simpan* → muncul pesan sukses, data masuk daftar.
3. **Validasi**: kosongkan judul/kategori/status → pesan kesalahan tampil dan data lain **tidak hilang**.
4. **Update**: klik *Ubah* → form terisi data lama → ubah → *Perbarui*.
5. **Delete**: klik *Hapus* → konfirmasi → data terhapus.
6. **Karakter khusus**: isi judul dengan `O'Reilly "PHP"; DROP TABLE artikel;--` → tersimpan sebagai teks biasa, tabel tetap aman.
7. **404**: buka `/admin/rahasia` dan `/artikel/index/x` → halaman 404.
8. Ulangi langkah 2–5 pada `/kategori/index` dan `/user/index` (email duplikat/tidak valid ditolak).

## 7. Fitur Keamanan yang Diterapkan
- **Prepared statement** pada semua operasi database; nama tabel dibatasi *whitelist*, nama kolom dibatasi pola regex.
- **Router whitelist** — path file tidak pernah dibentuk langsung dari input URL.
- **Escaping HTML** (`htmlspecialchars`) pada semua output → mencegah XSS.
- **Token CSRF** pada semua form tambah/ubah/hapus; hapus hanya via POST.
- Error teknis dicatat ke `error_log`, pengguna hanya melihat pesan umum.

## 8. Tampilan Hasil
Berikut hasil tampilan aplikasi beserta penjelasan singkat untuk setiap gambar.

### Latihan Class dan Object

**Class Mobil (`mobil.php`)**

<img src="screenshots/01b_hasil_mobil.png" alt="Class Mobil (mobil.php)" width="700">

Halaman ini menampilkan dua object dari class `Mobil`. `$mobilA` dibuat tanpa argumen sehingga memakai nilai default (BMW, Biru), lalu warnanya diganti lewat `gantiWarna("Merah")`. `$mobilB` (Toyota, Hijau) tidak ikut berubah, sehingga terbukti setiap object menyimpan datanya sendiri.

**Latihan 1 — Class Mahasiswa (`mahasiswa.php`)**

<img src="screenshots/02b_hasil_mahasiswa.png" alt="Latihan 1 — Class Mahasiswa (mahasiswa.php)" width="700">

Tiga object `Mahasiswa` ditampilkan dengan `tampilkanData()`. Setelah `ubahProgramStudi()` dipanggil pada object kedua, hanya data object tersebut yang berubah, sedangkan object pertama dan ketiga tetap.

**Pengayaan A — Class Produk (`produk.php`)**

<img src="screenshots/03b_hasil_produk.png" alt="Pengayaan A — Class Produk (produk.php)" width="700">

Output class `Produk` yang menampilkan data awal, lalu data setelah method `ubahHarga()` dan `tambahStok()` dijalankan. Property bersifat `private`, sehingga perubahan hanya bisa dilakukan melalui method.

### Class Form dan Database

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

### Routing

**Uji routing: 200 dan 404**

<img src="screenshots/09e_uji_route.png" alt="Uji routing: 200 dan 404" width="700">

Hasil pengujian route lewat terminal. Route yang terdaftar pada whitelist (`/artikel/index`, `/artikel/tambah`, `/artikel/ubah?id=1`) menghasilkan kode 200, sedangkan route yang tidak terdaftar atau berbahaya menghasilkan 404.

**Halaman 404**

<img src="screenshots/12_halaman_404.png" alt="Halaman 404" width="700">

Tampilan ketika membuka route yang tidak ada di whitelist, misalnya `/admin/rahasia`. Router tidak memuat file apa pun dari path tersebut dan menampilkan halaman 404 beserta menu navigasi.

### CRUD Artikel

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

### CRUD Kategori

**Daftar kategori (`/kategori/index`)**

<img src="screenshots/11a_kategori_index.png" alt="Daftar kategori (/kategori/index)" width="700">

Halaman modul kategori yang menampilkan seluruh kategori dan menyediakan aksi tambah, ubah, serta hapus.

**Validasi nama kategori duplikat**

<img src="screenshots/11b_kategori_duplikat.png" alt="Validasi nama kategori duplikat" width="700">

Nama kategori yang sudah ada ditolak dan aplikasi menampilkan pesan bahwa nama tersebut sudah digunakan, tanpa menampilkan error teknis.

## 9. Catatan
Project CRUD dari praktikum sebelumnya dapat dipindahkan ke `module/<nama>/` lalu didaftarkan pada array `$routes` di `index.php` (lihat modul `artikel` sebagai contoh).
