<?php
// Pengelolaan RBAC: atur izin (permission) untuk tiap role
require_once __DIR__ . '/includes/app.php';
require_perm('rbac.manage');
$rid = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM roles WHERE id = ?'); $st->execute([$rid]);
$role = $st->fetch();
if (!$role) { flash('Role tidak ditemukan.', 'danger'); redirect('roles.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ids = array_map('intval', $_POST['perm'] ?? []);
    // Cegah admin mencabut izin pengelolaan RBAC dari role-nya sendiri
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$rid]);
    $ins = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
    foreach (array_unique($ids) as $pid) $ins->execute([$rid, $pid]);
    if ($rid === (int)me()['role_id']) {
        $pdo->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id)
                       SELECT ?, id FROM permissions WHERE nama_permission IN ('rbac.manage','role.view')")->execute([$rid]);
    }
    $pdo->commit();
    log_act('Mengubah hak akses role ' . $role['nama_role']);
    flash('Hak akses role ' . $role['nama_role'] . ' berhasil disimpan.');
    redirect('role_permissions.php?id=' . $rid);
}

$all = $pdo->query('SELECT * FROM permissions ORDER BY nama_permission')->fetchAll();
$st = $pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id = ?'); $st->execute([$rid]);
$have = $st->fetchAll(PDO::FETCH_COLUMN);
$groups = [];
foreach ($all as $p) { $groups[explode('.', $p['nama_permission'])[0]][] = $p; }

$title = 'Hak Akses: ' . $role['nama_role'];
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="panel"><?= csrf_field() ?>
  <div class="row g-4">
  <?php foreach ($groups as $g => $items): ?>
    <div class="col-md-4 col-lg-3">
      <div class="fw-semibold mb-1"><?= e(ucwords(str_replace('_', ' ', $g))) ?></div>
      <?php foreach ($items as $p): ?>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="perm[]" value="<?= $p['id'] ?>" id="p<?= $p['id'] ?>" <?= in_array($p['id'], $have) ? 'checked' : '' ?>>
          <label class="form-check-label" for="p<?= $p['id'] ?>"><?= e($p['deskripsi']) ?></label>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <div class="mt-4"><button class="btn btn-primary">Simpan hak akses</button> <a href="roles.php" class="btn btn-outline-secondary">Kembali</a></div>
</form>
<?php require __DIR__ . '/includes/footer.php';
