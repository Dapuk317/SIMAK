<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$data = $conn->query("
    SELECT d.*, u.username,
           (SELECT COUNT(*) FROM jadwal_dokter j WHERE j.dokter_id = d.id AND j.aktif = 1) AS jml_jadwal
    FROM dokter d JOIN users u ON u.id = d.user_id ORDER BY d.aktif DESC, d.nama_lengkap");

$pageTitle = 'Data Dokter';
$pageSubtitle = 'Profil dokter dan akun login';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <p style="margin-bottom:12px;"><a class="btn" href="tambah.php">+ Tambah Dokter</a></p>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Nama</th><th>Username</th><th>Spesialisasi</th><th>No. SIP</th><th>Telepon</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        <?php if ($data->num_rows): while ($d = $data->fetch_assoc()): ?>
            <tr><td><?= e($d['nama_lengkap']) ?></td><td><?= e($d['username']) ?></td><td><?= e($d['spesialisasi']) ?></td>
                <td><?= e($d['nomor_sip'] ?: '-') ?></td><td><?= e($d['nomor_telepon'] ?: '-') ?></td>
                <td><?= (int)$d['jml_jadwal'] ?> hari</td>
                <td><?= $d['aktif'] ? badge('Aktif', 'selesai') : badge('Nonaktif', 'batal') ?></td>
                <td><a class="btn btn-sm" href="edit.php?id=<?= (int)$d['id'] ?>">Edit</a></td></tr>
        <?php endwhile; else: ?><tr><td colspan="8">Belum ada dokter.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
