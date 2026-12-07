<?php require 'config.php'; need();
$id = (int)($_GET['id'] ?? 0); $a = $id ? getActivity($id) : null;
if ($id && !canEdit($a)) { http_response_code(403); exit('Akses ditolak.'); }
$err = '';
$d = $a ?: ['title' => '', 'type' => TYPES[0], 'owner_id' => user()['id'], 'location' => '', 'start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d', strtotime('+30 days')), 'budget' => 0, 'status' => STATUSES[0], 'description' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    $d = ['title' => trim($_POST['title'] ?? ''), 'type' => $_POST['type'] ?? '', 'location' => trim($_POST['location'] ?? ''),
      'start_date' => $_POST['start_date'] ?? '', 'end_date' => $_POST['end_date'] ?? '', 'budget' => (int)($_POST['budget'] ?? 0),
      'status' => $_POST['status'] ?? '', 'description' => trim($_POST['description'] ?? ''),
      'owner_id' => isAdmin() ? (int)($_POST['owner_id'] ?? 0) : ($a['owner_id'] ?? user()['id'])];
    $ok = fn($x) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $x) && strtotime($x);
    if ($d['title'] === '' || strlen($d['title']) > 200) $err = 'Judul wajib diisi (maksimal 200 karakter).';
    elseif (!in_array($d['type'], TYPES, true) || !in_array($d['status'], STATUSES, true)) $err = 'Jenis atau status tidak valid.';
    elseif (!$ok($d['start_date']) || !$ok($d['end_date'])) $err = 'Tanggal tidak valid.';
    elseif ($d['end_date'] < $d['start_date']) $err = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
    elseif ($d['budget'] < 0) $err = 'Anggaran tidak boleh negatif.';
    else {
        $v = [$d['title'], $d['type'], $d['owner_id'], $d['location'], $d['start_date'], $d['end_date'], $d['budget'], $d['status'], $d['description']];
        if ($id) { $pdo->prepare('UPDATE activities SET title=?,type=?,owner_id=?,location=?,start_date=?,end_date=?,budget=?,status=?,description=? WHERE id=?')->execute([...$v, $id]); }
        else { $pdo->prepare('INSERT INTO activities(title,type,owner_id,location,start_date,end_date,budget,status,description) VALUES(?,?,?,?,?,?,?,?,?)')->execute($v); $id = $pdo->lastInsertId(); }
        header('Location: activity.php?id=' . $id); exit;
    }
}
$users = isAdmin() ? $pdo->query('SELECT id,name FROM users ORDER BY name')->fetchAll() : [];
include 'header.php'; ?>
<h1><?= $a ? 'Ubah kegiatan' : 'Tambah kegiatan' ?></h1>
<?php if ($err) echo '<p class="err">' . e($err) . '</p>'; ?>
<form method="post" class="card grid"><input type="hidden" name="t" value="<?= csrf() ?>">
<label class="full">Judul kegiatan<input name="title" value="<?= e($d['title']) ?>" maxlength="200" required></label>
<label>Jenis<select name="type"><?php foreach (TYPES as $t) echo '<option' . ($t === $d['type'] ? ' selected' : '') . '>' . e($t) . '</option>'; ?></select></label>
<label>Status<select name="status"><?php foreach (STATUSES as $t) echo '<option' . ($t === $d['status'] ? ' selected' : '') . '>' . e($t) . '</option>'; ?></select></label>
<label>Tanggal mulai<input type="date" name="start_date" value="<?= e($d['start_date']) ?>" required></label>
<label>Tanggal selesai<input type="date" name="end_date" value="<?= e($d['end_date']) ?>" required></label>
<label>Lokasi<input name="location" value="<?= e($d['location']) ?>" maxlength="150"></label>
<label>Anggaran (Rp)<input type="number" name="budget" min="0" value="<?= (int)$d['budget'] ?>"></label>
<?php if (isAdmin()): ?><label>Penanggung jawab<select name="owner_id"><?php foreach ($users as $u) echo '<option value="' . $u['id'] . '"' . ($u['id'] == $d['owner_id'] ? ' selected' : '') . '>' . e($u['name']) . '</option>'; ?></select></label><?php endif; ?>
<label class="full">Deskripsi<textarea name="description" rows="4"><?= e($d['description']) ?></textarea></label>
<div class="full"><button>Simpan</button> <a class="btn alt" href="<?= $a ? 'activity.php?id=' . $id : 'activities.php' ?>">Batal</a></div></form>
<?php include 'footer.php';
