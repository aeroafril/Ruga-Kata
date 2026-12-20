# We.Sastra

Komunitas sastra: berbagi gambar, puisi, dan cerpen. PHP biasa (tanpa framework, tanpa Composer) + MySQL/MariaDB (mysqli) + HTML/CSS/JS.

## Syarat
- PHP 8.1 atau lebih baru, dengan extension **mysqli**, **gd**, dan **mbstring** aktif (cek lewat `php -m`).
  XAMPP biasanya sudah mengaktifkan ketiganya. Kalau belum: buka `php.ini`, hapus tanda `;` di depan `extension=mysqli`, `extension=gd`, `extension=mbstring`, lalu restart.
- MySQL atau MariaDB (sudah ada di XAMPP).

## Menjalankan (XAMPP)
1. Nyalakan **MySQL** di XAMPP Control Panel.
2. Buka phpMyAdmin, buat database kosong bernama `wesastra` (collation `utf8mb4_unicode_ci`).
3. Salin `.env.example` menjadi `.env`. Bawaan XAMPP (`DB_USER=root`, `DB_PASS` kosong) biasanya sudah cocok. Isi `ADMIN_PASSWORD` dengan password admin pilihan lu.
4. Di terminal, dari folder project:
   ```
   php scripts/migrate.php        (membuat tabel)
   php scripts/seed.php           (membuat akun admin + tema awal)
   php scripts/seed_contoh.php    (opsional: data contoh agar halaman tidak kosong)
   php -S localhost:8000 -t public
   ```
   Kalau `php` tidak dikenali di terminal, pakai path lengkap, mis. `C:\xampp\php\php.exe scripts/migrate.php`.
5. Buka http://localhost:8000. Login admin: username `admin`, password sesuai `ADMIN_PASSWORD`.

Data contoh bisa dihapus kapan saja: `php scripts/seed_contoh.php --hapus`.

Kalau project ditaruh di `htdocs` dan dibuka lewat Apache, isi `APP_BASE` di `.env` (mis. `/aeroafril-we-sastra/public`). File `.htaccess` di tiap folder sudah menutup akses ke selain `public/`.

## Halaman
| Halaman | Isi | Siapa |
|---|---|---|
| `index.php` | Home: karya terbaru, filter Gambar / Puisi / Cerpen | semua |
| `jelajahi.php` | Kelompok tema, search (satu-satunya yang punya kolom cari), karya per tema | semua |
| `karya.php?id=` | Detail karya + komentar. Suka/tidak suka/komentar butuh login | semua |
| `register.php`, `login.php` | Daftar (dengan captcha) dan masuk | tamu |
| `tambah.php` | Unggah gambar, puisi, atau cerpen + pilih tema | user |
| `papan.php` | Papan: karya yang diunggah + karya yang di-like, per jenis | user (tamu: kosong) |
| `editKarya.php` | Edit caption (isi karya tidak bisa diubah) | pemilik |
| `editKomentar.php` | Edit komentar | pemilik |
| `akun.php` | Foto profil, identitas, hapus akun | user |
| `gantiPassword.php` | Ganti password | user |
| `admin/dashboard.php` | Ringkasan angka | admin |
| `admin/kelolaKarya.php` | Cari, filter, hapus karya (termasuk milik user ter-ban) | admin |
| `admin/kelolaUser.php` | Cari, ban (alasan wajib), unban | admin |
| `admin/kelolaTema.php` | Tambah, ubah nama, hapus tema | admin |

## Aturan penting
- **Ban**: karya dan komentar user ter-ban tersembunyi dari publik (tidak dihapus), dan muncul lagi saat di-unban. User yang sedang login langsung dikeluarkan di request berikutnya dan melihat alasan ban saat mencoba masuk.
- **Dislike** tidak ditampilkan ke publik; hanya pemilik karya yang melihat jumlahnya.
- **Papan** terisi otomatis: karya yang diunggah + karya yang di-like. Dislike tidak ikut.
- **Upload gambar**: JPG/PNG/WEBP, maksimal 2 MB dan 6000x6000 piksel. Isi file dicek (bukan hanya ekstensi) dan nama file diacak. Disimpan di `public/uploads/`.
- Admin tidak bisa di-ban dan tidak bisa menghapus akunnya lewat halaman Akun.

## Cara kerja form (sama seperti prosesBiodata.php)
Semua form yang mengubah data dikirim ke `public/aksi.php` (satu pintu). Di sana dicek: metode POST, token CSRF, dan siapa yang boleh (tamu/user/admin). Isi tiap aksi ada di `routes/`. Kalau validasi gagal, error dan isian disimpan di `$_SESSION['error']` dan `$_SESSION['post']`, lalu pengguna dikembalikan ke form, yang membacanya lewat `ambil_form_state()`.
Semua query memakai `prepare` + `bind_param` (fungsi `ambil_semua`, `ambil_satu`, `tulis` di `config/koneksi.php`), tidak ada nilai dari pengguna yang disambung ke teks SQL.

## Struktur
| Folder | Isi |
|---|---|
| `public/` | Satu-satunya yang terbuka dari browser: halaman `.php`, `.css`, `.js`, `img/`, `uploads/` |
| `config/` | `bootstrap.php` (dipanggil di awal tiap halaman), `config.php` (baca .env), `koneksi.php` (mysqli + fungsi query) |
| `middleware/` | `optionalAuth.php` (cek user + ban tiap request), `auth.php` (penjaga halaman) |
| `models/` | Query per tabel: `User`, `Work`, `Theme`, `Comment`, `Reaction` |
| `routes/` | Isi aksi form: `auth`, `karya`, `reaksi`, `komentar`, `akun`, `admin` |
| `includes/` | HTML bersama: `header.php` (sidebar + bilah atas), `footer.php`, `work_card.php` |
| `utils/` | Helper, captcha, upload gambar, pembatas percobaan, pagination |
| `database/` | `schema.sql` (definisi tabel) |
| `scripts/` | Perintah terminal: `migrate.php`, `seed.php`, `seed_contoh.php` |
| `storage/` | File yang dibuat aplikasi (catatan pembatas percobaan login) |

## Foto profil bawaan
`public/img/profil.png` dipakai kalau user belum mengunggah foto. Ganti file itu dengan ikon pilihan lu (mis. dari Icons8), cukup pakai nama yang sama.
"# Ruga-Kata" 
