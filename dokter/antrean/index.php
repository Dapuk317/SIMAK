<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('dokter');

$dokterId = current_dokter_id($conn);
$tanggal  = tanggal_valid($_GET['tanggal'] ?? '', date('Y-m-d'));

$antrean = null;
if ($dokterId) {
    $stmt = $conn->prepare("
        SELECT p.id, p.nomor_antrean, p.status, p.keluhan_awal,
               ps.nama_lengkap, ps.nomor_rm, rm.id AS rm_id
        FROM pendaftaran p
        JOIN pasien ps ON ps.id = p.pasien_id
        LEFT JOIN rekam_medis rm ON rm.pendaftaran_id = p.id
        WHERE p.dokter_id = ? AND p.tanggal_kunjungan = ?
        ORDER BY p.nomor_antrean ASC
    ");
    $stmt->bind_param("is", $dokterId, $tanggal);
    $stmt->execute();
    $antrean = $stmt->get_result();
}

$pageTitle    = 'Antrean Pasien';
$pageSubtitle = 'Pasien yang terdaftar pada Anda';
require "../../includes/layout_start.php";
render_flash();
?>

<?php if (!$dokterId): ?>
    <div class="alert alert-error">Profil dokter untuk akun ini belum dibuat. Hubungi admin.</div>
<?php else: ?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label for="tanggal">Tanggal</label>
            <input type="date" name="tanggal" id="tanggal" value="<?= e($tanggal) ?>"></div>
        <button class="btn btn-secondary" type="submit">Tampilkan</button>
    </form>

    <div class="table-wrapper">
    <table class="dashboard-table">
        <thead><tr><th>Antrean</th><th>Pasien</th><th>Keluhan Awal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if ($antrean && $antrean->num_rows): while ($r = $antrean->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?= (int)$r['nomor_antrean'] ?></strong></td>
                <td><?= e($r['nama_lengkap']) ?><br><small><?= e($r['nomor_rm']) ?></small></td>
                <td><?= e($r['keluhan_awal'] ?: '-') ?></td>
                <td><?= badge(label_status_pendaftaran($r['status']), $r['status']) ?></td>
                <td style="white-space:nowrap;">
                <?php if (in_array($r['status'], ['menunggu', 'dipanggil'], true)): ?>
                    <?php if ($r['status'] === 'menunggu'): ?>
                        <form action="aksi.php" method="POST" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                            <button class="btn btn-sm btn-secondary" name="aksi" value="panggil">Panggil</button>
                        </form>
                    <?php endif; ?>
                    <a class="btn btn-sm" href="../periksa/index.php?id=<?= (int)$r['id'] ?>">Periksa</a>
                    <form action="aksi.php" method="POST" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                        <button class="btn btn-sm btn-danger" name="aksi" value="tidak_hadir"
                                onclick="return confirm('Tandai pasien tidak hadir?')">Tidak hadir</button>
                    </form>
                <?php elseif ($r['status'] === 'diperiksa'): ?>
                    <a class="btn btn-sm" href="../periksa/index.php?id=<?= (int)$r['id'] ?>">Lanjutkan</a>
                <?php elseif ($r['status'] === 'selesai' && $r['rm_id']): ?>
                    <a class="btn btn-sm btn-secondary" href="../rekam_medis/lihat.php?id=<?= (int)$r['rm_id'] ?>">Lihat</a>
                <?php else: ?>-<?php endif; ?>
                </td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="5">Tidak ada antrean pada tanggal ini.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<?php require "../../includes/layout_end.php"; ?>
