<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "_simpan.php";

require_role('admin');

$dokterList = $conn->query("SELECT id, nama_lengkap FROM dokter WHERE aktif = 1 ORDER BY nama_lengkap")->fetch_all(MYSQLI_ASSOC);
$j = ['dokter_id' => 0, 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '14:00', 'kuota_pasien' => 20, 'aktif' => 1];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $j = array_merge($j, $_POST);
    $dokterId = (int)($_POST['dokter_id'] ?? 0);
    $ada = $conn->prepare("SELECT id FROM dokter WHERE id=? AND aktif=1"); $ada->bind_param("i", $dokterId); $ada->execute();
    if (!$ada->get_result()->num_rows) $error = 'Pilih dokter yang aktif.';
    else $error = validasi_jadwal($conn, $_POST, $dokterId, null);

    if (!$error) {
        $hari = (int)$_POST['hari']; $m = $_POST['jam_mulai'] . ':00'; $s = $_POST['jam_selesai'] . ':00';
        $kuota = (int)$_POST['kuota_pasien']; $aktif = ($_POST['aktif'] ?? '1') === '1' ? 1 : 0;
        $q = $conn->prepare("INSERT INTO jadwal_dokter (dokter_id, hari, jam_mulai, jam_selesai, kuota_pasien, aktif) VALUES (?,?,?,?,?,?)");
        $q->bind_param("iissii", $dokterId, $hari, $m, $s, $kuota, $aktif);
        if ($q->execute()) {
            log_aktivitas($conn, 'Tambah jadwal dokter', 'jadwal_dokter', $conn->insert_id, "dokter $dokterId hari $hari");
            flash_set('success', 'Jadwal ditambahkan.');
            header("Location: index.php"); exit;
        }
        $error = 'Gagal menyimpan jadwal.';
    }
}

$edit = false;
$pageTitle = 'Tambah Jadwal';
$pageSubtitle = 'Jadwal praktik dokter';
require "../../includes/layout_start.php";
require "_form.php";
require "../../includes/layout_end.php";
