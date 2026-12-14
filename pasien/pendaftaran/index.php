<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('pasien');

$ps = current_pasien($conn);
$pid = (int)($ps['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT p.id, p.tanggal_kunjungan, p.nomor_antrean, p.status, p.keluhan_awal, d.nama_lengkap AS dokter, d.spesialisasi
    FROM pendaftaran p JOIN dokter d ON d.id = p.dokter_id
    WHERE p.pasien_id = ? ORDER BY p.tanggal_kunjungan DESC, p.id DESC");
$stmt->bind_param("i", $pid);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Riwayat Pendaftaran';
$pageSubtitle = 'Kunjungan yang pernah didaftarkan';
require "../../includes/layout_start.php";
render_flash();
?>
<p style="margin-bottom:12px;"><a class="btn" href="../daftar/index.php">+ Daftar Kunjungan Baru</a></p>
<div class="dashboard-card"><div class="table-wrapper"><table class="dashboard-table">
    <thead><tr><th>Tanggal</th><th>Antrean</th><th>Dokter</th><th>Keluhan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
        <tr><td><?= e(tgl_id($r['tanggal_kunjungan'])) ?></td><td>#<?= (int)$r['nomor_antrean'] ?></td>
            <td><?= e($r['dokter']) ?><br><small><?= e($r['spesialisasi']) ?></small></td>
            <td><?= e($r['keluhan_awal'] ?: '-') ?></td>
            <td><?= badge(label_status_pendaftaran($r['status']), $r['status']) ?></td>
            <td><?php if ($r['status'] === 'menunggu' && $r['tanggal_kunjungan'] >= date('Y-m-d')): ?>
                <form method="POST" action="batal.php" style="display:inline;"><?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn-sm btn-danger" onclick="return confirm('Batalkan pendaftaran ini?')">Batalkan</button></form>
                <?php else: ?>-<?php endif; ?></td></tr>
    <?php endwhile; else: ?><tr><td colspan="6">Belum ada riwayat pendaftaran.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require "../../includes/layout_end.php"; ?>
