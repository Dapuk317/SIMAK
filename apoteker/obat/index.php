<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/auth.php";

require_role_any($allowedRoles ?? ['apoteker']);

$cari   = trim($_GET['cari'] ?? '');
$filter = $_GET['filter'] ?? '';
$like   = '%' . $cari . '%';

$sql = "SELECT * FROM obat WHERE (nama_obat LIKE ? OR kode_obat LIKE ?)";
if ($filter === 'menipis')      $sql .= " AND aktif = 1 AND stok <= stok_minimum";
elseif ($filter === 'kedaluwarsa') $sql .= " AND tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa < CURDATE()";
elseif ($filter === 'nonaktif') $sql .= " AND aktif = 0";
$sql .= " ORDER BY nama_obat ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $like, $like);
$stmt->execute();
$data = $stmt->get_result();

$fmt = fn($x) => rtrim(rtrim(number_format((float)$x, 2, ',', '.'), '0'), ',');

$pageTitle = 'Data Obat';
$pageSubtitle = 'Master obat dan stok';
require __DIR__ . "/../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Cari</label><input name="cari" value="<?= e($cari) ?>" placeholder="Nama atau kode obat"></div>
        <div class="field"><label>Filter</label>
            <select name="filter">
                <option value="">Semua</option>
                <option value="menipis" <?= $filter === 'menipis' ? 'selected' : '' ?>>Stok menipis</option>
                <option value="kedaluwarsa" <?= $filter === 'kedaluwarsa' ? 'selected' : '' ?>>Kedaluwarsa</option>
                <option value="nonaktif" <?= $filter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select></div>
        <button class="btn btn-secondary">Tampilkan</button>
        <a class="btn" href="tambah.php">+ Tambah Obat</a>
    </form>

    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Kode</th><th>Nama Obat</th><th>Sediaan</th><th>Harga</th><th>Stok</th><th>Kedaluwarsa</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if ($data->num_rows): while ($o = $data->fetch_assoc()):
            $menipis = (float)$o['stok'] <= (float)$o['stok_minimum'];
            $exp = $o['tanggal_kedaluwarsa'] && $o['tanggal_kedaluwarsa'] < date('Y-m-d'); ?>
            <tr>
                <td><?= e($o['kode_obat']) ?></td>
                <td><?= e($o['nama_obat']) ?></td>
                <td><?= e($o['bentuk_sediaan'] ?: '-') ?></td>
                <td><?= e(rupiah($o['harga_jual'])) ?></td>
                <td><?= e($fmt($o['stok'])) ?> <?= e($o['satuan']) ?>
                    <?= $menipis ? badge('Menipis', 'batal') : '' ?></td>
                <td><?= $o['tanggal_kedaluwarsa'] ? e(tgl_id($o['tanggal_kedaluwarsa'])) . ($exp ? ' ' . badge('Lewat', 'batal') : '') : '-' ?></td>
                <td><?= $o['aktif'] ? badge('Aktif', 'selesai') : badge('Nonaktif', 'batal') ?></td>
                <td><a class="btn btn-sm" href="edit.php?id=<?= (int)$o['id'] ?>">Edit</a></td>
            </tr>
        <?php endwhile; else: ?><tr><td colspan="8">Tidak ada data obat.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require __DIR__ . "/../../includes/layout_end.php"; ?>
