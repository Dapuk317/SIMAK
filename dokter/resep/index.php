<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('dokter');

$dokterId = current_dokter_id($conn);
$stmt = $conn->prepare("
    SELECT r.id, r.status, r.dibuat_pada, rm.id AS rm_id, rm.status AS rm_status,
           ps.nama_lengkap, ps.nomor_rm,
           (SELECT COUNT(*) FROM detail_resep WHERE resep_id = r.id) AS jml_item
    FROM resep r
    JOIN rekam_medis rm ON rm.id = r.rekam_medis_id
    JOIN pendaftaran p ON p.id = rm.pendaftaran_id
    JOIN pasien ps ON ps.id = p.pasien_id
    WHERE r.dokter_id = ?
    ORDER BY r.id DESC LIMIT 200
");
$stmt->bind_param("i", $dokterId);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Resep Obat';
$pageSubtitle = 'Resep yang Anda tulis';
require "../../includes/layout_start.php";
?>
<div class="dashboard-card"><div class="table-wrapper"><table class="dashboard-table">
    <thead><tr><th>Tanggal</th><th>Pasien</th><th>Jumlah Obat</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
        <tr><td><?= e(tgl_id($r['dibuat_pada'], true)) ?></td>
            <td><?= e($r['nama_lengkap']) ?><br><small><?= e($r['nomor_rm']) ?></small></td>
            <td><?= (int)$r['jml_item'] ?> item</td>
            <td><?= badge_resep($r['status']) ?></td>
            <td><a class="btn btn-sm btn-secondary" href="../rekam_medis/lihat.php?id=<?= (int)$r['rm_id'] ?>">Lihat</a>
                <?php if ($r['rm_status'] === 'final'): ?>
                    <a class="btn btn-sm" href="cetak.php?rm=<?= (int)$r['rm_id'] ?>">Cetak</a>
                <?php endif; ?></td></tr>
    <?php endwhile; else: ?><tr><td colspan="5">Belum ada resep.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require "../../includes/layout_end.php"; ?>
