<?php
// Mesin CRUD generik: dipakai oleh halaman arsip, surat, pengguna, dll.
// Setiap aksi dicek permission-nya (RBAC) di sisi server.
require_once __DIR__ . '/app.php';

function crud_remove_files($c, $row) {
    foreach ($c['fields'] as $f) {
        if ($f['type'] === 'file' && !empty($row[$f['name']])) {
            $path = __DIR__ . '/../uploads/' . basename($row[$f['name']]);
            if (is_file($path)) @unlink($path);
        }
    }
}

function crud(array $c) {
    global $pdo;
    $p = $c['perm'];
    $t = $c['table'];
    $self = basename($_SERVER['SCRIPT_NAME']);
    require_perm("$p.view");

    $errors = [];
    $old = [];
    $formId = null; // diisi jika form harus ditampilkan ulang

    // ---------------- Proses POST ----------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $do = $_POST['do'] ?? '';

        if ($do === 'delete') {
            require_perm("$p.delete");
            $did = (int)($_POST['id'] ?? 0);
            if (!empty($c['before_delete']) && ($msg = $c['before_delete']($did))) {
                flash($msg, 'danger'); redirect($self);
            }
            try {
                $st = $pdo->prepare("SELECT * FROM $t WHERE id = ?"); $st->execute([$did]);
                $row = $st->fetch();
                $pdo->prepare("DELETE FROM $t WHERE id = ?")->execute([$did]);
                if ($row) crud_remove_files($c, $row);
                log_act('Menghapus ' . $c['title'] . ' #' . $did);
                flash('Data berhasil dihapus.');
            } catch (PDOException $ex) {
                flash('Data tidak dapat dihapus karena masih dipakai oleh data lain.', 'danger');
            }
            redirect($self);
        }

        if ($do === 'save') {
            $sid = (int)($_POST['id'] ?? 0);
            require_perm($sid ? "$p.update" : "$p.create");
            $data = [];
            foreach ($c['fields'] as $f) {
                $n = $f['name'];
                if ($f['type'] === 'file') {
                    $err = '';
                    $up = upload_file($n, $err);
                    if ($up === false) $errors[] = $err;
                    elseif ($up !== null) $data[$n] = $up;
                    continue;
                }
                $v = trim($_POST[$n] ?? '');
                if ($f['type'] === 'password') {
                    if ($v === '' && $sid) continue;          // kosong saat edit = tidak diganti
                    if ($v === '') { $errors[] = $f['label'] . ' wajib diisi.'; continue; }
                    if (strlen($v) < 6) { $errors[] = $f['label'] . ' minimal 6 karakter.'; continue; }
                    $v = password_hash($v, PASSWORD_DEFAULT);
                } elseif (!empty($f['required']) && $v === '') {
                    $errors[] = $f['label'] . ' wajib diisi.';
                }
                $data[$n] = ($v === '') ? null : $v;
            }

            if (!$errors) {
                try {
                    if ($sid) {
                        $oldRow = $pdo->prepare("SELECT * FROM $t WHERE id = ?");
                        $oldRow->execute([$sid]);
                        $oldRow = $oldRow->fetch();
                        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
                        $pdo->prepare("UPDATE $t SET $set WHERE id = ?")->execute([...array_values($data), $sid]);
                        // hapus file lama jika diganti
                        foreach ($c['fields'] as $f) {
                            if ($f['type'] === 'file' && isset($data[$f['name']]) && !empty($oldRow[$f['name']])) {
                                $path = __DIR__ . '/../uploads/' . basename($oldRow[$f['name']]);
                                if (is_file($path)) @unlink($path);
                            }
                        }
                        log_act('Mengubah ' . $c['title'] . ' #' . $sid);
                        flash('Data berhasil diperbarui.');
                    } else {
                        if (!empty($c['auto_insert'])) $data = array_merge($data, $c['auto_insert']);
                        $cols = implode(', ', array_keys($data));
                        $qs = implode(', ', array_fill(0, count($data), '?'));
                        $pdo->prepare("INSERT INTO $t ($cols) VALUES ($qs)")->execute(array_values($data));
                        log_act('Menambah ' . $c['title'] . ' #' . $pdo->lastInsertId());
                        flash('Data berhasil ditambahkan.');
                    }
                    redirect($self);
                } catch (PDOException $ex) {
                    $errors[] = ($ex->errorInfo[1] ?? 0) == 1062
                        ? 'Data duplikat: kode/email tersebut sudah dipakai.'
                        : 'Gagal menyimpan data.';
                }
            }
            $old = $_POST;
            $formId = $sid;
        }
    }

    // ---------------- Tampilan ----------------
    $title = $c['title'];
    $mode = $_GET['mode'] ?? 'list';
    if ($formId !== null) $mode = 'form';

    if ($mode === 'form') {
        $eid = $formId !== null ? $formId : (int)($_GET['id'] ?? 0);
        require_perm($eid ? "$p.update" : "$p.create");
        if ($eid && !$old) {
            $st = $pdo->prepare("SELECT * FROM $t WHERE id = ?"); $st->execute([$eid]);
            $old = $st->fetch();
            if (!$old) { flash('Data tidak ditemukan.', 'danger'); redirect($self); }
        }
        $title = ($eid ? 'Ubah ' : 'Tambah ') . $c['title'];
        require __DIR__ . '/header.php';
        foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
        echo '<div class="panel"><form method="post" enctype="multipart/form-data" class="row g-3">';
        echo csrf_field() . '<input type="hidden" name="do" value="save"><input type="hidden" name="id" value="' . $eid . '">';
        foreach ($c['fields'] as $f) {
            $n = $f['name'];
            $val = $old[$n] ?? ($f['default'] ?? '');
            $req = !empty($f['required']) && !($f['type'] === 'password' && $eid) ? ' required' : '';
            echo '<div class="col-md-' . ($f['type'] === 'textarea' ? '12' : '6') . '"><label class="form-label">' . e($f['label']) . (!empty($f['required']) && $f['type'] !== 'password' ? ' *' : '') . '</label>';
            switch ($f['type']) {
                case 'textarea':
                    echo '<textarea name="' . $n . '" class="form-control" rows="3"' . $req . '>' . e($val) . '</textarea>'; break;
                case 'select':
                    $opts = is_callable($f['options']) ? $f['options']() : $f['options'];
                    echo '<select name="' . $n . '" class="form-select"' . $req . '><option value="">- Pilih -</option>';
                    foreach ($opts as $ov => $ol) echo '<option value="' . e($ov) . '"' . ((string)$ov === (string)$val ? ' selected' : '') . '>' . e($ol) . '</option>';
                    echo '</select>'; break;
                case 'file':
                    echo '<input type="file" name="' . $n . '" class="form-control">';
                    if (!empty($old[$n])) echo '<div class="form-text">File saat ini: ' . e($old[$n]) . ' (unggah baru untuk mengganti)</div>';
                    else echo '<div class="form-text">PDF, Word, Excel, JPG, PNG. Maks 5 MB.</div>';
                    break;
                case 'password':
                    echo '<input type="password" name="' . $n . '" class="form-control" autocomplete="new-password"' . $req . '>';
                    if ($eid) echo '<div class="form-text">Kosongkan jika tidak ingin mengganti.</div>';
                    break;
                default:
                    $type = in_array($f['type'], ['number','date','email'], true) ? $f['type'] : 'text';
                    echo '<input type="' . $type . '" name="' . $n . '" value="' . e($val) . '" class="form-control"' . $req . '>';
            }
            echo '</div>';
        }
        echo '<div class="col-12"><button class="btn btn-primary">Simpan</button> <a href="' . $self . '" class="btn btn-outline-secondary">Batal</a></div>';
        echo '</form></div>';
        require __DIR__ . '/footer.php';
        return;
    }

    // ----- Daftar data + pencarian + paginasi -----
    $q = trim($_GET['q'] ?? '');
    $where = ''; $params = [];
    if ($q !== '' && !empty($c['search'])) {
        $parts = [];
        foreach ($c['search'] as $col) { $parts[] = "$col LIKE ?"; $params[] = "%$q%"; }
        $where = 'WHERE ' . implode(' OR ', $parts);
    }
    $order = $c['order'] ?? 'id DESC';
    $per = 15;
    $page = max(1, (int)($_GET['page'] ?? 1));
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM ({$c['sql']}) x $where"); $cnt->execute($params);
    $total = (int)$cnt->fetchColumn();
    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    $off = ($page - 1) * $per;
    $st = $pdo->prepare("SELECT * FROM ({$c['sql']}) x $where ORDER BY $order LIMIT $per OFFSET $off");
    $st->execute($params);
    $rows = $st->fetchAll();

    $ftype = [];
    foreach ($c['fields'] as $f) $ftype[$f['name']] = $f['type'];
    $dlPerm = $c['download_perm'] ?? "$p.view";

    require __DIR__ . '/header.php';
    echo '<div class="d-flex flex-wrap gap-2 mb-3 no-print">';
    if (!empty($c['search'])) {
        echo '<form class="d-flex gap-2" method="get"><input name="q" value="' . e($q) . '" class="form-control" placeholder="Cari..."><button class="btn btn-outline-secondary">Cari</button></form>';
    }
    if (can("$p.create")) echo '<a href="' . $self . '?mode=form" class="btn btn-primary ms-auto"><i class="bi bi-plus-lg"></i> Tambah</a>';
    echo '</div><div class="panel p-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>#</th>';
    foreach ($c['columns'] as $label) echo '<th>' . e($label) . '</th>';
    echo '<th class="no-print">Aksi</th></tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="' . (count($c['columns']) + 2) . '" class="text-center text-muted py-4">Belum ada data.</td></tr>';
    foreach ($rows as $i => $r) {
        echo '<tr><td>' . ($off + $i + 1) . '</td>';
        foreach ($c['columns'] as $key => $label) {
            if (isset($c['format'][$key])) { echo '<td>' . $c['format'][$key]($r) . '</td>'; continue; }
            $t2 = $ftype[$key] ?? '';
            if ($t2 === 'file') {
                echo '<td>' . (!empty($r[$key]) && can($dlPerm) ? '<a href="download.php?f=' . urlencode($r[$key]) . '"><i class="bi bi-paperclip"></i> Unduh</a>' : '<span class="text-muted">-</span>') . '</td>';
            } elseif ($t2 === 'date') {
                echo '<td>' . e(tgl($r[$key])) . '</td>';
            } else {
                echo '<td>' . e($r[$key] ?? '-') . '</td>';
            }
        }
        echo '<td class="no-print text-nowrap">';
        if (!empty($c['row_actions'])) echo $c['row_actions']($r) . ' ';
        if (can("$p.update")) echo '<a href="' . $self . '?mode=form&id=' . $r['id'] . '" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a> ';
        if (can("$p.delete")) {
            echo '<form method="post" class="d-inline" onsubmit="return confirm(\'Hapus data ini?\')">' . csrf_field()
               . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . $r['id'] . '">'
               . '<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div></div>';
    if ($pages > 1) {
        echo '<nav class="mt-3 no-print"><ul class="pagination pagination-sm">';
        for ($i = 1; $i <= $pages; $i++) {
            echo '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="' . $self . '?page=' . $i . '&q=' . urlencode($q) . '">' . $i . '</a></li>';
        }
        echo '</ul></nav>';
    }
    require __DIR__ . '/footer.php';
}
