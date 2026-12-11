<?php
require_once __DIR__ . '/includes/crud.php';
require_login();
crud([
  'title' => 'Role', 'table' => 'roles', 'perm' => 'role',
  'sql' => 'SELECT r.id, r.nama_role, r.deskripsi,
            (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS jml_izin,
            (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS jml_user FROM roles r',
  'order' => 'id ASC',
  'columns' => ['nama_role' => 'Role', 'deskripsi' => 'Deskripsi', 'jml_izin' => 'Jumlah izin', 'jml_user' => 'Jumlah pengguna'],
  'fields' => [
    ['name' => 'nama_role', 'label' => 'Nama role', 'type' => 'text', 'required' => true],
    ['name' => 'deskripsi', 'label' => 'Deskripsi', 'type' => 'text'],
  ],
  'before_delete' => fn($id) => $id <= 4 ? 'Role bawaan tidak dapat dihapus.' : null,
  'row_actions' => fn($r) => can('rbac.manage') ? '<a href="role_permissions.php?id=' . $r['id'] . '" class="btn btn-sm btn-outline-dark"><i class="bi bi-key"></i> Hak akses</a>' : '',
]);
