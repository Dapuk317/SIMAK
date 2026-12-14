<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/_validasi.php";

require_role_any($allowedRoles ?? ['apoteker']);

$error = '';
$o = ['kode_obat' => '', 'nama_obat' => '', 'bentuk_sediaan' => '', 'satuan' => '', 'harga_jual' => '0',
      'stok' => '0', 'stok_minimum' => '0', 'tanggal_kedaluwarsa' => '', 'aktif' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    [$data, $error] = validasi_obat($_POST, true);
    $o = array_merge($o, $_POST);
    if (!$error) {
        $stmt = $conn->prepare("INSERT INTO obat (kode_obat, nama_obat, bentuk_sediaan, satuan, harga_jual, stok, stok_minimum, tanggal_kedaluwarsa)
                                VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssddds", $data['kode_obat'], $data['nama_obat'], $data['bentuk_sediaan'], $data['satuan'],
                          $data['harga_jual'], $data['stok'], $data['stok_minimum'], $data['tanggal_kedaluwarsa']);
        if ($stmt->execute()) {
            log_aktivitas($conn, 'Tambah obat', 'obat', $conn->insert_id, $data['nama_obat']);
            flash_set('success', 'Obat berhasil ditambahkan.');
            header("Location: index.php"); exit;
        }
        $error = $stmt->errno === 1062 ? 'Kode obat sudah digunakan.' : 'Gagal menyimpan obat.';
    }
}

$edit = false;
$pageTitle = 'Tambah Obat';
$pageSubtitle = 'Data obat baru';
require __DIR__ . "/../../includes/layout_start.php";
echo '<div class="dashboard-card">';
require __DIR__ . "/_form.php";
echo '</div>';
require __DIR__ . "/../../includes/layout_end.php";
