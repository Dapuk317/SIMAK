<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('pasien');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php"); exit; }
csrf_require();

$ps = current_pasien($conn);
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$pid = (int)($ps['id'] ?? 0);

$stmt = $conn->prepare("UPDATE pendaftaran SET status='batal' WHERE id=? AND pasien_id=? AND status='menunggu'");
$stmt->bind_param("ii", $id, $pid);
$stmt->execute();
if ($stmt->affected_rows > 0) {
    log_aktivitas($conn, 'Pasien membatalkan pendaftaran', 'pendaftaran', $id);
    flash_set('success', 'Pendaftaran dibatalkan.');
} else {
    flash_set('error', 'Pendaftaran tidak dapat dibatalkan (sudah dipanggil atau bukan milik Anda).');
}
header("Location: index.php");
exit;
