<?php
require_once __DIR__ . '/includes/crud.php';
require_login();
crud([
  'title' => 'Surat Masuk', 'table' => 'surat_masuk', 'perm' => 'surat_masuk',
  'sql' => 'SELECT id, no_surat, pengirim, perihal, tanggal_terima, file_path FROM surat_masuk',
  'search' => ['no_surat', 'pengirim', 'perihal'],
  'columns' => ['no_surat' => 'No. surat', 'pengirim' => 'Pengirim', 'perihal' => 'Perihal', 'tanggal_terima' => 'Tanggal terima', 'file_path' => 'File'],
  'fields' => [
    ['name' => 'no_surat', 'label' => 'Nomor surat', 'type' => 'text', 'required' => true],
    ['name' => 'pengirim', 'label' => 'Pengirim', 'type' => 'text', 'required' => true],
    ['name' => 'perihal', 'label' => 'Perihal', 'type' => 'text', 'required' => true],
    ['name' => 'tanggal_terima', 'label' => 'Tanggal terima', 'type' => 'date', 'required' => true],
    ['name' => 'file_path', 'label' => 'File surat', 'type' => 'file'],
  ],
  'auto_insert' => ['created_by' => me()['id'] ?? null],
  'row_actions' => fn($r) => can('disposisi.view') ? '<a href="disposisi.php?surat_id=' . $r['id'] . '" class="btn btn-sm btn-outline-secondary" title="Disposisi"><i class="bi bi-send-check"></i></a>' : '',
]);
