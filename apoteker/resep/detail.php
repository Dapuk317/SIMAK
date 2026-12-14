<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('apoteker');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

function muat_resep(mysqli $conn, int $id) {
    $s = $conn->prepare("
        SELECT r.*, rm.status AS rm_status, rm.pendaftaran_id, ps.nama_lengkap, ps.nomor_rm,
               d.nama_lengkap AS nama_dokter
        FROM resep r
        JOIN rekam_medis rm ON rm.id = r.rekam_medis_id
        JOIN pendaftaran p ON p.id = rm.pendaftaran_id
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN dokter d ON d.id = r.dokter_id
        WHERE r.id = ? AND rm.status = 'final'");
    $s->bind_param("i", $id);
    $s->execute();
    return $s->get_result()->fetch_assoc();
}

$resep = $id ? muat_resep($conn, $id) : null;
if (!$resep) { http_response_code(404); exit("Resep tidak ditemukan."); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'proses') {
            $u = $conn->prepare("UPDATE resep SET status='diproses' WHERE id=? AND status='dibuat'");
            $u->bind_param("i", $id); $u->execute();
            if ($u->affected_rows < 1) throw new RuntimeException('Status resep tidak dapat diubah.');
            log_aktivitas($conn, 'Proses resep', 'resep', $id);
            flash_set('success', 'Resep sedang diproses.');

        } elseif ($aksi === 'batal') {
            $u = $conn->prepare("UPDATE resep SET status='dibatalkan' WHERE id=? AND status IN ('dibuat','diproses')");
            $u->bind_param("i", $id); $u->execute();
            if ($u->affected_rows < 1) throw new RuntimeException('Resep tidak dapat dibatalkan.');
            log_aktivitas($conn, 'Batalkan resep', 'resep', $id);
            flash_set('success', 'Resep dibatalkan.');
            header("Location: index.php"); exit;

        } elseif ($aksi === 'serahkan') {
            $conn->begin_transaction();

            $k = $conn->prepare("SELECT status FROM resep WHERE id=? FOR UPDATE");
            $k->bind_param("i", $id); $k->execute();
            $st = $k->get_result()->fetch_assoc()['status'] ?? '';
            if (!in_array($st, ['dibuat', 'diproses'], true)) throw new RuntimeException('Resep sudah diserahkan atau dibatalkan.');

            $pb = $conn->prepare("SELECT id, status FROM pembayaran WHERE pendaftaran_id=? FOR UPDATE");
            $pb->bind_param("i", $resep['pendaftaran_id']); $pb->execute();
            $bayar = $pb->get_result()->fetch_assoc();
            if (!$bayar) throw new RuntimeException('Tagihan pasien belum tersedia.');
            if ($bayar['status'] !== 'belum_bayar') throw new RuntimeException('Tagihan sudah ' . str_replace('_', ' ', $bayar['status']) . '; obat tidak dapat ditambahkan ke tagihan.');
            $pbId = (int)$bayar['id'];

            $it = $conn->prepare("SELECT dr.obat_id, dr.jumlah, dr.harga_satuan, o.nama_obat, o.tanggal_kedaluwarsa
                                  FROM detail_resep dr JOIN obat o ON o.id = dr.obat_id WHERE dr.resep_id=?");
            $it->bind_param("i", $id); $it->execute();
            $items = $it->get_result()->fetch_all(MYSQLI_ASSOC);
            if (!$items) throw new RuntimeException('Resep tidak memiliki obat.');

            $kurang = $conn->prepare("UPDATE obat SET stok = stok - ? WHERE id = ? AND stok >= ?");
            $tagih  = $conn->prepare("INSERT INTO detail_pembayaran (pembayaran_id, jenis_item, obat_id, nama_item, jumlah, harga_satuan, subtotal)
                                      VALUES (?, 'obat', ?, ?, ?, ?, ?)");
            foreach ($items as $i) {
                if ($i['tanggal_kedaluwarsa'] && $i['tanggal_kedaluwarsa'] < date('Y-m-d')) {
                    throw new RuntimeException('Obat "' . $i['nama_obat'] . '" sudah kedaluwarsa.');
                }
                $jml = (float)$i['jumlah']; $oid = (int)$i['obat_id'];
                $kurang->bind_param("did", $jml, $oid, $jml);
                $kurang->execute();
                if ($kurang->affected_rows < 1) throw new RuntimeException('Stok "' . $i['nama_obat'] . '" tidak mencukupi.');

                $harga = (float)$i['harga_satuan']; $sub = round($jml * $harga, 2);
                $tagih->bind_param("iisddd", $pbId, $oid, $i['nama_obat'], $jml, $harga, $sub);
                $tagih->execute();
            }

            $t = $conn->prepare("UPDATE pembayaran SET total = (SELECT COALESCE(SUM(subtotal),0) FROM detail_pembayaran WHERE pembayaran_id=?) WHERE id=?");
            $t->bind_param("ii", $pbId, $pbId); $t->execute();

            $u = $conn->prepare("UPDATE resep SET status='diserahkan' WHERE id=?");
            $u->bind_param("i", $id); $u->execute();

            $conn->commit();
            log_aktivitas($conn, 'Serahkan obat', 'resep', $id, count($items) . ' item');
            flash_set('success', 'Obat diserahkan, stok dikurangi, dan tagihan diperbarui.');
            header("Location: index.php"); exit;
        }
    } catch (Throwable $ex) {
        @$conn->rollback();
        if ($ex instanceof RuntimeException) flash_set('error', $ex->getMessage());
        else { error_log('Resep gagal: ' . $ex->getMessage()); flash_set('error', 'Terjadi kesalahan pada server.'); }
    }
    header("Location: detail.php?id=" . $id); exit;
}

$it = $conn->prepare("SELECT dr.*, o.nama_obat, o.satuan, o.stok, o.tanggal_kedaluwarsa FROM detail_resep dr
                      JOIN obat o ON o.id = dr.obat_id WHERE dr.resep_id=?");
$it->bind_param("i", $id); $it->execute();
$items = $it->get_result()->fetch_all(MYSQLI_ASSOC);
$fmt = fn($x) => rtrim(rtrim(number_format((float)$x, 2, ',', '.'), '0'), ',');
$aktif = in_array($resep['status'], ['dibuat', 'diproses'], true);
$total = 0; foreach ($items as $i) $total += $i['jumlah'] * $i['harga_satuan'];

$pageTitle = 'Detail Resep';
$pageSubtitle = $resep['nama_lengkap'] . ' - ' . $resep['nomor_rm'];
require "../../includes/layout_start.php";
render_flash();
?>
<div class="dashboard-card">
    <h3>Resep dari <?= e($resep['nama_dokter']) ?> <?= badge_resep($resep['status']) ?></h3>
    <?php if ($resep['catatan']): ?><p style="font-size:13px;margin-top:8px;">Catatan dokter: <?= e($resep['catatan']) ?></p><?php endif; ?>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Obat</th><th>Jumlah</th><th>Aturan Pakai</th><th>Stok Tersedia</th><th>Harga</th><th>Subtotal</th></tr></thead><tbody>
        <?php foreach ($items as $i):
            $kurang = (float)$i['stok'] < (float)$i['jumlah'];
            $exp = $i['tanggal_kedaluwarsa'] && $i['tanggal_kedaluwarsa'] < date('Y-m-d'); ?>
            <tr><td><?= e($i['nama_obat']) ?> <?= $exp ? badge('Kedaluwarsa', 'batal') : '' ?></td>
                <td><?= e($fmt($i['jumlah'])) ?> <?= e($i['satuan']) ?></td>
                <td><?= e($i['aturan_pakai']) ?></td>
                <td><?= e($fmt($i['stok'])) ?> <?= $kurang && $aktif ? badge('Kurang', 'batal') : '' ?></td>
                <td><?= e(rupiah($i['harga_satuan'])) ?></td>
                <td><?= e(rupiah($i['jumlah'] * $i['harga_satuan'])) ?></td></tr>
        <?php endforeach; ?>
        <tr><td colspan="5" style="text-align:right;"><strong>Total obat</strong></td><td><strong><?= e(rupiah($total)) ?></strong></td></tr>
        </tbody></table></div>

    <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;">
    <?php if ($aktif): ?>
        <?php if ($resep['status'] === 'dibuat'): ?>
        <form method="POST"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn btn-secondary" name="aksi" value="proses">Mulai Proses</button></form>
        <?php endif; ?>
        <form method="POST" onsubmit="return confirm('Serahkan obat? Stok akan dikurangi dan tagihan diperbarui.')"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>"><button class="btn" name="aksi" value="serahkan">Serahkan Obat</button></form>
        <form method="POST" onsubmit="return confirm('Batalkan resep ini?')"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-danger" name="aksi" value="batal">Batalkan Resep</button></form>
    <?php endif; ?>
        <a class="btn btn-secondary" href="index.php">Kembali</a>
    </div>
</div>
<?php require "../../includes/layout_end.php"; ?>
