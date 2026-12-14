<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$data = $conn->query("SELECT * FROM layanan ORDER BY aktif DESC, nama_layanan");

$pageTitle = 'Data Layanan';
$pageSubtitle = 'Daftar layanan dan tarif yang dapat ditagihkan';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <p style="margin-bottom:12px;"><a class="btn" href="tambah.php">+ Tambah Layanan</a></p>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Kode</th><th>Nama Layanan</th><th>Tarif</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
        <?php if ($data->num_rows): while ($l = $data->fetch_assoc()): ?>
            <tr><td><?= e($l['kode_layanan']) ?></td>
                <td><?= e($l['nama_layanan']) ?><br><small><?= e($l['deskripsi'] ?: '') ?></small></td>
                <td><?= e(rupiah($l['tarif'])) ?></td>
                <td><?= $l['aktif'] ? badge('Aktif', 'selesai') : badge('Nonaktif', 'batal') ?></td>
                <td><a class="btn btn-sm" href="edit.php?id=<?= (int)$l['id'] ?>">Edit</a></td></tr>
        <?php endwhile; else: ?><tr><td colspan="5">Belum ada layanan.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
