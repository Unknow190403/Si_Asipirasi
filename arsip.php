<?php
require_once __DIR__ . '/includes/crud.php';
require_login();
$badge = ['Aktif' => 'success', 'Inaktif' => 'secondary', 'Dipinjam' => 'warning', 'Musnah' => 'dark'];
crud([
  'title' => 'Arsip Dokumen', 'table' => 'arsip', 'perm' => 'arsip', 'download_perm' => 'arsip.download',
  'sql' => "SELECT a.id, a.kode_arsip, a.judul, k.nama AS klasifikasi, a.tanggal_arsip, a.lokasi_fisik, a.file_path, a.status,
            DATE_ADD(a.tanggal_arsip, INTERVAL k.masa_retensi_tahun YEAR) AS habis_retensi
            FROM arsip a JOIN klasifikasi_arsip k ON k.id = a.klasifikasi_id",
  'search' => ['kode_arsip', 'judul', 'klasifikasi', 'lokasi_fisik'],
  'columns' => ['kode_arsip' => 'Kode', 'judul' => 'Judul', 'klasifikasi' => 'Klasifikasi', 'tanggal_arsip' => 'Tanggal',
                'lokasi_fisik' => 'Lokasi fisik', 'habis_retensi' => 'Habis retensi', 'file_path' => 'File', 'status' => 'Status'],
  'format' => [
    'status' => fn($r) => '<span class="badge text-bg-' . ($badge[$r['status']] ?? 'light') . '">' . e($r['status']) . '</span>',
    'habis_retensi' => fn($r) => e(tgl($r['habis_retensi'])) . (strtotime($r['habis_retensi']) < time() && $r['status'] !== 'Musnah' ? ' <span class="badge text-bg-danger">lewat</span>' : ''),
  ],
  'fields' => [
    ['name' => 'kode_arsip', 'label' => 'Kode arsip', 'type' => 'text', 'required' => true],
    ['name' => 'judul', 'label' => 'Judul / uraian', 'type' => 'text', 'required' => true],
    ['name' => 'klasifikasi_id', 'label' => 'Klasifikasi', 'type' => 'select', 'required' => true,
      'options' => fn() => $pdo->query("SELECT id, CONCAT(kode, ' - ', nama) FROM klasifikasi_arsip ORDER BY kode")->fetchAll(PDO::FETCH_KEY_PAIR)],
    ['name' => 'tanggal_arsip', 'label' => 'Tanggal arsip', 'type' => 'date', 'required' => true],
    ['name' => 'lokasi_fisik', 'label' => 'Lokasi fisik', 'type' => 'text'],
    ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true, 'default' => 'Aktif',
      'options' => ['Aktif' => 'Aktif', 'Inaktif' => 'Inaktif', 'Dipinjam' => 'Dipinjam', 'Musnah' => 'Musnah']],
    ['name' => 'file_path', 'label' => 'File dokumen', 'type' => 'file'],
  ],
  'auto_insert' => ['created_by' => me()['id'] ?? null],
]);
