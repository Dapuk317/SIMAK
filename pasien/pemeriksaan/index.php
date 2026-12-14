<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('pasien');

$ps = current_pasien($conn);
$pid = (int)($ps['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT rm.id, p.tanggal_kunjungan, d.nama_lengkap AS dokter,
           (SELECT CONCAT(c.kode, ' - ', c.deskripsi) FROM detail_diagnosis dd JOIN icd10_codes c ON c.id = dd.icd10_code_id
             WHERE dd.rekam_medis_id = rm.id ORDER BY dd.diagnosis_utama DESC, dd.urutan LIMIT 1) AS diagnosis
    FROM rekam_medis rm
    JOIN pendaftaran p ON p.id = rm.pendaftaran_id
    JOIN dokter d ON d.id = rm.dokter_id
    WHERE p.pasien_id = ? AND rm.status = 'final'
    ORDER BY p.tanggal_kunjungan DESC, rm.id DESC");
$stmt->bind_param("i", $pid);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Riwayat Pemeriksaan';
$pageSubtitle = 'Hasil pemeriksaan yang telah difinalisasi dokter';
require "../../includes/layout_start.php";
?>
<div class="dashboard-card"><div class="table-wrapper"><table class="dashboard-table">
    <thead><tr><th>Tanggal</th><th>Dokter</th><th>Diagnosis</th><th>Aksi</th></tr></thead><tbody>
    <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
        <tr><td><?= e(tgl_id($r['tanggal_kunjungan'])) ?></td><td><?= e($r['dokter']) ?></td>
            <td><?= e($r['diagnosis'] ?: '-') ?></td>
            <td><a class="btn btn-sm" href="detail.php?id=<?= (int)$r['id'] ?>">Detail</a></td></tr>
    <?php endwhile; else: ?><tr><td colspan="4">Belum ada hasil pemeriksaan.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require "../../includes/layout_end.php"; ?>
