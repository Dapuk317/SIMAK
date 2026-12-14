<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/resep_view.php";

require_role('dokter');

$dokterId = current_dokter_id($conn);
$rmId = filter_input(INPUT_GET, 'rm', FILTER_VALIDATE_INT);

// Hanya resep dari rekam medis final milik dokter yang sedang login
$stmt = $conn->prepare("SELECT id FROM rekam_medis WHERE id = ? AND dokter_id = ? AND status = 'final'");
$stmt->bind_param("ii", $rmId, $dokterId);
$stmt->execute();
if (!$rmId || !$stmt->get_result()->num_rows) {
    http_response_code(404);
    exit("Resep tidak ditemukan atau rekam medis belum final.");
}

$pageTitle = 'Cetak Resep';
$pageSubtitle = 'Cetak dengan Ctrl+P';
require "../../includes/layout_start.php";
if (!render_resep_cetak($conn, $rmId)) echo '<div class="alert alert-error">Rekam medis ini tidak memiliki resep.</div>';
?>
<p style="margin-top:14px;display:flex;gap:10px;" class="no-print">
    <button class="btn" onclick="window.print()">Cetak</button>
    <a class="btn btn-secondary" href="index.php">Kembali</a>
</p>
<style>@media print { .sidebar, .topbar, .no-print, .alert { display:none !important; } .main { margin:0 !important; } }</style>
<?php require "../../includes/layout_end.php"; ?>
