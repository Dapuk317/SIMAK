<?php
/**
 * Tampilan struk/invoice. Pemanggil wajib memeriksa hak akses lebih dulu.
 * Mengembalikan false bila pembayaran tidak ditemukan.
 */
function render_invoice(mysqli $conn, int $pbId): bool {
    $s = $conn->prepare("
        SELECT pb.*, p.tanggal_kunjungan, p.nomor_antrean, ps.nama_lengkap AS nama_pasien, ps.nomor_rm,
               d.nama_lengkap AS nama_dokter, k.nama_lengkap AS nama_kasir
        FROM pembayaran pb
        JOIN pendaftaran p ON p.id = pb.pendaftaran_id
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN dokter d ON d.id = p.dokter_id
        LEFT JOIN users k ON k.id = pb.kasir_id
        WHERE pb.id = ?");
    $s->bind_param("i", $pbId);
    $s->execute();
    $pb = $s->get_result()->fetch_assoc();
    if (!$pb) return false;

    $i = $conn->prepare("SELECT * FROM detail_pembayaran WHERE pembayaran_id = ? ORDER BY jenis_item, id");
    $i->bind_param("i", $pbId);
    $i->execute();
    $items = $i->get_result();
    $fmt = fn($x) => rtrim(rtrim(number_format((float)$x, 2, ',', '.'), '0'), ',');
    ?>
    <div class="dashboard-card invoice">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <div><h3>SIMAK - Manajemen Klinik</h3><small>Invoice <?= e($pb['nomor_invoice']) ?></small></div>
            <div><?= badge_pembayaran($pb['status']) ?></div>
        </div>
        <p style="font-size:13px;line-height:1.8;margin:12px 0;">
            Pasien: <strong><?= e($pb['nama_pasien']) ?></strong> (<?= e($pb['nomor_rm']) ?>)<br>
            Dokter: <?= e($pb['nama_dokter']) ?><br>
            Kunjungan: <?= e(tgl_id($pb['tanggal_kunjungan'])) ?> &middot; Antrean #<?= (int)$pb['nomor_antrean'] ?><br>
            Dibuat: <?= e(tgl_id($pb['tanggal_transaksi'], true)) ?>
            <?php if ($pb['status'] === 'lunas'): ?><br>
                Dibayar: <?= e(tgl_id($pb['tanggal_bayar'], true)) ?> (<?= e(ucfirst((string)$pb['metode'])) ?>)
                <?= $pb['nama_kasir'] ? ' &middot; Kasir: ' . e($pb['nama_kasir']) : '' ?>
            <?php endif; ?>
        </p>
        <div class="table-wrapper"><table class="dashboard-table">
            <thead><tr><th>Item</th><th>Jenis</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead><tbody>
            <?php if ($items->num_rows): while ($it = $items->fetch_assoc()): ?>
                <tr><td><?= e($it['nama_item']) ?></td><td><?= e(ucfirst($it['jenis_item'])) ?></td>
                    <td><?= e($fmt($it['jumlah'])) ?></td><td><?= e(rupiah($it['harga_satuan'])) ?></td>
                    <td><?= e(rupiah($it['subtotal'])) ?></td></tr>
            <?php endwhile; else: ?><tr><td colspan="5">Belum ada item tagihan.</td></tr><?php endif; ?>
            <tr><td colspan="4" style="text-align:right;"><strong>Total</strong></td>
                <td><strong><?= e(rupiah($pb['total'])) ?></strong></td></tr>
            </tbody></table></div>
    </div>
    <?php
    return true;
}
