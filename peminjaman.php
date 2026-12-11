<?php
require_once __DIR__ . '/includes/app.php';
require_perm('peminjaman.view');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'ajukan') {
        require_perm('peminjaman.create');
        $aid = (int)($_POST['arsip_id'] ?? 0);
        $tgl = $_POST['tgl_pinjam'] ?? '';
        $kep = trim($_POST['keperluan'] ?? '');
        $st = $pdo->prepare("SELECT COUNT(*) FROM arsip WHERE id = ? AND status = 'Aktif'");
        $st->execute([$aid]);
        if (!$st->fetchColumn() || !$tgl || $kep === '') {
            flash('Pilih arsip yang berstatus Aktif, isi tanggal dan keperluan.', 'danger');
        } else {
            $pdo->prepare('INSERT INTO peminjaman (arsip_id, user_id, keperluan, tgl_pinjam) VALUES (?,?,?,?)')
                ->execute([$aid, me()['id'], $kep, $tgl]);
            log_act('Mengajukan peminjaman arsip #' . $aid);
            flash('Pengajuan peminjaman terkirim.');
        }
    } elseif (in_array($do, ['setujui', 'tolak', 'kembali'], true)) {
        require_perm('peminjaman.update');
        $pid = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM peminjaman WHERE id = ?'); $st->execute([$pid]);
        $p = $st->fetch();
        if (!$p) { flash('Data tidak ditemukan.', 'danger'); }
        elseif ($do === 'setujui' && $p['status'] === 'Diajukan') {
            $chk = $pdo->prepare("UPDATE arsip SET status='Dipinjam' WHERE id = ? AND status = 'Aktif'");
            $chk->execute([$p['arsip_id']]);
            if ($chk->rowCount()) {
                $pdo->prepare("UPDATE peminjaman SET status='Disetujui' WHERE id = ?")->execute([$pid]);
                log_act('Menyetujui peminjaman #' . $pid); flash('Peminjaman disetujui.');
            } else flash('Arsip sedang tidak tersedia.', 'danger');
        } elseif ($do === 'tolak' && $p['status'] === 'Diajukan') {
            $pdo->prepare("UPDATE peminjaman SET status='Ditolak' WHERE id = ?")->execute([$pid]);
            log_act('Menolak peminjaman #' . $pid); flash('Peminjaman ditolak.');
        } elseif ($do === 'kembali' && $p['status'] === 'Disetujui') {
            $pdo->prepare("UPDATE peminjaman SET status='Dikembalikan', tgl_kembali = CURDATE() WHERE id = ?")->execute([$pid]);
            $pdo->prepare("UPDATE arsip SET status='Aktif' WHERE id = ?")->execute([$p['arsip_id']]);
            log_act('Arsip dikembalikan (peminjaman #' . $pid . ')'); flash('Arsip dicatat sudah dikembalikan.');
        } else flash('Status peminjaman tidak sesuai untuk aksi ini.', 'danger');
    }
    redirect('peminjaman.php');
}

$sql = 'SELECT p.*, a.kode_arsip, a.judul, u.nama FROM peminjaman p
        JOIN arsip a ON a.id = p.arsip_id JOIN users u ON u.id = p.user_id';
$params = [];
if (!can('peminjaman.viewall')) { $sql .= ' WHERE p.user_id = ?'; $params[] = me()['id']; }
$st = $pdo->prepare($sql . ' ORDER BY p.id DESC'); $st->execute($params);
$rows = $st->fetchAll();
$badge = ['Diajukan' => 'warning', 'Disetujui' => 'primary', 'Ditolak' => 'danger', 'Dikembalikan' => 'success'];

$title = 'Peminjaman Arsip';
require __DIR__ . '/includes/header.php';

if (can('peminjaman.create')):
  $arsipList = $pdo->query("SELECT id, CONCAT(kode_arsip, ' - ', judul) FROM arsip WHERE status = 'Aktif' ORDER BY judul")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<form method="post" class="panel mb-4 row g-3"><?= csrf_field() ?><input type="hidden" name="do" value="ajukan">
  <div class="col-md-6"><label class="form-label">Arsip yang dipinjam</label>
    <select name="arsip_id" class="form-select" required><option value="">- Pilih arsip -</option>
    <?php foreach ($arsipList as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Tanggal pinjam</label><input type="date" name="tgl_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
  <div class="col-md-9"><label class="form-label">Keperluan</label><input name="keperluan" class="form-control" required></div>
  <div class="col-12"><button class="btn btn-primary">Ajukan peminjaman</button></div>
</form>
<?php endif; ?>

<div class="panel p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Peminjam</th><th>Arsip</th><th>Keperluan</th><th>Tgl pinjam</th><th>Tgl kembali</th><th>Status</th><?php if (can('peminjaman.update')): ?><th>Proses</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['nama']) ?></td><td><?= e($r['kode_arsip']) ?><div class="small text-muted"><?= e($r['judul']) ?></div></td>
<td><?= e($r['keperluan']) ?></td><td><?= e(tgl($r['tgl_pinjam'])) ?></td><td><?= e(tgl($r['tgl_kembali'])) ?></td>
<td><span class="badge text-bg-<?= $badge[$r['status']] ?>"><?= e($r['status']) ?></span></td>
<?php if (can('peminjaman.update')): ?><td class="text-nowrap">
  <?php foreach ([['Diajukan','setujui','Setujui','success'],['Diajukan','tolak','Tolak','danger'],['Disetujui','kembali','Dikembalikan','primary']] as [$need,$act,$lbl,$cls]):
    if ($r['status'] !== $need) continue; ?>
    <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="do" value="<?= $act ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-<?= $cls ?>"><?= $lbl ?></button></form>
  <?php endforeach; ?></td><?php endif; ?>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada data peminjaman.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/includes/footer.php';
