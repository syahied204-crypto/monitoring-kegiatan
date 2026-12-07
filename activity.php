<?php require 'config.php'; need();
$id = (int)($_GET['id'] ?? 0); $a = getActivity($id);
if (!$a) { http_response_code(404); exit('Kegiatan tidak ditemukan.'); }
$edit = canEdit($a); $msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    chk();
    if (!$edit) { http_response_code(403); exit('Akses ditolak.'); }
    $act = $_POST['act'] ?? '';

    if ($act === 'progress') { // perbarui progres + catat riwayat
        $p = max(0, min(100, (int)($_POST['progress'] ?? 0)));
        $status = $a['status'];
        if ($p === 100) $status = 'Selesai';
        elseif ($p > 0 && $status === 'Direncanakan') $status = 'Berjalan';
        elseif ($p < 100 && $status === 'Selesai') $status = 'Berjalan';
        $pdo->prepare('UPDATE activities SET progress=?, status=? WHERE id=?')->execute([$p, $status, $id]);
        $pdo->prepare('INSERT INTO progress_logs(activity_id,progress,note,user_id) VALUES(?,?,?,?)')->execute([$id, $p, cut(trim($_POST['note'] ?? ''), 255), user()['id']]);
        $msg = 'Progres diperbarui menjadi ' . $p . '%.';
    }

    if ($act === 'upload') { // unggah dokumen: validasi ukuran, ekstensi, dan isi file
        $f = $_FILES['file'] ?? null; $dt = $_POST['doc_type'] ?? '';
        if (!in_array($dt, DOC_TYPES, true)) $err = 'Jenis dokumen tidak valid.';
        elseif (!$f || $f['error'] !== UPLOAD_ERR_OK) $err = 'File gagal diunggah (pilih file, maksimal 5 MB).';
        elseif ($f['size'] > MAX_UPLOAD) $err = 'Ukuran file melebihi 5 MB.';
        else {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $isImg = in_array($ext, ['jpg', 'jpeg', 'png'], true);
            if (!in_array($ext, ALLOWED_EXT, true)) $err = 'Format tidak diizinkan. Gunakan PDF, DOC, DOCX, JPG, atau PNG.';
            elseif ($dt === 'Foto' && !$isImg) $err = 'Dokumen jenis Foto harus berformat JPG atau PNG.';
            elseif ($isImg && !in_array($mime, ['image/jpeg', 'image/png'], true)) $err = 'Isi file bukan gambar yang valid.';
            elseif ($ext === 'pdf' && $mime !== 'application/pdf') $err = 'Isi file bukan PDF yang valid.';
            else {
                $stored = bin2hex(random_bytes(12)) . '.' . $ext;
                if (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $stored)) {
                    $pdo->prepare('INSERT INTO documents(activity_id,doc_type,original_name,stored_name,size,uploaded_by) VALUES(?,?,?,?,?,?)')
                        ->execute([$id, $dt, cut(basename($f['name']), 200), $stored, $f['size'], user()['id']]);
                    $msg = 'Dokumen berhasil diunggah.';
                } else $err = 'Gagal menyimpan file di server.';
            }
        }
    }

    if ($act === 'deldoc') {
        $s = $pdo->prepare('SELECT * FROM documents WHERE id=? AND activity_id=?'); $s->execute([(int)$_POST['doc'], $id]);
        if ($d = $s->fetch()) { @unlink(__DIR__ . '/uploads/' . $d['stored_name']); $pdo->prepare('DELETE FROM documents WHERE id=?')->execute([$d['id']]); $msg = 'Dokumen dihapus.'; }
    }

    if ($act === 'delete') {
        $s = $pdo->prepare('SELECT stored_name FROM documents WHERE activity_id=?'); $s->execute([$id]);
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $n) @unlink(__DIR__ . '/uploads/' . $n);
        $pdo->prepare('DELETE FROM activities WHERE id=?')->execute([$id]);
        header('Location: activities.php'); exit;
    }
    $a = getActivity($id);
}
$docs = $pdo->prepare('SELECT d.*, u.name uploader FROM documents d JOIN users u ON u.id=d.uploaded_by WHERE activity_id=? ORDER BY d.created_at DESC'); $docs->execute([$id]); $docs = $docs->fetchAll();
$logs = $pdo->prepare('SELECT l.*, u.name uname FROM progress_logs l JOIN users u ON u.id=l.user_id WHERE activity_id=? ORDER BY l.created_at, l.id'); $logs->execute([$id]); $logs = $logs->fetchAll();
$chart = array_map(fn($l) => ['label' => date('d/m', strtotime($l['created_at'])), 'v' => (int)$l['progress']], $logs);
include 'header.php'; ?>
<p><a href="activities.php">← Semua kegiatan</a></p>
<h1><?= e($a['title']) ?></h1>
<?php if ($msg) echo '<p class="ok">' . e($msg) . '</p>'; if ($err) echo '<p class="err">' . e($err) . '</p>'; ?>
<div class="card"><table class="info">
<tr><th>Jenis</th><td><?= e($a['type']) ?></td><th>Status</th><td><span class="tag s-<?= strtolower($a['status']) ?>"><?= e($a['status']) ?></span></td></tr>
<tr><th>Penanggung jawab</th><td><?= e($a['owner']) ?></td><th>Lokasi</th><td><?= e($a['location'] ?: '-') ?></td></tr>
<tr><th>Periode</th><td><?= tgl($a['start_date']) ?> – <?= tgl($a['end_date']) ?></td><th>Anggaran</th><td><?= rupiah($a['budget']) ?></td></tr>
<tr><th>Deskripsi</th><td colspan="3"><?= nl2br(e($a['description'] ?: '-')) ?></td></tr></table>
<h3>Progres: <?= (int)$a['progress'] ?>%</h3><?= bar($a['progress']) ?>
<?php if ($edit): ?><p><a class="btn" href="form.php?id=<?= $id ?>">Ubah data</a>
<form method="post" class="inline" onsubmit="return confirm('Hapus kegiatan beserta dokumennya?')"><input type="hidden" name="t" value="<?= csrf() ?>"><button name="act" value="delete" class="del">Hapus kegiatan</button></form></p><?php endif; ?></div>

<?php if ($edit): ?><h2>Perbarui progres</h2>
<form method="post" class="card row"><input type="hidden" name="t" value="<?= csrf() ?>">
<label>Progres: <output id="pv"><?= (int)$a['progress'] ?></output>%<input type="range" id="pr" name="progress" min="0" max="100" step="5" value="<?= (int)$a['progress'] ?>"></label>
<label>Catatan<input name="note" maxlength="255" placeholder="Apa yang sudah dikerjakan?"></label>
<button name="act" value="progress">Simpan progres</button></form><?php endif; ?>

<h2>Grafik perkembangan</h2>
<div class="card"><canvas id="hist" height="200" data-chart="line" data-points='<?= e(json_encode($chart)) ?>'></canvas></div>
<div class="scroll"><table><tr><th>Waktu</th><th>Progres</th><th>Catatan</th><th>Oleh</th></tr>
<?php foreach (array_reverse($logs) as $l) echo '<tr><td>' . tgl($l['created_at']) . '</td><td>' . $l['progress'] . '%</td><td>' . e($l['note']) . '</td><td>' . e($l['uname']) . '</td></tr>';
if (!$logs) echo '<tr><td colspan="4" class="muted">Belum ada riwayat progres.</td></tr>'; ?></table></div>

<h2>Dokumen kegiatan (<?= count($docs) ?>)</h2>
<?php if ($edit): ?><form method="post" enctype="multipart/form-data" class="card row" id="upl"><input type="hidden" name="t" value="<?= csrf() ?>">
<label>Jenis dokumen<select name="doc_type"><?php foreach (DOC_TYPES as $t) echo '<option>' . e($t) . '</option>'; ?></select></label>
<label>File (PDF, DOC, DOCX, JPG, PNG; maks. 5 MB)<input type="file" name="file" id="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required></label>
<button name="act" value="upload">Unggah</button></form><?php endif; ?>
<div class="scroll"><table><tr><th>Jenis</th><th>Nama file</th><th>Ukuran</th><th>Diunggah</th><th></th></tr>
<?php foreach ($docs as $d): $img = $d['doc_type'] === 'Foto'; ?><tr><td><?= e($d['doc_type']) ?></td>
<td><?php if ($img) echo '<img class="thumb" src="download.php?id=' . $d['id'] . '&inline=1" alt=""> '; ?><a href="download.php?id=<?= $d['id'] ?>"><?= e($d['original_name']) ?></a></td>
<td><?= number_format($d['size'] / 1024, 0, ',', '.') ?> KB</td><td><?= tgl($d['created_at']) ?> · <?= e($d['uploader']) ?></td>
<td><?php if ($edit): ?><form method="post" class="inline" onsubmit="return confirm('Hapus dokumen ini?')"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="doc" value="<?= $d['id'] ?>"><button name="act" value="deldoc" class="del">Hapus</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$docs) echo '<tr><td colspan="5" class="muted">Belum ada dokumen.</td></tr>'; ?></table></div>
<?php include 'footer.php';
