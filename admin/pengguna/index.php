<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$cari = trim($_GET['cari'] ?? '');
$role = $_GET['role'] ?? '';
$like = '%' . $cari . '%';
$roles = ['admin', 'resepsionis', 'dokter', 'apoteker', 'kasir', 'pasien'];

$sql = "SELECT id, nama_lengkap, username, role, aktif, terakhir_login FROM users WHERE (nama_lengkap LIKE ? OR username LIKE ?)";
$types = "ss"; $params = [$like, $like];
if (in_array($role, $roles, true)) { $sql .= " AND role = ?"; $types .= "s"; $params[] = $role; }
$sql .= " ORDER BY role, nama_lengkap";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Data Pengguna';
$pageSubtitle = 'Akun yang dapat masuk ke sistem';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Cari</label><input name="cari" value="<?= e($cari) ?>" placeholder="Nama atau username"></div>
        <div class="field"><label>Role</label><select name="role"><option value="">Semua</option>
            <?php foreach ($roles as $r): ?><option value="<?= e($r) ?>" <?= $role === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-secondary">Tampilkan</button>
        <a class="btn" href="tambah.php">+ Tambah Staf</a>
    </form>
    <p class="hint">Akun dokter dibuat lewat menu Data Dokter; akun pasien dibuat lewat halaman registrasi.</p>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr></thead><tbody>
        <?php if ($data->num_rows): while ($u = $data->fetch_assoc()): ?>
            <tr><td><?= e($u['nama_lengkap']) ?></td><td><?= e($u['username']) ?></td><td><?= e(ucfirst($u['role'])) ?></td>
                <td><?= $u['aktif'] ? badge('Aktif', 'selesai') : badge('Nonaktif', 'batal') ?></td>
                <td><?= $u['terakhir_login'] ? e(tgl_id($u['terakhir_login'], true)) : '-' ?></td>
                <td><a class="btn btn-sm" href="edit.php?id=<?= (int)$u['id'] ?>">Edit</a></td></tr>
        <?php endwhile; else: ?><tr><td colspan="6">Tidak ada pengguna.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
