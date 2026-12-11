<?php
require_once __DIR__ . '/includes/crud.php';
crud([
  'title' => 'Klasifikasi Arsip', 'table' => 'klasifikasi_arsip', 'perm' => 'klasifikasi',
  'sql' => 'SELECT id, kode, nama, masa_retensi_tahun FROM klasifikasi_arsip',
  'search' => ['kode', 'nama'], 'order' => 'kode ASC',
  'columns' => ['kode' => 'Kode', 'nama' => 'Nama klasifikasi', 'masa_retensi_tahun' => 'Retensi (tahun)'],
  'fields' => [
    ['name' => 'kode', 'label' => 'Kode', 'type' => 'text', 'required' => true],
    ['name' => 'nama', 'label' => 'Nama klasifikasi', 'type' => 'text', 'required' => true],
    ['name' => 'masa_retensi_tahun', 'label' => 'Masa retensi (tahun)', 'type' => 'number', 'required' => true, 'default' => 5],
  ],
]);
