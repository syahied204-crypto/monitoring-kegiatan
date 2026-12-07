# Dokumentasi Pengujian

Pengujian dilakukan pada 7 Desember 2026 dengan PHP 8.3 dan MariaDB 10.11 (kompatibel dengan MySQL di XAMPP), menggunakan data contoh dari `install.php`. Akun yang dipakai: `admin@kampus.test`, `rina@kampus.test` (pemilik kegiatan 1, 2, 5), dan `budi@kampus.test` (pemilik kegiatan 3, 4, 6).

## 1. Black Box Testing
| No | Fitur | Skenario / Masukan | Hasil yang diharapkan | Hasil | Status |
|---|---|---|---|---|---|
| B1 | Login | Email dan sandi benar | Masuk ke dashboard | Diarahkan ke `index.php` | Lulus |
| B2 | Login | Sandi salah | Pesan "Email atau sandi salah." | Pesan tampil | Lulus |
| B3 | Hak akses | Buka `index.php` tanpa login | Diarahkan ke login | Redirect ke `login.php` | Lulus |
| B4 | Tambah kegiatan | Tanggal selesai sebelum tanggal mulai | Ditolak dengan pesan | "Tanggal selesai tidak boleh sebelum tanggal mulai." | Lulus |
| B5 | Tambah kegiatan | Judul berisi `<script>alert(1)</script>` | Tampil sebagai teks, tidak dieksekusi | Teks ter-escape (`&lt;script&gt;`) | Lulus |
| B6 | Pencarian | Masukan `' OR 1=1 --` | Tidak error, tanpa kebocoran data | Halaman normal (kode 200) | Lulus |
| B7 | Hak akses | Rina membuka `form.php?id=6` (milik Budi) | Ditolak | HTTP 403 | Lulus |
| B8 | Hak akses | Rina mengubah progres kegiatan 6 (milik Budi) | Ditolak | HTTP 403, data tidak berubah | Lulus |
| B9 | CSRF | Kirim formulir progres tanpa token | Ditolak | HTTP 400 | Lulus |
| B10 | Progres | Kegiatan Direncanakan diisi 30% | Status menjadi Berjalan | Berjalan | Lulus |
| B11 | Progres | Diisi 100% | Status menjadi Selesai | Selesai | Lulus |
| B12 | Progres | Diturunkan dari Selesai ke 70% | Status kembali Berjalan | Berjalan | Lulus |
| B13 | Progres | Kegiatan Berjalan diubah 60% ke 75% | Status tetap Berjalan | Berjalan | Lulus |
| B14 | Unggah | PDF valid, jenis Proposal | Tersimpan | "Dokumen berhasil diunggah." | Lulus |
| B15 | Unggah | PNG valid, jenis Foto | Tersimpan, thumbnail tampil | Berhasil | Lulus |
| B16 | Unggah | `shell.php` | Ditolak | "Format tidak diizinkan..." | Lulus |
| B17 | Unggah | Skrip PHP bernama `fake.pdf` | Ditolak (isi bukan PDF) | "Isi file bukan PDF yang valid." | Lulus |
| B18 | Unggah | File 6 MB | Ditolak | "File gagal diunggah (... maksimal 5 MB)." | Lulus |
| B19 | Unggah | PDF dipilih sebagai jenis Foto | Ditolak | "Dokumen jenis Foto harus berformat JPG atau PNG." | Lulus |
| B20 | Unduh | Unduh dokumen setelah login | File identik dengan aslinya | Identik (`cmp`) | Lulus |
| B21 | Unduh | Unduh tanpa login | Diarahkan ke login | Redirect (302) | Lulus |
| B22 | Hapus dokumen | Hapus dokumen | Data dan file fisik terhapus | File hilang dari `uploads/` | Lulus |
| B23 | Hapus kegiatan | Hapus kegiatan | Kegiatan dan dokumennya terhapus | Terhapus | Lulus |
| B24 | Rekap | Filter jenis dan status tanpa hasil, ekspor PDF | PDF berisi "Tidak ada data" | Sesuai | Lulus |
| B25 | Rekap | Filter periode 2027 | Hanya kegiatan yang beririsan dengan 2027 | 2 kegiatan | Lulus |
| B26 | Ekspor PDF | Ekspor semua kegiatan | PDF valid berisi 6 baris dan ringkasan | Terbaca oleh `pdftotext`, isi sesuai | Lulus |
| B27 | Ekspor Excel | Ekspor jenis Pelatihan | CSV terpisah titik koma dengan baris total | Sesuai | Lulus |
| B28 | Dashboard | Buka dashboard | Kartu, 2 grafik batang, dan progress bar tampil tanpa error JavaScript | Tampil, konsol bersih | Lulus |

## 2. White Box Testing
Diuji pada logika penentuan status saat progres diperbarui (`activity.php`, aksi `progress`).

Graf alir: tiga titik keputusan (K1: progres = 100; K2: progres > 0 dan status Direncanakan; K3: progres < 100 dan status Selesai).
Kompleksitas siklomatik V(G) = jumlah keputusan + 1 = 3 + 1 = **4**, sehingga dibutuhkan minimal 4 jalur independen.

| Jalur | Kondisi | Contoh uji | Hasil |
|---|---|---|---|
| 1 | K1 benar | Progres 100 | Status Selesai (B11) |
| 2 | K1 salah, K2 benar | Progres 30, status Direncanakan | Status Berjalan (B10) |
| 3 | K1 salah, K2 salah, K3 benar | Progres 70, status Selesai | Status Berjalan (B12) |
| 4 | Ketiganya salah | Progres 75, status Berjalan | Status tetap (B13) |

Keempat jalur independen telah diuji dan hasilnya sesuai. Pada pengujian validasi unggah (`activity.php`, aksi `upload`), setiap cabang penolakan (jenis dokumen, galat unggah, ukuran, ekstensi, jenis Foto, isi gambar, isi PDF) juga dicakup oleh B16 sampai B19.

## 3. Catatan
- Pengujian dijalankan otomatis dengan `curl` dan Chromium (tanpa galat JavaScript). Pengujian di browser XAMPP tetap perlu dilakukan untuk tangkapan layar laporan.
- Di XAMPP, `upload_max_filesize` bawaannya sudah di atas 5 MB. Jika di hosting nilainya lebih kecil, unggahan ditolak dengan pesan galat yang sama.
