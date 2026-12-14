<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "_proses.php";

require_role('admin');

$l = ['kode_layanan' => '', 'nama_layanan' => '', 'tarif' => '0', 'deskripsi' => '', 'aktif' => 1];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $l = array_merge($l, $_POST);
    [$d, $error] = validasi_layanan($_POST);
    if (!$error) {
        $q = $conn->prepare("INSERT INTO layanan (kode_layanan, nama_layanan, deskripsi, tarif, aktif) VALUES (?,?,?,?,?)");
        $q->bind_param("sssdi", $d['kode'], $d['nama'], $d['desk'], $d['tarif'], $d['aktif']);
        if ($q->execute()) {
            log_aktivitas($conn, 'Tambah layanan', 'layanan', $conn->insert_id, $d['nama']);
            flash_set('success', 'Layanan ditambahkan.');
            header("Location: index.php"); exit;
        }
        $error = $q->errno === 1062 ? 'Kode layanan sudah digunakan.' : 'Gagal menyimpan layanan.';
    }
}

$pageTitle = 'Tambah Layanan';
$pageSubtitle = 'Layanan baru dan tarifnya';
require "../../includes/layout_start.php";
require "_form.php";
require "../../includes/layout_end.php";
