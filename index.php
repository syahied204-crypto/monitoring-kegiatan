<?php require 'config.php'; need();
$all = $pdo->query('SELECT id,title,type,status,progress FROM activities ORDER BY progress DESC, title')->fetchAll();
$n = count($all); $avg = $n ? round(array_sum(array_column($all, 'progress')) / $n) : 0;
$bySt = array_fill_keys(STATUSES, 0); $byTy = array_fill_keys(TYPES, 0);
foreach ($all as $r) { $bySt[$r['status']]++; $byTy[$r['type']]++; }
$late = $pdo->query("SELECT COUNT(*) FROM activities WHERE end_date < CURDATE() AND status <> 'Selesai'")->fetchColumn();
include 'header.php'; ?>
<h1>Dashboard kegiatan</h1>
<div class="cards"><div><b><?= $n ?></b>Total kegiatan</div><div><b><?= $bySt['Berjalan'] ?></b>Sedang berjalan</div><div><b><?= $bySt['Selesai'] ?></b>Selesai</div>
<div><b><?= $avg ?>%</b>Rata-rata progres</div><div class="lowcard"><b><?= $late ?></b>Melewati jadwal</div></div>
<?php if ($late): ?><p class="err">⚠ Ada <?= $late ?> kegiatan yang melewati tanggal selesai tetapi belum berstatus Selesai.</p><?php endif; ?>
<div class="two"><div class="card"><h3>Kegiatan per status</h3><canvas data-chart="bar" height="220" data-points='<?= e(json_encode(array_map(null, array_keys($bySt), array_values($bySt)))) ?>'></canvas></div>
<div class="card"><h3>Kegiatan per jenis</h3><canvas data-chart="bar" height="220" data-points='<?= e(json_encode(array_map(null, array_keys($byTy), array_values($byTy)))) ?>'></canvas></div></div>
<h2>Progres setiap kegiatan</h2>
<div class="card"><?php foreach ($all as $r) echo '<div class="prow"><a href="activity.php?id=' . $r['id'] . '">' . e($r['title']) . '</a><small>' . e($r['type']) . ' · ' . e($r['status']) . '</small>' . bar($r['progress']) . '</div>';
if (!$all) echo '<p class="muted">Belum ada kegiatan.</p>'; ?></div>
<?php include 'footer.php';
