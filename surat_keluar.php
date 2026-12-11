<?php
require_once __DIR__ . '/includes/crud.php';
require_login();
crud([
  'title' => 'Surat Keluar', 'table' => 'surat_keluar', 'perm' => 'surat_keluar',
  'sql' => 'SELECT id, no_surat, tujuan, perihal, tanggal_kirim, file_path FROM surat_keluar',
  'search' => ['no_surat', 'tujuan', 'perihal'],
  'columns' => ['no_surat' => 'No. surat', 'tujuan' => 'Tujuan', 'perihal' => 'Perihal', 'tanggal_kirim' => 'Tanggal kirim', 'file_path' => 'File'],
  'fields' => [
    ['name' => 'no_surat', 'label' => 'Nomor surat', 'type' => 'text', 'required' => true],
    ['name' => 'tujuan', 'label' => 'Tujuan', 'type' => 'text', 'required' => true],
    ['name' => 'perihal', 'label' => 'Perihal', 'type' => 'text', 'required' => true],
    ['name' => 'tanggal_kirim', 'label' => 'Tanggal kirim', 'type' => 'date', 'required' => true],
    ['name' => 'file_path', 'label' => 'File surat', 'type' => 'file'],
  ],
  'auto_insert' => ['created_by' => me()['id'] ?? null],
]);
