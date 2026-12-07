<?php
// Instalasi otomatis: membuat database, tabel, dan data contoh. Hapus file ini setelah dijalankan.
$pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE DATABASE IF NOT EXISTS kegiatan CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
$pdo->exec('USE kegiatan');
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach (['progress_logs', 'documents', 'activities', 'users'] as $t) $pdo->exec("DROP TABLE IF EXISTS $t");
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

$pdo->exec("CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL, role ENUM('Admin','Pelaksana') NOT NULL DEFAULT 'Pelaksana') ENGINE=InnoDB");
$pdo->exec("CREATE TABLE activities (
  id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200) NOT NULL,
  type ENUM('Pelatihan','Penelitian','Pengabdian Masyarakat') NOT NULL,
  owner_id INT NOT NULL, location VARCHAR(150) NOT NULL DEFAULT '',
  start_date DATE NOT NULL, end_date DATE NOT NULL, budget DECIMAL(14,0) NOT NULL DEFAULT 0,
  progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('Direncanakan','Berjalan','Selesai','Tertunda') NOT NULL DEFAULT 'Direncanakan',
  description TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id)) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE documents (
  id INT AUTO_INCREMENT PRIMARY KEY, activity_id INT NOT NULL, doc_type ENUM('Proposal','Laporan','Foto') NOT NULL,
  original_name VARCHAR(200) NOT NULL, stored_name VARCHAR(80) NOT NULL, size INT NOT NULL,
  uploaded_by INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id)) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE progress_logs (
  id INT AUTO_INCREMENT PRIMARY KEY, activity_id INT NOT NULL, progress TINYINT UNSIGNED NOT NULL,
  note VARCHAR(255) NOT NULL DEFAULT '', user_id INT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id)) ENGINE=InnoDB");

// Data contoh (sandi: password123)
$h = password_hash('password123', PASSWORD_DEFAULT);
$u = $pdo->prepare('INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)');
foreach ([['Administrator', 'admin@kampus.test', 'Admin'], ['Dr. Rina Pelaksana', 'rina@kampus.test', 'Pelaksana'], ['Budi Santoso, M.T.', 'budi@kampus.test', 'Pelaksana']] as $r)
    $u->execute([$r[0], $r[1], $h, $r[2]]);

$a = $pdo->prepare('INSERT INTO activities(title,type,owner_id,location,start_date,end_date,budget,progress,status,description) VALUES(?,?,?,?,?,?,?,?,?,?)');
$rows = [
  ['Pelatihan Pemrograman Web untuk Mahasiswa', 'Pelatihan', 2, 'Lab Komputer 2', '2026-09-01', '2026-10-15', 7500000, 100, 'Selesai', 'Pelatihan HTML, CSS, JavaScript, dan PHP untuk 40 mahasiswa.'],
  ['Penelitian Sistem Rekomendasi Produk UMKM', 'Penelitian', 2, 'Laboratorium Informatika', '2026-08-15', '2027-01-30', 25000000, 60, 'Berjalan', 'Penelitian algoritma rekomendasi berbasis histori pembelian.'],
  ['Pengabdian Digitalisasi UMKM Desa Sukolilo', 'Pengabdian Masyarakat', 3, 'Desa Sukolilo, Surabaya', '2026-10-01', '2026-12-20', 12000000, 45, 'Berjalan', 'Pendampingan pembuatan toko online untuk pelaku UMKM desa.'],
  ['Pelatihan Keamanan Aplikasi Web', 'Pelatihan', 3, 'Aula Fakultas', '2026-11-10', '2026-12-30', 5000000, 20, 'Tertunda', 'Pelatihan OWASP Top 10 untuk dosen dan mahasiswa. Jadwal menunggu narasumber.'],
  ['Penelitian Analisis Performa Aplikasi Berskala Besar', 'Penelitian', 2, 'Laboratorium Jaringan', '2027-01-05', '2027-05-30', 18000000, 0, 'Direncanakan', 'Pengukuran performa dan skalabilitas aplikasi web.'],
  ['Pengabdian Literasi Digital SMA Negeri', 'Pengabdian Masyarakat', 3, 'SMA Negeri 5 Surabaya', '2026-09-20', '2026-11-30', 6000000, 80, 'Berjalan', 'Penyuluhan literasi digital dan keamanan data pribadi bagi siswa.'],
];
foreach ($rows as $r) $a->execute($r);

$l = $pdo->prepare('INSERT INTO progress_logs(activity_id,progress,note,user_id,created_at) VALUES(?,?,?,?,?)');
foreach ([[1, 30, 'Materi dan peserta siap', 2, '2026-09-10'], [1, 70, 'Sesi praktik selesai', 2, '2026-10-01'], [1, 100, 'Pelatihan selesai, laporan dikirim', 2, '2026-10-15'],
  [2, 20, 'Studi pustaka selesai', 2, '2026-09-05'], [2, 40, 'Pengumpulan data', 2, '2026-10-10'], [2, 60, 'Implementasi algoritma', 2, '2026-11-20'],
  [3, 15, 'Survei lokasi', 3, '2026-10-08'], [3, 30, 'Pelatihan tahap 1', 3, '2026-10-25'], [3, 45, 'Pendampingan toko online', 3, '2026-11-18'],
  [4, 20, 'Penyusunan modul', 3, '2026-11-12'], [6, 40, 'Sesi 1 dan 2 selesai', 3, '2026-10-12'], [6, 80, 'Sesi 3 sampai 5 selesai', 3, '2026-11-15']] as $r) $l->execute($r);

echo 'Instalasi selesai. Database kegiatan siap. Hapus install.php, lalu buka <a href="login.php">halaman login</a>.';
