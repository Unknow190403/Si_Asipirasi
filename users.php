<?php
require_once __DIR__ . '/includes/crud.php';
crud([
  'title' => 'Pengguna', 'table' => 'users', 'perm' => 'user',
  'sql' => "SELECT u.id, u.nama, u.email, r.nama_role AS role, k.nama_unit AS unit
            FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN unit_kerja k ON k.id = u.unit_kerja_id",
  'search' => ['nama', 'email', 'role'],
  'columns' => ['nama' => 'Nama', 'email' => 'Email', 'role' => 'Role', 'unit' => 'Unit kerja'],
  'fields' => [
    ['name' => 'nama', 'label' => 'Nama lengkap', 'type' => 'text', 'required' => true],
    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
    ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true],
    ['name' => 'role_id', 'label' => 'Role', 'type' => 'select', 'required' => true,
      'options' => fn() => $pdo->query('SELECT id, nama_role FROM roles ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR)],
    ['name' => 'unit_kerja_id', 'label' => 'Unit kerja', 'type' => 'select',
      'options' => fn() => $pdo->query('SELECT id, nama_unit FROM unit_kerja ORDER BY nama_unit')->fetchAll(PDO::FETCH_KEY_PAIR)],
  ],
  'before_delete' => fn($id) => $id === (int)me()['id'] ? 'Anda tidak dapat menghapus akun yang sedang dipakai.' : null,
]);
