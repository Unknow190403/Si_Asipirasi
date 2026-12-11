<?php
// Unduh file hanya untuk pengguna yang berhak (RBAC), bukan akses langsung ke folder uploads
require_once __DIR__ . '/includes/app.php';
require_login();
$f = basename($_GET['f'] ?? '');
$map = ['arsip' => 'arsip.download', 'surat_masuk' => 'surat_masuk.view', 'surat_keluar' => 'surat_keluar.view'];
$allowed = false;
foreach ($map as $table => $perm) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE file_path = ?");
    $st->execute([$f]);
    if ($st->fetchColumn() > 0 && can($perm)) { $allowed = true; break; }
}
$path = __DIR__ . '/uploads/' . $f;
if (!$allowed || $f === '' || !is_file($path)) { http_response_code(404); die('File tidak ditemukan atau Anda tidak berhak mengaksesnya.'); }
log_act('Mengunduh file ' . $f);
$ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: ' . (isset($types[$ext]) ? 'inline' : 'attachment') . '; filename="' . $f . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
