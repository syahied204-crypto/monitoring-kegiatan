<?php
// Konfigurasi, koneksi database, dan fungsi bantu (sesi, hak akses, CSRF)
session_start();
date_default_timezone_set('Asia/Jakarta');
$pdo = new PDO('mysql:host=localhost;dbname=kegiatan;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

const TYPES = ['Pelatihan', 'Penelitian', 'Pengabdian Masyarakat'];
const STATUSES = ['Direncanakan', 'Berjalan', 'Selesai', 'Tertunda'];
const DOC_TYPES = ['Proposal', 'Laporan', 'Foto'];
const ALLOWED_EXT = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
const MAX_UPLOAD = 5 * 1024 * 1024; // 5 MB

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function user() { return $_SESSION['u'] ?? null; }
function isAdmin() { return (user()['role'] ?? '') === 'Admin'; }
function need($role = null) {
    if (!user()) { header('Location: login.php'); exit; }
    if ($role && user()['role'] !== $role) { http_response_code(403); exit('Akses ditolak.'); }
}
function csrf() { return $_SESSION['t'] ??= bin2hex(random_bytes(16)); }
function chk() {
    if (!hash_equals($_SESSION['t'] ?? '', $_POST['t'] ?? '')) { http_response_code(400); exit('Token tidak valid.'); }
}
// Admin boleh semua kegiatan, Pelaksana hanya kegiatan miliknya
function canEdit($a) { return $a && (isAdmin() || (int)$a['owner_id'] === (int)user()['id']); }
function getActivity($id) {
    global $pdo;
    $s = $pdo->prepare('SELECT a.*, u.name owner FROM activities a JOIN users u ON u.id=a.owner_id WHERE a.id=?');
    $s->execute([(int)$id]);
    return $s->fetch();
}
// Memotong teks UTF-8 tanpa bergantung pada ekstensi mbstring
function cut($s, $n) { return preg_match('/^.{0,' . (int)$n . '}/su', (string)$s, $m) ? $m[0] : substr((string)$s, 0, $n); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function tgl($d) { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function bar($p) { $p = max(0, min(100, (int)$p)); return '<div class="bar"><span style="width:' . $p . '%"></span><b>' . $p . '%</b></div>'; }
