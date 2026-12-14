<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/surat_sakit_view.php";

require_role('pasien');

$ps = current_pasien($conn);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$surat = $id ? ambil_surat_sakit($conn, $id) : null;

// Pasien hanya boleh membuka surat miliknya sendiri
if (!$ps || !$surat || (int)$surat['pasien_id'] !== (int)$ps['id']) {
    http_response_code(404);
    exit("Surat tidak ditemukan.");
}

$pageTitle = 'Surat Sakit';
$pageSubtitle = 'Cetak dengan Ctrl+P';
require "../../includes/layout_start.php";
render_surat_sakit($surat);
?>
<p style="margin-top:14px;display:flex;gap:10px;" class="no-print">
    <button class="btn" onclick="window.print()">Cetak</button>
    <a class="btn btn-secondary" href="detail.php?id=<?= (int)$surat['rekam_medis_id'] ?>">Kembali</a>
</p>
<style>@media print { .sidebar, .topbar, .no-print, .alert { display:none !important; } .main { margin:0 !important; } }</style>
<?php require "../../includes/layout_end.php"; ?>
