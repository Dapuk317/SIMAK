<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$data = $conn->query("
    SELECT j.*, d.nama_lengkap, d.spesialisasi FROM jadwal_dokter j JOIN dokter d ON d.id = j.dokter_id
    ORDER BY d.nama_lengkap, j.hari, j.jam_mulai");

$pageTitle = 'Jadwal Dokter';
$pageSubtitle = 'Hari, jam praktik, dan kuota pasien';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <p style="margin-bottom:12px;"><a class="btn" href="tambah.php">+ Tambah Jadwal</a></p>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Dokter</th><th>Hari</th><th>Jam</th><th>Kuota</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        <?php if ($data->num_rows): while ($j = $data->fetch_assoc()): ?>
            <tr><td><?= e($j['nama_lengkap']) ?><br><small><?= e($j['spesialisasi']) ?></small></td>
                <td><?= e(NAMA_HARI[(int)$j['hari']] ?? '-') ?></td>
                <td><?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?></td>
                <td><?= (int)$j['kuota_pasien'] ?></td>
                <td><?= $j['aktif'] ? badge('Aktif', 'selesai') : badge('Nonaktif', 'batal') ?></td>
                <td><a class="btn btn-sm" href="edit.php?id=<?= (int)$j['id'] ?>">Edit</a></td></tr>
        <?php endwhile; else: ?><tr><td colspan="6">Belum ada jadwal.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
