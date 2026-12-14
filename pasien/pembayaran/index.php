<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('pasien');

$ps = current_pasien($conn);
$pid = (int)($ps['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT pb.id, pb.nomor_invoice, pb.total, pb.status, pb.metode, pb.tanggal_transaksi, p.tanggal_kunjungan
    FROM pembayaran pb JOIN pendaftaran p ON p.id = pb.pendaftaran_id
    WHERE p.pasien_id = ? ORDER BY pb.id DESC");
$stmt->bind_param("i", $pid);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Riwayat Pembayaran';
$pageSubtitle = 'Tagihan dan pembayaran Anda';
require "../../includes/layout_start.php";
?>
<div class="dashboard-card"><div class="table-wrapper"><table class="dashboard-table">
    <thead><tr><th>Invoice</th><th>Kunjungan</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
        <tr><td><?= e($r['nomor_invoice']) ?></td><td><?= e(tgl_id($r['tanggal_kunjungan'])) ?></td>
            <td><?= e(rupiah($r['total'])) ?></td><td><?= badge_pembayaran($r['status']) ?></td>
            <td><a class="btn btn-sm btn-secondary" href="detail.php?id=<?= (int)$r['id'] ?>">Rincian</a></td></tr>
    <?php endwhile; else: ?><tr><td colspan="5">Belum ada tagihan.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require "../../includes/layout_end.php"; ?>
