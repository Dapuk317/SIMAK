<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$perHalaman = 50;
$dari    = tanggal_valid($_GET['dari'] ?? '', '');
$sampai  = tanggal_valid($_GET['sampai'] ?? '', '');
$userId  = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT) ?: 0;
$cari    = trim($_GET['cari'] ?? '');
$halaman = max(1, (int)($_GET['hal'] ?? 1));

// Kondisi disusun dinamis, nilainya tetap lewat prepared statement
$where = [];
$tipe  = '';
$nilai = [];

if ($dari)   { $where[] = "DATE(l.created_at) >= ?"; $tipe .= 's'; $nilai[] = $dari; }
if ($sampai) { $where[] = "DATE(l.created_at) <= ?"; $tipe .= 's'; $nilai[] = $sampai; }
if ($userId) { $where[] = "l.user_id = ?";           $tipe .= 'i'; $nilai[] = $userId; }
if ($cari !== '') {
    $where[] = "(l.aktivitas LIKE ? OR l.keterangan LIKE ? OR l.nama_tabel LIKE ?)";
    $tipe .= 'sss';
    $like = '%' . $cari . '%';
    array_push($nilai, $like, $like, $like);
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total baris untuk pagination
$stmt = $conn->prepare("SELECT COUNT(*) AS n FROM log_aktivitas l $sqlWhere");
if ($nilai) $stmt->bind_param($tipe, ...$nilai);
$stmt->execute();
$total = (int)$stmt->get_result()->fetch_assoc()['n'];
$jumlahHalaman = max(1, (int)ceil($total / $perHalaman));
$halaman = min($halaman, $jumlahHalaman);
$offset  = ($halaman - 1) * $perHalaman;

$stmt = $conn->prepare("
    SELECT l.created_at, l.aktivitas, l.nama_tabel, l.data_id, l.keterangan, l.ip_address, u.username, u.role
    FROM log_aktivitas l
    LEFT JOIN users u ON u.id = l.user_id
    $sqlWhere
    ORDER BY l.id DESC
    LIMIT $perHalaman OFFSET $offset
");
if ($nilai) $stmt->bind_param($tipe, ...$nilai);
$stmt->execute();
$data = $stmt->get_result();

$daftarUser = $conn->query("SELECT id, username, role FROM users ORDER BY username");

// Query string filter untuk tautan pagination
$qs = http_build_query(array_filter(
    ['dari' => $dari, 'sampai' => $sampai, 'user_id' => $userId ?: '', 'cari' => $cari],
    fn($v) => $v !== '' && $v !== null
));

$pageTitle = 'Log Aktivitas';
$pageSubtitle = 'Jejak aktivitas penting seluruh pengguna (' . number_format($total) . ' catatan)';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div class="field"><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <div class="field"><label>Pengguna</label>
            <select name="user_id">
                <option value="">Semua</option>
                <?php while ($u = $daftarUser->fetch_assoc()): ?>
                    <option value="<?= (int)$u['id'] ?>" <?= $userId === (int)$u['id'] ? 'selected' : '' ?>>
                        <?= e($u['username']) ?> (<?= e($u['role']) ?>)
                    </option>
                <?php endwhile; ?>
            </select></div>
        <div class="field"><label>Kata kunci</label><input name="cari" value="<?= e($cari) ?>" placeholder="Aktivitas atau keterangan"></div>
        <button class="btn btn-secondary">Terapkan</button>
        <a class="btn btn-secondary" href="index.php">Reset</a>
    </form>

    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Data</th><th>Keterangan</th><th>IP</th></tr></thead>
        <tbody>
        <?php if ($data->num_rows): while ($g = $data->fetch_assoc()): ?>
            <tr>
                <td><?= e(tgl_id($g['created_at'], true)) ?></td>
                <td><?= e($g['username'] ?: '-') ?><br><small><?= e($g['role'] ?: '') ?></small></td>
                <td><?= e($g['aktivitas']) ?></td>
                <td><?= $g['nama_tabel'] ? e($g['nama_tabel']) . ($g['data_id'] ? ' #' . (int)$g['data_id'] : '') : '-' ?></td>
                <td><?= e($g['keterangan'] ?: '-') ?></td>
                <td><?= e($g['ip_address'] ?: '-') ?></td>
            </tr>
        <?php endwhile; else: ?><tr><td colspan="6">Tidak ada catatan yang cocok dengan filter.</td></tr><?php endif; ?>
        </tbody></table></div>

    <?php if ($jumlahHalaman > 1): ?>
        <p style="margin-top:14px;display:flex;gap:10px;align-items:center;font-size:13px;">
            <?php if ($halaman > 1): ?>
                <a class="btn btn-sm btn-secondary" href="?<?= e($qs . ($qs ? '&' : '') . 'hal=' . ($halaman - 1)) ?>">&laquo; Sebelumnya</a>
            <?php endif; ?>
            <span>Halaman <?= $halaman ?> dari <?= $jumlahHalaman ?></span>
            <?php if ($halaman < $jumlahHalaman): ?>
                <a class="btn btn-sm btn-secondary" href="?<?= e($qs . ($qs ? '&' : '') . 'hal=' . ($halaman + 1)) ?>">Berikutnya &raquo;</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</div>
<?php require "../../includes/layout_end.php"; ?>
