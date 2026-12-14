<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('apoteker');

$data = $conn->query("
    SELECT r.id, r.status, r.dibuat_pada, ps.nama_lengkap, ps.nomor_rm, d.nama_lengkap AS nama_dokter,
           (SELECT COUNT(*) FROM detail_resep WHERE resep_id = r.id) AS jml_item
    FROM resep r
    JOIN rekam_medis rm ON rm.id = r.rekam_medis_id AND rm.status = 'final'
    JOIN pendaftaran p ON p.id = rm.pendaftaran_id
    JOIN pasien ps ON ps.id = p.pasien_id
    JOIN dokter d ON d.id = r.dokter_id
    WHERE r.status IN ('dibuat','diproses')
    ORDER BY r.id ASC
");

$pageTitle = 'Resep Masuk';
$pageSubtitle = 'Resep yang menunggu diproses atau diserahkan';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card"><div class="table-wrapper"><table class="dashboard-table">
    <thead><tr><th>Waktu</th><th>Pasien</th><th>Dokter</th><th>Item</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
        <tr><td><?= e(tgl_id($r['dibuat_pada'], true)) ?></td>
            <td><?= e($r['nama_lengkap']) ?><br><small><?= e($r['nomor_rm']) ?></small></td>
            <td><?= e($r['nama_dokter']) ?></td>
            <td><?= (int)$r['jml_item'] ?> obat</td>
            <td><?= badge_resep($r['status']) ?></td>
            <td><a class="btn btn-sm" href="detail.php?id=<?= (int)$r['id'] ?>">Buka</a></td></tr>
    <?php endwhile; else: ?><tr><td colspan="6">Tidak ada resep yang menunggu.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require "../../includes/layout_end.php"; ?>
