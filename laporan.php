<?php
require_once __DIR__ . '/includes/app.php';
require_perm('laporan.view');
$jenis = $_GET['jenis'] ?? 'arsip';
$dari = $_GET['dari'] ?? date('Y-01-01');
$sampai = $_GET['sampai'] ?? date('Y-12-31');

$defs = [
  'arsip' => ['Laporan Arsip', "SELECT a.kode_arsip, a.judul, k.nama, a.tanggal_arsip, a.lokasi_fisik, a.status FROM arsip a JOIN klasifikasi_arsip k ON k.id = a.klasifikasi_id WHERE a.tanggal_arsip BETWEEN ? AND ? ORDER BY a.tanggal_arsip",
              ['Kode', 'Judul', 'Klasifikasi', 'Tanggal', 'Lokasi', 'Status'], [3]],
  'surat_masuk' => ['Laporan Surat Masuk', "SELECT no_surat, pengirim, perihal, tanggal_terima FROM surat_masuk WHERE tanggal_terima BETWEEN ? AND ? ORDER BY tanggal_terima",
              ['No. surat', 'Pengirim', 'Perihal', 'Tanggal terima'], [3]],
  'surat_keluar' => ['Laporan Surat Keluar', "SELECT no_surat, tujuan, perihal, tanggal_kirim FROM surat_keluar WHERE tanggal_kirim BETWEEN ? AND ? ORDER BY tanggal_kirim",
              ['No. surat', 'Tujuan', 'Perihal', 'Tanggal kirim'], [3]],
  'peminjaman' => ['Laporan Peminjaman', "SELECT u.nama, a.kode_arsip, a.judul, p.tgl_pinjam, p.tgl_kembali, p.status FROM peminjaman p JOIN users u ON u.id = p.user_id JOIN arsip a ON a.id = p.arsip_id WHERE p.tgl_pinjam BETWEEN ? AND ? ORDER BY p.tgl_pinjam",
              ['Peminjam', 'Kode', 'Judul', 'Tgl pinjam', 'Tgl kembali', 'Status'], [3, 4]],
];
if (!isset($defs[$jenis])) $jenis = 'arsip';
[$judul, $sql, $heads, $dateCols] = $defs[$jenis];
$st = $pdo->prepare($sql); $st->execute([$dari, $sampai]);
$rows = $st->fetchAll(PDO::FETCH_NUM);

$title = $judul;
require __DIR__ . '/includes/header.php';
?>
<form class="row g-2 mb-3 no-print" method="get">
  <div class="col-md-3"><select name="jenis" class="form-select">
    <?php foreach ($defs as $k => $d): ?><option value="<?= $k ?>" <?= $k === $jenis ? 'selected' : '' ?>><?= e($d[0]) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input type="date" name="dari" value="<?= e($dari) ?>" class="form-control"></div>
  <div class="col-md-2"><input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control"></div>
  <div class="col-auto"><button class="btn btn-primary">Tampilkan</button> <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button></div>
</form>
<p class="text-muted">Periode <?= e(tgl($dari)) ?> s/d <?= e(tgl($sampai)) ?> &middot; <?= count($rows) ?> data</p>
<div class="panel p-0"><div class="table-responsive"><table class="table table-bordered mb-0">
<thead><tr><th>No</th><?php foreach ($heads as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td>
  <?php foreach ($r as $ci => $v): ?><td><?= e(in_array($ci, $dateCols, true) ? tgl($v) : ($v ?? '-')) ?></td><?php endforeach; ?></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="<?= count($heads) + 1 ?>" class="text-center text-muted py-4">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/includes/footer.php';
