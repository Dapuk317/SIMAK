<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('apoteker');

$dari   = tanggal_valid($_GET['dari'] ?? '', date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? '', date('Y-m-d'));

$stmt = $conn->prepare("
    SELECT r.id, r.status, r.dibuat_pada, ps.nama_lengkap, ps.nomor_rm, d.nama_lengkap AS nama_dokter,
           (SELECT GROUP_CONCAT(o.nama_obat SEPARATOR ', ') FROM detail_resep dr JOIN obat o ON o.id=dr.obat_id WHERE dr.resep_id=r.id) AS obat
    FROM resep r
    JOIN rekam_medis rm ON rm.id = r.rekam_medis_id
    JOIN pendaftaran p ON p.id = rm.pendaftaran_id
    JOIN pasien ps ON ps.id = p.pasien_id
    JOIN dokter d ON d.id = r.dokter_id
    WHERE r.status IN ('diserahkan','dibatalkan') AND DATE(r.dibuat_pada) BETWEEN ? AND ?
    ORDER BY r.id DESC
");
$stmt->bind_param("ss", $dari, $sampai);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Penyerahan Obat';
$pageSubtitle = 'Riwayat resep yang sudah diserahkan atau dibatalkan';
require "../../includes/layout_start.php";
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div class="field"><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <button class="btn btn-secondary">Tampilkan</button>
    </form>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Tanggal</th><th>Pasien</th><th>Dokter</th><th>Obat</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
            <tr><td><?= e(tgl_id($r['dibuat_pada'], true)) ?></td>
                <td><?= e($r['nama_lengkap']) ?><br><small><?= e($r['nomor_rm']) ?></small></td>
                <td><?= e($r['nama_dokter']) ?></td><td><?= e(potong($r['obat'], 60)) ?></td>
                <td><?= badge_resep($r['status']) ?></td>
                <td><a class="btn btn-sm btn-secondary" href="../resep/detail.php?id=<?= (int)$r['id'] ?>">Lihat</a></td></tr>
        <?php endwhile; else: ?><tr><td colspan="6">Tidak ada data pada rentang ini.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
