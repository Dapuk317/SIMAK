<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "_simpan.php";

require_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $conn->prepare("SELECT * FROM jadwal_dokter WHERE id = ?");
$stmt->bind_param("i", $id); $stmt->execute();
$j = $stmt->get_result()->fetch_assoc();
if (!$id || !$j) { http_response_code(404); exit("Jadwal tidak ditemukan."); }

$dokterList = $conn->query("SELECT id, nama_lengkap FROM dokter ORDER BY nama_lengkap")->fetch_all(MYSQLI_ASSOC);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $error = validasi_jadwal($conn, $_POST, (int)$j['dokter_id'], $id);
    if (!$error) {
        $hari = (int)$_POST['hari']; $m = $_POST['jam_mulai'] . ':00'; $s = $_POST['jam_selesai'] . ':00';
        $kuota = (int)$_POST['kuota_pasien']; $aktif = ($_POST['aktif'] ?? '1') === '1' ? 1 : 0;
        $q = $conn->prepare("UPDATE jadwal_dokter SET hari=?, jam_mulai=?, jam_selesai=?, kuota_pasien=?, aktif=? WHERE id=?");
        $q->bind_param("issiii", $hari, $m, $s, $kuota, $aktif, $id);
        if ($q->execute()) {
            log_aktivitas($conn, 'Ubah jadwal dokter', 'jadwal_dokter', $id);
            flash_set('success', 'Jadwal diperbarui.');
            header("Location: index.php"); exit;
        }
        $error = 'Gagal menyimpan perubahan.';
    }
    $j = array_merge($j, $_POST);
}

$edit = true;
$pageTitle = 'Edit Jadwal';
$pageSubtitle = 'Jadwal lama tidak dihapus agar riwayat pendaftaran tetap utuh; nonaktifkan bila tidak dipakai';
require "../../includes/layout_start.php";
require "_form.php";
require "../../includes/layout_end.php";
