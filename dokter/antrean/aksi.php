<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('dokter');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php"); exit; }
csrf_require();

$dokterId = current_dokter_id($conn);
$id       = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$aksi     = $_POST['aksi'] ?? '';
$tanggal  = tanggal_valid($_POST['tanggal'] ?? '', date('Y-m-d'));
$kembali  = "index.php?tanggal=" . urlencode($tanggal);

if (!$dokterId || !$id) { header("Location: " . $kembali); exit; }

if ($aksi === 'panggil') {
    $stmt = $conn->prepare("UPDATE pendaftaran SET status='dipanggil'
                            WHERE id=? AND dokter_id=? AND status='menunggu'");
    $stmt->bind_param("ii", $id, $dokterId);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    if ($ok) log_aktivitas($conn, 'Panggil pasien', 'pendaftaran', $id);
    flash_set($ok ? 'success' : 'error', $ok ? 'Pasien dipanggil.' : 'Status pasien tidak dapat diubah.');
} elseif ($aksi === 'tidak_hadir') {
    $stmt = $conn->prepare("UPDATE pendaftaran SET status='batal'
                            WHERE id=? AND dokter_id=? AND status IN ('menunggu','dipanggil')");
    $stmt->bind_param("ii", $id, $dokterId);
    $stmt->execute();
    $ok = $stmt->affected_rows > 0;
    if ($ok) log_aktivitas($conn, 'Pasien tidak hadir', 'pendaftaran', $id);
    flash_set($ok ? 'success' : 'error', $ok ? 'Pasien ditandai tidak hadir.' : 'Status pasien tidak dapat diubah.');
}

header("Location: " . $kembali);
exit;
