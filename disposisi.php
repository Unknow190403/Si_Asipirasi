<?php
require_once __DIR__ . '/includes/app.php';
require_perm('disposisi.view');
$suratId = (int)($_GET['surat_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'buat') {
        require_perm('disposisi.create');
        $sid = (int)($_POST['surat_masuk_id'] ?? 0);
        $ke = (int)($_POST['ke_user'] ?? 0);
        $ins = trim($_POST['instruksi'] ?? '');
        if (!$sid || !$ke || $ins === '' || $ke === (int)me()['id']) {
            flash('Lengkapi surat, tujuan, dan instruksi. Tujuan tidak boleh diri sendiri.', 'danger');
        } else {
            $pdo->prepare('INSERT INTO disposisi (surat_masuk_id, dari_user, ke_user, instruksi) VALUES (?,?,?,?)')
                ->execute([$sid, me()['id'], $ke, $ins]);
            log_act('Membuat disposisi untuk surat #' . $sid);
            flash('Disposisi berhasil dikirim.');
        }
    } elseif ($do === 'selesai') {
        $did = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare("UPDATE disposisi SET status='Selesai' WHERE id = ? AND ke_user = ?");
        $st->execute([$did, me()['id']]);
        if ($st->rowCount()) { log_act('Menyelesaikan disposisi #' . $did); flash('Disposisi ditandai selesai.'); }
        else flash('Hanya penerima disposisi yang dapat menandai selesai.', 'danger');
    }
    redirect('disposisi.php' . ($suratId ? '?surat_id=' . $suratId : ''));
}

$where = []; $params = [];
if (!can('disposisi.viewall')) { $where[] = '(d.ke_user = ? OR d.dari_user = ?)'; $params[] = me()['id']; $params[] = me()['id']; }
if ($suratId) { $where[] = 'd.surat_masuk_id = ?'; $params[] = $suratId; }
$sql = 'SELECT d.*, s.no_surat, s.perihal, u1.nama AS dari, u2.nama AS ke
        FROM disposisi d JOIN surat_masuk s ON s.id = d.surat_masuk_id
        JOIN users u1 ON u1.id = d.dari_user JOIN users u2 ON u2.id = d.ke_user'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY d.id DESC';
$st = $pdo->prepare($sql); $st->execute($params);
$rows = $st->fetchAll();

$title = 'Disposisi';
require __DIR__ . '/includes/header.php';

if (can('disposisi.create')):
  $surat = $pdo->query("SELECT id, CONCAT(no_surat, ' - ', perihal) FROM surat_masuk ORDER BY id DESC")->fetchAll(PDO::FETCH_KEY_PAIR);
  $st = $pdo->prepare('SELECT u.id, CONCAT(u.nama, " (", r.nama_role, ")") FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id <> ? ORDER BY u.nama');
  $st->execute([me()['id']]); $users = $st->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<form method="post" class="panel mb-4 row g-3"><?= csrf_field() ?><input type="hidden" name="do" value="buat">
  <div class="col-md-6"><label class="form-label">Surat masuk</label>
    <select name="surat_masuk_id" class="form-select" required><option value="">- Pilih -</option>
    <?php foreach ($surat as $k => $v): ?><option value="<?= $k ?>" <?= $k == $suratId ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Diteruskan kepada</label>
    <select name="ke_user" class="form-select" required><option value="">- Pilih -</option>
    <?php foreach ($users as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><label class="form-label">Instruksi</label><textarea name="instruksi" class="form-control" rows="2" required></textarea></div>
  <div class="col-12"><button class="btn btn-primary">Kirim disposisi</button></div>
</form>
<?php endif; ?>

<div class="panel p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th>Tanggal</th><th>Surat</th><th>Dari</th><th>Kepada</th><th>Instruksi</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= e(tgl($r['created_at'])) ?></td><td><?= e($r['no_surat']) ?><div class="small text-muted"><?= e($r['perihal']) ?></div></td>
<td><?= e($r['dari']) ?></td><td><?= e($r['ke']) ?></td><td><?= e($r['instruksi']) ?></td>
<td><span class="badge text-bg-<?= $r['status'] === 'Selesai' ? 'success' : 'warning' ?>"><?= e($r['status']) ?></span></td>
<td><?php if ($r['status'] === 'Baru' && $r['ke_user'] == me()['id']): ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="selesai"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-success">Tandai selesai</button></form>
<?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada disposisi.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/includes/footer.php';
