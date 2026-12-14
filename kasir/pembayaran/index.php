<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('kasir');

$cari = trim($_GET['cari'] ?? '');
$like = '%' . $cari . '%';

$stmt = $conn->prepare("
    SELECT pb.id, pb.nomor_invoice, pb.total, pb.tanggal_transaksi, ps.nama_lengkap, ps.nomor_rm,
           (SELECT COUNT(*) FROM resep r JOIN rekam_medis rm ON rm.id = r.rekam_medis_id
             WHERE rm.pendaftaran_id = pb.pendaftaran_id AND r.status IN ('dibuat','diproses')) AS resep_tertunda
    FROM pembayaran pb
    JOIN pendaftaran p ON p.id = pb.pendaftaran_id
    JOIN pasien ps ON ps.id = p.pasien_id
    WHERE pb.status = 'belum_bayar' AND (ps.nama_lengkap LIKE ? OR ps.nomor_rm LIKE ? OR pb.nomor_invoice LIKE ?)
    ORDER BY pb.id ASC
");
$stmt->bind_param("sss", $like, $like, $like);
$stmt->execute();
$data = $stmt->get_result();

$pageTitle = 'Daftar Pembayaran';
$pageSubtitle = 'Tagihan yang belum dibayar';
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Cari</label><input name="cari" value="<?= e($cari) ?>" placeholder="Nama, No. RM, atau invoice"></div>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Invoice</th><th>Pasien</th><th>Total</th><th>Keterangan</th><th>Aksi</th></tr></thead><tbody>
        <?php if ($data->num_rows): while ($r = $data->fetch_assoc()): ?>
            <tr><td><?= e($r['nomor_invoice']) ?><br><small><?= e(tgl_id($r['tanggal_transaksi'], true)) ?></small></td>
                <td><?= e($r['nama_lengkap']) ?><br><small><?= e($r['nomor_rm']) ?></small></td>
                <td><?= e(rupiah($r['total'])) ?></td>
                <td><?= $r['resep_tertunda'] ? badge('Menunggu obat', 'dipanggil') : badge('Siap dibayar', 'selesai') ?></td>
                <td><a class="btn btn-sm" href="detail.php?id=<?= (int)$r['id'] ?>">Proses</a></td></tr>
        <?php endwhile; else: ?><tr><td colspan="5">Tidak ada tagihan terbuka.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
