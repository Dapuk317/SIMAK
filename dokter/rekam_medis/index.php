<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('dokter');

$dokterId = current_dokter_id($conn);
$cari = trim($_GET['cari'] ?? '');
$like = '%' . $cari . '%';

$stmt = $conn->prepare("
    SELECT rm.id, rm.status, rm.diperiksa_pada, p.tanggal_kunjungan,
           ps.nama_lengkap, ps.nomor_rm,
           (SELECT CONCAT(c.kode, ' - ', c.deskripsi) FROM detail_diagnosis dd
              JOIN icd10_codes c ON c.id = dd.icd10_code_id
              WHERE dd.rekam_medis_id = rm.id ORDER BY dd.diagnosis_utama DESC, dd.urutan LIMIT 1) AS diagnosis
    FROM rekam_medis rm
    JOIN pendaftaran p ON p.id = rm.pendaftaran_id
    JOIN pasien ps ON ps.id = p.pasien_id
    WHERE rm.dokter_id = ? AND (ps.nama_lengkap LIKE ? OR ps.nomor_rm LIKE ?)
    ORDER BY p.tanggal_kunjungan DESC, rm.id DESC
    LIMIT 200
");
$stmt->bind_param("iss", $dokterId, $like, $like);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Rekam Medis';
$pageSubtitle = 'Riwayat pemeriksaan yang Anda tangani';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Cari pasien</label><input name="cari" value="<?= e($cari) ?>" placeholder="Nama atau No. RM"></div>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Tanggal</th><th>Pasien</th><th>Diagnosis Utama</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
            <tr>
                <td><?= e(tgl_id($r['tanggal_kunjungan'])) ?></td>
                <td><?= e($r['nama_lengkap']) ?><br><small><?= e($r['nomor_rm']) ?></small></td>
                <td><?= e($r['diagnosis'] ?: '-') ?></td>
                <td><?= $r['status'] === 'final' ? badge('Final', 'selesai') : badge('Draft', 'menunggu') ?></td>
                <td><a class="btn btn-sm btn-secondary" href="lihat.php?id=<?= (int)$r['id'] ?>">Lihat</a></td>
            </tr>
        <?php endwhile; else: ?><tr><td colspan="5">Belum ada rekam medis.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
