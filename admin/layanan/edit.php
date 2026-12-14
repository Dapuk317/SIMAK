<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "_proses.php";

require_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $conn->prepare("SELECT * FROM layanan WHERE id = ?");
$stmt->bind_param("i", $id); $stmt->execute();
$l = $stmt->get_result()->fetch_assoc();
if (!$id || !$l) { http_response_code(404); exit("Layanan tidak ditemukan."); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    [$d, $error] = validasi_layanan($_POST);
    if (!$error) {
        $q = $conn->prepare("UPDATE layanan SET kode_layanan=?, nama_layanan=?, deskripsi=?, tarif=?, aktif=? WHERE id=?");
        $q->bind_param("sssdii", $d['kode'], $d['nama'], $d['desk'], $d['tarif'], $d['aktif'], $id);
        if ($q->execute()) {
            log_aktivitas($conn, 'Ubah layanan', 'layanan', $id, $d['nama']);
            flash_set('success', 'Layanan diperbarui. Tagihan lama tidak berubah.');
            header("Location: index.php"); exit;
        }
        $error = $q->errno === 1062 ? 'Kode layanan sudah digunakan.' : 'Gagal menyimpan perubahan.';
    }
    $l = array_merge($l, $_POST);
}

$pageTitle = 'Edit Layanan';
$pageSubtitle = $l['nama_layanan'];
require "../../includes/layout_start.php";
require "_form.php";
require "../../includes/layout_end.php";
