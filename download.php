<?php require 'config.php'; need();
$s = $pdo->prepare('SELECT * FROM documents WHERE id=?'); $s->execute([(int)($_GET['id'] ?? 0)]); $d = $s->fetch();
$path = $d ? __DIR__ . '/uploads/' . basename($d['stored_name']) : '';
if (!$d || !is_file($path)) { http_response_code(404); exit('File tidak ditemukan.'); }
$ext = strtolower(pathinfo($d['stored_name'], PATHINFO_EXTENSION));
$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
$inline = isset($_GET['inline']) && in_array($ext, ['jpg', 'jpeg', 'png'], true);
header('Content-Type: ' . $types[$ext]); header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', $d['original_name']) . '"');
header('Content-Length: ' . filesize($path)); readfile($path);
