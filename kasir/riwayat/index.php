<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('kasir');

$dari   = tanggal_valid($_GET['dari'] ?? '', date('Y-m-d'));
$sampai = tanggal_valid($_GET['sampai'] ?? '', date('Y-m-d'));
$status = in_array($_GET['status'] ?? '', ['lunas', 'dibatalkan'], true) ? $_GET['status'] : 'lunas';

$stmt = $conn->prepare("
    SELECT pb.id, pb.nomor_invoice, pb.total, pb.metode, pb.status, pb.tanggal_bayar, pb.tanggal_transaksi,
           ps.nama_lengkap, ps.nomor_rm, k.nama_lengkap AS kasir
    FROM pembayaran pb
    JOIN pendaftaran p ON p.id = pb.pendaftaran_id
    JOIN pasien ps ON ps.id = p.pasien_id
    LEFT JOIN users k ON k.id = pb.kasir_id
    WHERE pb.status = ? AND DATE(COALESCE(pb.tanggal_bayar, pb.tanggal_transaksi)) BETWEEN ? AND ?
    ORDER BY COALESCE(pb.tanggal_bayar, pb.tanggal_transaksi) DESC
");
$stmt->bind_param("sss", $status, $dari, $sampai);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$jumlah = array_sum(array_column($rows, 'total'));

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="transaksi_' . $dari . '_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Invoice', 'Tanggal', 'No RM', 'Pasien', 'Metode', 'Status', 'Total', 'Kasir']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['nomor_invoice'], $r['tanggal_bayar'] ?: $r['tanggal_transaksi'], $r['nomor_rm'],
                       $r['nama_lengkap'], $r['metode'], $r['status'], $r['total'], $r['kasir']]);
    }
    exit;
}

$pageTitle = 'Riwayat Transaksi';
$pageSubtitle = 'Transaksi pembayaran per periode';
require "../../includes/layout_start.php";
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div class="field"><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <div class="field"><label>Status</label><select name="status">
            <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
            <option value="dibatalkan" <?= $status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option></select></div>
        <button class="btn btn-secondary">Tampilkan</button>
        <a class="btn" href="?dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>&status=<?= e($status) ?>&export=csv">Unduh CSV</a>
    </form>
    <p style="margin:6px 0;font-size:13px;"><?= count($rows) ?> transaksi &middot; Total: <strong><?= e(rupiah($jumlah)) ?></strong></p>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Invoice</th><th>Tanggal</th><th>Pasien</th><th>Metode</th><th>Total</th><th>Kasir</th><th>Aksi</th></tr></thead><tbody>
        <?php if ($rows): foreach ($rows as $r): ?>
            <tr><td><?= e($r['nomor_invoice']) ?></td>
                <td><?= e(tgl_id($r['tanggal_bayar'] ?: $r['tanggal_transaksi'], true)) ?></td>
                <td><?= e($r['nama_lengkap']) ?><br><small><?= e($r['nomor_rm']) ?></small></td>
                <td><?= e(ucfirst((string)$r['metode']) ?: '-') ?></td>
                <td><?= e(rupiah($r['total'])) ?></td><td><?= e($r['kasir'] ?: '-') ?></td>
                <td><a class="btn btn-sm btn-secondary" href="../pembayaran/struk.php?id=<?= (int)$r['id'] ?>">Struk</a></td></tr>
        <?php endforeach; else: ?><tr><td colspan="7">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
