<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/rekam_medis_view.php";

require_role('pasien');

$ps = current_pasien($conn);
$pid = (int)($ps['id'] ?? 0);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Hanya rekam medis final milik pasien ini
$stmt = $conn->prepare("SELECT rm.id FROM rekam_medis rm JOIN pendaftaran p ON p.id = rm.pendaftaran_id
                        WHERE rm.id = ? AND p.pasien_id = ? AND rm.status = 'final'");
$stmt->bind_param("ii", $id, $pid);
$stmt->execute();
if (!$id || !$stmt->get_result()->num_rows) { http_response_code(404); exit("Data tidak ditemukan."); }

// Tabel surat_sakit mungkin belum diimpor; halaman ini tetap harus bisa dibuka
$suratId = null;
$q = $conn->prepare("SELECT id FROM surat_sakit WHERE rekam_medis_id = ?");
if ($q) {
    $q->bind_param("i", $id);
    $q->execute();
    $suratId = $q->get_result()->fetch_assoc()['id'] ?? null;
}

$pageTitle = 'Detail Pemeriksaan';
$pageSubtitle = 'Ringkasan hasil kunjungan';
require "../../includes/layout_start.php";
render_rekam_medis($conn, $id);
?>
<p style="margin-top:14px;display:flex;gap:10px;" class="no-print">
    <button class="btn" onclick="window.print()">Cetak</button><a class="btn btn-secondary" href="index.php">Kembali</a>
    <?php if ($suratId): ?> <a class="btn" href="surat.php?id=<?= (int)$suratId ?>">Lihat Surat Sakit</a><?php endif; ?></p>
<style>@media print { .sidebar, .topbar, .no-print, .alert { display:none !important; } .main { margin:0 !important; } }</style>
<?php require "../../includes/layout_end.php"; ?>
