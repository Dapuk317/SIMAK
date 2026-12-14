<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/surat_sakit_view.php";

require_role('dokter');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$surat = $id ? ambil_surat_sakit($conn, $id) : null;

// Dokter hanya boleh membuka surat yang ia terbitkan sendiri
if (!$surat || (int)$surat['dokter_id'] !== current_dokter_id($conn)) {
    http_response_code(404);
    exit("Surat tidak ditemukan.");
}

$pageTitle = 'Surat Sakit';
$pageSubtitle = 'Cetak dengan Ctrl+P';
require "../../includes/layout_start.php";
render_flash();
render_surat_sakit($surat);
?>
<p style="margin-top:14px;display:flex;gap:10px;" class="no-print">
    <button class="btn" onclick="window.print()">Cetak</button>
    <a class="btn btn-secondary" href="form.php?rm=<?= (int)$surat['rekam_medis_id'] ?>">Ubah</a>
    <a class="btn btn-secondary" href="index.php">Kembali</a>
</p>
<style>@media print { .sidebar, .topbar, .no-print, .alert { display:none !important; } .main { margin:0 !important; } }</style>
<?php require "../../includes/layout_end.php"; ?>
