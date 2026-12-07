<?php require 'config.php'; need();
$q = trim($_GET['q'] ?? ''); $type = $_GET['type'] ?? ''; $st = $_GET['status'] ?? '';
$w = []; $p = [];
if ($q !== '') { $w[] = 'a.title LIKE ?'; $p[] = "%$q%"; }
if (in_array($type, TYPES, true)) { $w[] = 'a.type=?'; $p[] = $type; }
if (in_array($st, STATUSES, true)) { $w[] = 'a.status=?'; $p[] = $st; }
$s = $pdo->prepare('SELECT a.*, u.name owner, (SELECT COUNT(*) FROM documents d WHERE d.activity_id=a.id) docs
  FROM activities a JOIN users u ON u.id=a.owner_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY a.start_date DESC');
$s->execute($p); $rows = $s->fetchAll();
include 'header.php'; ?>
<h1>Data kegiatan</h1>
<form class="filter" method="get"><input name="q" placeholder="Cari judul kegiatan" value="<?= e($q) ?>">
<select name="type"><option value="">Semua jenis</option><?php foreach (TYPES as $t) echo '<option' . ($t === $type ? ' selected' : '') . '>' . e($t) . '</option>'; ?></select>
<select name="status"><option value="">Semua status</option><?php foreach (STATUSES as $t) echo '<option' . ($t === $st ? ' selected' : '') . '>' . e($t) . '</option>'; ?></select>
<button>Filter</button><a class="btn" href="form.php">+ Tambah kegiatan</a></form>
<div class="scroll"><table><tr><th>Kegiatan</th><th>Jenis</th><th>Penanggung jawab</th><th>Periode</th><th>Progres</th><th>Status</th><th>Dok.</th></tr>
<?php foreach ($rows as $r): ?><tr>
<td><a href="activity.php?id=<?= $r['id'] ?>"><?= e($r['title']) ?></a></td><td><?= e($r['type']) ?></td><td><?= e($r['owner']) ?></td>
<td><?= tgl($r['start_date']) ?> – <?= tgl($r['end_date']) ?></td><td><?= bar($r['progress']) ?></td>
<td><span class="tag s-<?= strtolower($r['status']) ?>"><?= e($r['status']) ?></span></td><td><?= $r['docs'] ?></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="muted">Tidak ada kegiatan yang cocok.</td></tr>'; ?></table></div>
<?php include 'footer.php';
