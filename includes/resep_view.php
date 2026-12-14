<?php
/**
 * Dokumen resep obat untuk dicetak. Pemanggil wajib memeriksa hak akses lebih dulu.
 * $rmId = id rekam medis. Mengembalikan false bila rekam medis atau resepnya tidak ada.
 */
function render_resep_cetak(mysqli $conn, int $rmId): bool {
    $s = $conn->prepare("
        SELECT r.id AS resep_id, r.status, r.catatan, r.dibuat_pada,
               p.tanggal_kunjungan, ps.nama_lengkap AS nama_pasien, ps.nomor_rm, ps.tanggal_lahir,
               d.nama_lengkap AS nama_dokter, d.nomor_sip
        FROM resep r
        JOIN rekam_medis rm ON rm.id = r.rekam_medis_id
        JOIN pendaftaran p ON p.id = rm.pendaftaran_id
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN dokter d ON d.id = r.dokter_id
        WHERE rm.id = ?");
    $s->bind_param("i", $rmId);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    if (!$r) return false;

    $i = $conn->prepare("
        SELECT o.nama_obat, o.satuan, dr.jumlah, dr.aturan_pakai
        FROM detail_resep dr JOIN obat o ON o.id = dr.obat_id
        WHERE dr.resep_id = ? ORDER BY dr.id");
    $i->bind_param("i", $r['resep_id']);
    $i->execute();
    $item = $i->get_result();
    $fmt  = fn($x) => rtrim(rtrim(number_format((float)$x, 2, ',', '.'), '0'), ',');
    $umur = $r['tanggal_lahir'] ? (new DateTime($r['tanggal_lahir']))->diff(new DateTime())->y . ' tahun' : '-';
    ?>
    <div class="dashboard-card resep-cetak">
        <div style="text-align:center;border-bottom:2px solid #17365d;padding-bottom:10px;margin-bottom:14px;">
            <h3>KLINIK SIMAK</h3><small>Resep Obat</small>
        </div>
        <p style="font-size:13px;line-height:1.8;margin-bottom:12px;">
            Tanggal: <?= e(tgl_id($r['tanggal_kunjungan'])) ?><br>
            Pasien: <strong><?= e($r['nama_pasien']) ?></strong> (<?= e($r['nomor_rm']) ?>) &middot; <?= e($umur) ?><br>
            Dokter: <?= e($r['nama_dokter']) ?><?= $r['nomor_sip'] ? ' &middot; SIP ' . e($r['nomor_sip']) : '' ?>
        </p>
        <div class="table-wrapper"><table class="dashboard-table">
            <thead><tr><th>No</th><th>Obat</th><th>Jumlah</th><th>Aturan Pakai</th></tr></thead><tbody>
            <?php $no = 1; if ($item->num_rows): while ($o = $item->fetch_assoc()): ?>
                <tr><td><?= $no++ ?></td><td><?= e($o['nama_obat']) ?></td>
                    <td><?= e($fmt($o['jumlah'])) ?> <?= e($o['satuan']) ?></td><td><?= e($o['aturan_pakai']) ?></td></tr>
            <?php endwhile; else: ?><tr><td colspan="4">Resep tidak berisi obat.</td></tr><?php endif; ?>
            </tbody></table></div>
        <?php if (!empty($r['catatan'])): ?><p style="font-size:13px;margin-top:8px;">Catatan: <?= e($r['catatan']) ?></p><?php endif; ?>
        <div style="width:220px;margin:34px 0 0 auto;text-align:center;font-size:13px;">
            Dokter,<div style="margin:56px 0 2px;font-weight:bold;text-decoration:underline;"><?= e($r['nama_dokter']) ?></div>
        </div>
    </div>
    <?php
    return true;
}
