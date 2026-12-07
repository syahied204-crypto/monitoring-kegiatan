<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Monitoring Kegiatan Kampus</title><link rel="stylesheet" href="style.css"></head><body>
<nav><a class="brand" href="index.php">📋 Monitoring Kegiatan</a><span class="links">
<?php if (user()): ?><a href="index.php">Dashboard</a><a href="activities.php">Kegiatan</a><a href="report.php">Laporan</a><a href="logout.php">Keluar (<?= e(user()['name']) ?>)</a><?php endif; ?></span></nav>
<main>
