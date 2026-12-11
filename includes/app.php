<?php
// Inti aplikasi: koneksi DB, sesi, helper, autentikasi, dan RBAC
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die('Koneksi database gagal. Periksa config.php.');
}

// ---------- Helper ----------
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($url) { header('Location: ' . $url); exit; }
function flash($msg = null, $type = 'success') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function tgl($d) { return $d ? date('d-m-Y', strtotime($d)) : '-'; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['_token'] ?? '')) {
        http_response_code(419); die('Sesi form tidak valid. Muat ulang halaman.');
    }
}

// ---------- Autentikasi & RBAC ----------
function me() { return $_SESSION['user'] ?? null; }

function load_perms() {
    global $pdo;
    static $perms = null;
    if ($perms !== null) return $perms;
    $perms = [];
    if (me()) {
        $st = $pdo->prepare('SELECT p.nama_permission FROM role_permissions rp
                             JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?');
        $st->execute([me()['role_id']]);
        $perms = $st->fetchAll(PDO::FETCH_COLUMN);
    }
    return $perms;
}
function can($perm) { return in_array($perm, load_perms(), true); }

function require_login() { if (!me()) redirect('login.php'); }
function require_perm($perm) {
    require_login();
    if (!can($perm)) {
        http_response_code(403);
        $title = 'Akses ditolak'; require __DIR__ . '/header.php';
        echo '<div class="alert alert-danger"><strong>403 - Akses ditolak.</strong> Role <b>' . e(me()['nama_role'])
           . '</b> tidak memiliki izin <code>' . e($perm) . '</code>.</div>';
        require __DIR__ . '/footer.php'; exit;
    }
}
function log_act($text) {
    global $pdo;
    $pdo->prepare('INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (?, ?)')
        ->execute([me()['id'] ?? null, $text]);
}

// ---------- Upload file ----------
function upload_file($field, &$error) {
    if (empty($_FILES[$field]['name'])) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) { $error = 'Upload file gagal.'; return false; }
    if ($f['size'] > 5 * 1024 * 1024) { $error = 'Ukuran file maksimal 5 MB.'; return false; }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png'], true)) {
        $error = 'Tipe file tidak diizinkan (pdf, doc, docx, xls, xlsx, jpg, png).'; return false;
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        $error = 'Gagal menyimpan file. Periksa izin folder uploads/.'; return false;
    }
    return $name;
}
