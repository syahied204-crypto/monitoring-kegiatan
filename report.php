<?php require 'config.php'; need();
// Rekapitulasi kegiatan dengan filter, serta ekspor PDF dan Excel (CSV) menggunakan PHP
$type = $_GET['type'] ?? ''; $st = $_GET['status'] ?? ''; $from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? '';
$w = []; $p = [];
if (in_array($type, TYPES, true)) { $w[] = 'a.type=?'; $p[] = $type; }
if (in_array($st, STATUSES, true)) { $w[] = 'a.status=?'; $p[] = $st; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $w[] = 'a.start_date<=?'; $p[] = $to; } else $to = '';
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $w[] = 'a.end_date>=?'; $p[] = $from; } else $from = '';
$s = $pdo->prepare('SELECT a.*, u.name owner, (SELECT COUNT(*) FROM documents d WHERE d.activity_id=a.id) docs
  FROM activities a JOIN users u ON u.id=a.owner_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY a.start_date, a.title');
$s->execute($p); $rows = $s->fetchAll();
$n = count($rows); $avg = $n ? round(array_sum(array_column($rows, 'progress')) / $n) : 0; $sum = array_sum(array_column($rows, 'budget'));
$fmt = $_GET['fmt'] ?? '';
$head = ['No', 'Kegiatan', 'Jenis', 'Penanggung jawab', 'Periode', 'Anggaran (Rp)', 'Progres (%)', 'Status', 'Dokumen'];
$data = []; foreach ($rows as $i => $r) $data[] = [$i + 1, $r['title'], $r['type'], $r['owner'], tgl($r['start_date']) . ' - ' . tgl($r['end_date']), (int)$r['budget'], (int)$r['progress'], $r['status'], (int)$r['docs']];
$filter = 'Jenis: ' . ($type ?: 'semua') . ' | Status: ' . ($st ?: 'semua') . ' | Periode: ' . ($from ? tgl($from) : 'awal') . ' s.d. ' . ($to ? tgl($to) : 'akhir');

if ($fmt === 'csv') { // Excel: pemisah titik koma + BOM UTF-8 agar kolom rapi di Excel Indonesia
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="rekap-kegiatan.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Rekapitulasi Kegiatan Kampus'], ';'); fputcsv($o, [$filter], ';'); fputcsv($o, $head, ';');
    foreach ($data as $r) fputcsv($o, $r, ';');
    fputcsv($o, ['', 'Total', '', '', '', $sum, $avg, '', ''], ';'); exit;
}
if ($fmt === 'pdf') {
    require 'pdf.php'; $pdf = new MiniPDF();
    $cols = [[30, 22, 'No'], [52, 235, 'Kegiatan'], [287, 95, 'Jenis'], [382, 105, 'Penanggung jawab'], [487, 105, 'Periode'], [592, 70, 'Anggaran'], [662, 45, 'Progres'], [707, 60, 'Status'], [767, 40, 'Dok.']];
    $page = function () use ($pdf, $cols, $filter, $n, $avg, $sum) {
        $pdf->addPage();
        $pdf->text(30, 560, 'Rekapitulasi Kegiatan Kampus', 14, true);
        $pdf->text(30, 545, $filter, 8); $pdf->text(30, 534, "Dicetak: " . date('d/m/Y H:i') . "  |  Jumlah kegiatan: $n  |  Rata-rata progres: $avg%  |  Total anggaran: " . rupiah($sum), 8);
        $pdf->fill(30, 505, 782, 16, 0.85);
        foreach ($cols as $c) $pdf->text($c[0] + 2, 510, $c[2], 8, true);
        return 500;
    };
    $y = $page();
    foreach ($data as $r) {
        $lines = [wrapText($r[1], 52), wrapText($r[2], 20), wrapText($r[3], 24), [$r[4]], [number_format($r[5], 0, ',', '.')], [$r[6] . '%'], [$r[7]], [$r[8]]];
        $k = max(1, count($lines[0]), count($lines[2]), count($lines[1]));
        if ($y - $k * 10 < 45) $y = $page();
        $vals = [[$r[0]], ...$lines];
        foreach ($cols as $ci => $c) foreach ($vals[$ci] as $li => $t) $pdf->text($c[0] + 2, $y - 8 - $li * 10, $t, 8);
        $y -= $k * 10 + 6; $pdf->line(30, $y + 3, 812, $y + 3);
    }
    if (!$data) $pdf->text(32, $y - 10, 'Tidak ada data untuk filter ini.', 9);
    header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="rekap-kegiatan.pdf"');
    echo $pdf->output(); exit;
}
$qs = http_build_query(array_filter(['type' => $type, 'status' => $st, 'from' => $from, 'to' => $to]));
include 'header.php'; ?>
<h1>Rekapitulasi &amp; laporan kegiatan</h1>
<form class="filter" method="get">
<select name="type"><option value="">Semua jenis</option><?php foreach (TYPES as $t) echo '<option' . ($t === $type ? ' selected' : '') . '>' . e($t) . '</option>'; ?></select>
<select name="status"><option value="">Semua status</option><?php foreach (STATUSES as $t) echo '<option' . ($t === $st ? ' selected' : '') . '>' . e($t) . '</option>'; ?></select>
<label class="inl">Dari <input type="date" name="from" value="<?= e($from) ?>"></label><label class="inl">Sampai <input type="date" name="to" value="<?= e($to) ?>"></label>
<button>Tampilkan</button><a class="btn" href="?<?= e($qs) ?>&fmt=pdf">Ekspor PDF</a><a class="btn" href="?<?= e($qs) ?>&fmt=csv">Ekspor Excel</a></form>
<div class="cards"><div><b><?= $n ?></b>Kegiatan</div><div><b><?= $avg ?>%</b>Rata-rata progres</div><div><b><?= rupiah($sum) ?></b>Total anggaran</div></div>
<div class="scroll"><table><tr><?php foreach ($head as $h) echo '<th>' . e($h) . '</th>'; ?></tr>
<?php foreach ($data as $r) { echo '<tr>'; foreach ($r as $i => $v) echo '<td>' . e($i === 5 ? number_format($v, 0, ',', '.') : $v) . '</td>'; echo '</tr>'; }
if (!$data) echo '<tr><td colspan="9" class="muted">Tidak ada data untuk filter ini.</td></tr>'; ?></table></div>
<?php include 'footer.php';
