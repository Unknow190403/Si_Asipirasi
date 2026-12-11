<?php
$title = $title ?? 'Beranda';
$cur = basename($_SERVER['SCRIPT_NAME']);
$menu = [
  ['index.php','bi-speedometer2','Dashboard',null],
  ['arsip.php','bi-archive','Arsip Dokumen','arsip.view'],
  ['klasifikasi.php','bi-tags','Klasifikasi','klasifikasi.view'],
  ['surat_masuk.php','bi-envelope-arrow-down','Surat Masuk','surat_masuk.view'],
  ['surat_keluar.php','bi-envelope-arrow-up','Surat Keluar','surat_keluar.view'],
  ['disposisi.php','bi-send-check','Disposisi','disposisi.view'],
  ['peminjaman.php','bi-box-arrow-right','Peminjaman','peminjaman.view'],
  ['laporan.php','bi-printer','Laporan','laporan.view'],
  ['users.php','bi-people','Pengguna','user.view'],
  ['roles.php','bi-shield-lock','Role & Hak Akses','role.view'],
  ['unit_kerja.php','bi-building','Unit Kerja','unit.view'],
  ['log.php','bi-clock-history','Log Aktivitas','log.view'],
];
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="layout">
  <aside class="side" id="side">
    <div class="brand"><i class="bi bi-folder2-open"></i> <?= APP_NAME ?></div>
    <nav>
      <?php foreach ($menu as [$href, $icon, $label, $perm]):
        if ($perm && !can($perm)) continue; ?>
        <a href="<?= $href ?>" class="<?= $cur === $href ? 'active' : '' ?>"><i class="bi <?= $icon ?>"></i><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="who">
      <div class="fw-semibold"><?= e(me()['nama']) ?></div>
      <div class="small opacity-75"><?= e(me()['nama_role']) ?></div>
      <a href="logout.php" class="btn btn-sm btn-outline-light mt-2 w-100">Keluar</a>
    </div>
  </aside>
  <main class="content">
    <button class="btn btn-sm btn-outline-secondary d-md-none mb-3" onclick="document.getElementById('side').classList.toggle('open')"><i class="bi bi-list"></i> Menu</button>
    <h1 class="h4 mb-3"><?= e($title) ?></h1>
    <?php if ($f = flash()): ?>
      <div class="alert alert-<?= e($f[1]) ?> alert-dismissible fade show"><?= e($f[0]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
