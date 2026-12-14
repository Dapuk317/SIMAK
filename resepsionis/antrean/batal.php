<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('resepsionis');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

csrf_require();

$id      = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$tanggal = $_POST['tanggal'] ?? date('Y-m-d');
$kembali = "index.php?tanggal=" . urlencode($tanggal);

if (!$id) {
    header("Location: " . $kembali);
    exit;
}

// Hanya pendaftaran berstatus 'menunggu' yang boleh dibatalkan resepsionis
$stmt = $conn->prepare("
    UPDATE pendaftaran SET status = 'batal'
    WHERE id = ? AND status = 'menunggu'
");
$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    flash_set('success', 'Pendaftaran berhasil dibatalkan.');
} else {
    flash_set('error', 'Pendaftaran tidak dapat dibatalkan (sudah diproses atau tidak ditemukan).');
}

header("Location: " . $kembali);
exit;
