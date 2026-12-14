<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role_any($allowedRoles ?? ['resepsionis']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

csrf_require();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit;
}

$cek = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM pendaftaran
    WHERE pasien_id = ?
");

$cek->bind_param("i", $id);
$cek->execute();

$total = $cek->get_result()->fetch_assoc()['total'];

if ($total > 0) {
    flash_set('error', 'Pasien tidak dapat dihapus karena sudah memiliki riwayat pendaftaran.');
    header("Location: index.php");
    exit;
}

$hapus = $conn->prepare("DELETE FROM pasien WHERE id = ?");
$hapus->bind_param("i", $id);
$hapus->execute();
flash_set('success', 'Data pasien berhasil dihapus.');

header("Location: index.php");
exit;