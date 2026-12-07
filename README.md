# Monitoring & Pelaporan Kegiatan Kampus

Aplikasi untuk memonitor pelaksanaan kegiatan kampus (pelatihan, penelitian, pengabdian masyarakat).
Dibangun dengan **PHP native + MySQL + HTML/CSS + JavaScript** (tanpa framework dan tanpa library eksternal).

## Fitur
- **Input & manajemen data kegiatan** (tambah, ubah, hapus, cari, filter jenis dan status).
- **Unggah dokumen** (proposal, laporan, foto) dengan validasi ukuran (maks. 5 MB), ekstensi, dan isi file.
- **Visualisasi progres (JavaScript)**: progress bar animasi, grafik batang di dashboard, grafik garis riwayat progres per kegiatan.
- **Rekapitulasi & ekspor laporan** dengan PHP: PDF (dibuat tanpa library) dan Excel (CSV).
- **Hak akses**: Admin (semua kegiatan) dan Pelaksana (hanya mengubah kegiatan miliknya).

## Cara menjalankan (XAMPP)
1. Salin folder ini ke `C:\xampp\htdocs\monitoring-kegiatan` dan jalankan Apache serta MySQL.
2. Buka `http://localhost/monitoring-kegiatan/install.php` (database `kegiatan`, 4 tabel, dan data contoh dibuat otomatis).
3. Hapus `install.php`, lalu buka `http://localhost/monitoring-kegiatan/`.

Akun contoh (sandi `password123`): `admin@kampus.test` (Admin), `rina@kampus.test` dan `budi@kampus.test` (Pelaksana).

## Struktur
| File | Fungsi |
|---|---|
| `config.php` | Koneksi PDO, konstanta, sesi, CSRF, hak akses |
| `install.php` | Membuat database, tabel, dan data contoh |
| `login.php`, `logout.php` | Autentikasi |
| `index.php` | Dashboard dan grafik |
| `activities.php`, `form.php`, `activity.php` | Daftar, form, dan detail kegiatan (progres, dokumen) |
| `download.php` | Unduh dokumen (wajib login) |
| `report.php`, `pdf.php` | Rekapitulasi, ekspor PDF dan Excel |
| `app.js`, `style.css` | Grafik, animasi, validasi klien, dan tampilan responsif |
| `docs/` | ERD dan dokumentasi pengujian |

Catatan: ukuran unggahan dibatasi 5 MB oleh aplikasi; pastikan `upload_max_filesize` di `php.ini` minimal 5M.
