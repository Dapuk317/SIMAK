<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('dokter');

$dokterId = current_dokter_id($conn);
$cari = trim($_GET['cari'] ?? '');
$like = '%' . $cari . '%';

// Surat hanya dibuat dari rekam medis yang sudah final
$stmt = $conn->prepare("
    SELECT rm.id AS rm_id, p.tanggal_kunjungan, ps.nama_lengkap, ps.nomor_rm,
           ss.id AS surat_id, ss.nomor_surat, ss.lama_hari
    FROM rekam_medis rm
    JOIN pendaftaran p ON p.id = rm.pendaftaran_id
    JOIN pasien ps ON ps.id = p.pasien_id
    LEFT JOIN surat_sakit ss ON ss.rekam_medis_id = rm.id
    WHERE rm.dokter_id = ? AND rm.status = 'final' AND (ps.nama_lengkap LIKE ? OR ps.nomor_rm LIKE ?)
    ORDER BY p.tanggal_kunjungan DESC, rm.id DESC
    LIMIT 200
");
if (!$stmt) {
    exit("Tabel surat sakit belum ada. Impor database/surat_sakit.sql terlebih dahulu.");
}
$stmt->bind_param("iss", $dokterId, $like, $like);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Surat Sakit';
$pageSubtitle = 'Surat keterangan sakit dari rekam medis yang sudah final';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Cari pasien</label><input name="cari" value="<?= e($cari) ?>" placeholder="Nama atau No. RM"></div>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Tanggal</th><th>Pasien</th><th>Surat</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
            <tr>
                <td><?= e(tgl_id($r['tanggal_kunjungan'])) ?></td>
                <td><?= e($r['nama_lengkap']) ?><br><small><?= e($r['nomor_rm']) ?></small></td>
                <td><?= $r['surat_id'] ? e($r['nomor_surat']) . ' (' . (int)$r['lama_hari'] . ' hari)' : '<small>Belum dibuat</small>' ?></td>
                <td>
                    <a class="btn btn-sm" href="form.php?rm=<?= (int)$r['rm_id'] ?>"><?= $r['surat_id'] ? 'Ubah' : 'Buat Surat' ?></a>
                    <?php if ($r['surat_id']): ?>
                        <a class="btn btn-sm btn-secondary" href="cetak.php?id=<?= (int)$r['surat_id'] ?>">Cetak</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; else: ?><tr><td colspan="4">Belum ada rekam medis final.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
