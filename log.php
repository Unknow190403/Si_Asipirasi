<?php
require_once __DIR__ . '/includes/app.php';
require_perm('log.view');
$title = 'Log Aktivitas';
$rows = $pdo->query('SELECT l.waktu, l.aktivitas, u.nama FROM log_aktivitas l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 200')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="panel p-0"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
<thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['waktu']) ?></td><td><?= e($r['nama'] ?? '-') ?></td><td><?= e($r['aktivitas']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="3" class="text-center text-muted py-4">Belum ada aktivitas.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/includes/footer.php';
