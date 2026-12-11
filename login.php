<?php
require_once __DIR__ . '/includes/app.php';
if (me()) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare('SELECT u.*, r.nama_role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ?');
    $st->execute([trim($_POST['email'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama'], 'email' => $u['email'],
                             'role_id' => $u['role_id'], 'nama_role' => $u['nama_role']];
        log_act('Login');
        redirect('index.php');
    }
    $error = 'Email atau password salah.';
}
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600&display=swap" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet"></head>
<body><div class="login-wrap"><div class="login-card">
  <h1 class="h4 mb-1"><?= APP_NAME ?></h1>
  <p class="text-muted mb-4">Sistem Informasi Arsiparis. Masuk untuk melanjutkan.</p>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required autofocus></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
    <button class="btn btn-primary w-100">Masuk</button>
  </form>
</div></div></body></html>
