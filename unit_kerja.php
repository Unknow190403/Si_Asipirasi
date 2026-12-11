<?php
require_once __DIR__ . '/includes/crud.php';
crud([
  'title' => 'Unit Kerja', 'table' => 'unit_kerja', 'perm' => 'unit',
  'sql' => 'SELECT id, nama_unit FROM unit_kerja',
  'search' => ['nama_unit'], 'order' => 'nama_unit ASC',
  'columns' => ['nama_unit' => 'Nama unit'],
  'fields' => [['name' => 'nama_unit', 'label' => 'Nama unit', 'type' => 'text', 'required' => true]],
]);
