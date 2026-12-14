<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/rekam_medis_view.php";

require_role('dokter');

$dokterId = current_dokter_id($conn);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Hanya dokter pemilik rekam medis yang boleh melihat
$stmt = $conn->prepare("SELECT rm.id, rm.status, rm.pendaftaran_id FROM rekam_medis rm WHERE rm.id = ? AND rm.dokter_id = ?");
$stmt->bind_param("ii", $id, $dokterId);
$stmt->execute();
$rm = $stmt->get_result()->fetch_assoc();
if (!$id || !$rm) { http_response_code(404); exit("Rekam medis tidak ditemukan."); }

$pageTitle = 'Detail Rekam Medis';
$pageSubtitle = 'Hanya dapat dibaca setelah difinalisasi';
require "../../includes/layout_start.php";
render_flash();
render_rekam_medis($conn, (int)$rm['id']);
?>
<p style="margin-top:14px;display:flex;gap:10px;" class="no-print">
    <a class="btn btn-secondary" href="index.php">Kembali</a>
    <?php if ($rm['status'] === 'final'): ?>
        <button class="btn" onclick="window.print()">Cetak Rekam Medis</button>
        <a class="btn" href="../resep/cetak.php?rm=<?= (int)$rm['id'] ?>">Cetak Resep</a>
        <a class="btn" href="../surat_sakit/form.php?rm=<?= (int)$rm['id'] ?>">Surat Sakit</a>
    <?php endif; ?>
    <?php if ($rm['status'] === 'draft'): ?>
        <a class="btn" href="../periksa/index.php?id=<?= (int)$rm['pendaftaran_id'] ?>">Lanjutkan Pemeriksaan</a>
    <?php endif; ?>
</p>
<style>@media print { .sidebar, .topbar, .no-print, .alert { display:none !important; } .main { margin:0 !important; } }</style>
<?php require "../../includes/layout_end.php"; ?>
