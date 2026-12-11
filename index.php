<?php
require_once __DIR__ . '/includes/app.php';
require_login();
$title = 'Dashboard';
function count_of($t, $w = '') { global $pdo; return (int)$pdo->query("SELECT COUNT(*) FROM $t $w")->fetchColumn(); }
$stats = [];
if (can('arsip.view'))        $stats[] = ['Total arsip', count_of('arsip'), 'arsip.php'];
if (can('surat_masuk.view'))  $stats[] = ['Surat masuk', count_of('surat_masuk'), 'surat_masuk.php'];
if (can('surat_keluar.view')) $stats[] = ['Surat keluar', count_of('surat_keluar'), 'surat_keluar.php'];
if (can('peminjaman.viewall')) $stats[] = ['Peminjaman menunggu', count_of('peminjaman', "WHERE status='Diajukan'"), 'peminjaman.php'];
elseif (can('peminjaman.view')) $stats[] = ['Peminjaman saya', count_of('peminjaman', 'WHERE user_id=' . (int)me()['id']), 'peminjaman.php'];
if (can('disposisi.view')) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM disposisi WHERE ke_user=? AND status='Baru'");
    $st->execute([me()['id']]);
    $stats[] = ['Disposisi untuk saya', (int)$st->fetchColumn(), 'disposisi.php'];
}
if (can('user.view')) $stats[] = ['Pengguna', count_of('users'), 'users.php'];

$ret = [];
if (can('arsip.view')) {
    $ret = $pdo->query("SELECT a.kode_arsip, a.judul, DATE_ADD(a.tanggal_arsip, INTERVAL k.masa_retensi_tahun YEAR) AS habis
        FROM arsip a JOIN klasifikasi_arsip k ON k.id = a.klasifikasi_id
        WHERE a.status NOT IN ('Musnah')
          AND DATE_ADD(a.tanggal_arsip, INTERVAL k.masa_retensi_tahun YEAR) <= DATE_ADD(CURDATE(), INTERVAL 1 YEAR)
        ORDER BY habis")->fetchAll();
}
require __DIR__ . '/includes/header.php';
?>
<p class="text-muted">Selamat datang, <?= e(me()['nama']) ?>. Anda masuk sebagai <b><?= e(me()['nama_role']) ?></b>.</p>
<div class="row g-3 mb-4">
  <?php foreach ($stats as [$label, $n, $href]): ?>
    <div class="col-6 col-lg-3"><a href="<?= $href ?>" class="text-decoration-none text-reset"><div class="stat"><div class="n"><?= $n ?></div><div class="text-muted"><?= e($label) ?></div></div></a></div>
  <?php endforeach; ?>
</div>
<?php if (can('arsip.view')): ?>
<div class="panel">
  <h2 class="h6">Arsip mendekati atau melewati masa retensi (1 tahun ke depan)</h2>
  <?php if (!$ret): ?><p class="text-muted mb-0">Tidak ada arsip yang perlu ditinjau.</p>
  <?php else: ?>
  <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Kode</th><th>Judul</th><th>Habis retensi</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($ret as $r): $lewat = strtotime($r['habis']) < time(); ?>
    <tr><td><?= e($r['kode_arsip']) ?></td><td><?= e($r['judul']) ?></td><td><?= e(tgl($r['habis'])) ?></td>
    <td><span class="badge text-bg-<?= $lewat ? 'danger' : 'warning' ?>"><?= $lewat ? 'Lewat retensi' : 'Segera habis' ?></span></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php endif;
require __DIR__ . '/includes/footer.php';
