<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/invoice_view.php";

require_role('kasir');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$kasirId = (int)$_SESSION['user']['id'];

$s = $conn->prepare("SELECT id, status, total, pendaftaran_id FROM pembayaran WHERE id = ?");
$s->bind_param("i", $id);
$s->execute();
$pb = $s->get_result()->fetch_assoc();
if (!$id || !$pb) { http_response_code(404); exit("Tagihan tidak ditemukan."); }

/** Jumlah resep yang belum selesai ditangani apoteker (menghalangi pembayaran). */
function resep_tertunda(mysqli $conn, int $pendaftaranId, array $status): int {
    $in = "'" . implode("','", $status) . "'";
    $q = $conn->prepare("SELECT COUNT(*) AS n FROM resep r JOIN rekam_medis rm ON rm.id = r.rekam_medis_id
                         WHERE rm.pendaftaran_id = ? AND r.status IN ($in)");
    $q->bind_param("i", $pendaftaranId);
    $q->execute();
    return (int)$q->get_result()->fetch_assoc()['n'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';

    try {
        $conn->begin_transaction();
        $k = $conn->prepare("SELECT status, total FROM pembayaran WHERE id=? FOR UPDATE");
        $k->bind_param("i", $id); $k->execute();
        $cur = $k->get_result()->fetch_assoc();
        if (!$cur || $cur['status'] !== 'belum_bayar') throw new RuntimeException('Tagihan ini sudah diproses sebelumnya.');

        if ($aksi === 'bayar') {
            $metode = $_POST['metode'] ?? '';
            if (!in_array($metode, ['tunai', 'transfer', 'debit', 'lainnya'], true)) throw new RuntimeException('Pilih metode pembayaran.');
            if (resep_tertunda($conn, (int)$pb['pendaftaran_id'], ['dibuat', 'diproses']) > 0) {
                throw new RuntimeException('Obat belum diserahkan apoteker. Pembayaran ditunda sampai resep selesai.');
            }
            $kembali = null;
            if ($metode === 'tunai') {
                $diterima = angka_input($_POST['uang_diterima'] ?? '');
                if ($diterima === null || $diterima + 0.0001 < (float)$cur['total']) throw new RuntimeException('Uang diterima kurang dari total tagihan.');
                $kembali = $diterima - (float)$cur['total'];
            }
            $u = $conn->prepare("UPDATE pembayaran SET status='lunas', metode=?, kasir_id=?, tanggal_bayar=NOW() WHERE id=? AND status='belum_bayar'");
            $u->bind_param("sii", $metode, $kasirId, $id); $u->execute();
            if ($u->affected_rows < 1) throw new RuntimeException('Gagal memproses pembayaran.');
            $conn->commit();
            log_aktivitas($conn, 'Pembayaran lunas', 'pembayaran', $id, $metode . ' ' . $cur['total']);
            flash_set('success', 'Pembayaran lunas.' . ($kembali !== null && $kembali > 0 ? ' Kembalian: ' . rupiah($kembali) : ''));
            header("Location: struk.php?id=" . $id); exit;

        } elseif ($aksi === 'batal') {
            if (resep_tertunda($conn, (int)$pb['pendaftaran_id'], ['diserahkan']) > 0) {
                throw new RuntimeException('Obat sudah diserahkan; tagihan tidak dapat dibatalkan.');
            }
            $u = $conn->prepare("UPDATE pembayaran SET status='dibatalkan', kasir_id=? WHERE id=? AND status='belum_bayar'");
            $u->bind_param("ii", $kasirId, $id); $u->execute();
            $conn->commit();
            log_aktivitas($conn, 'Batalkan tagihan', 'pembayaran', $id);
            flash_set('success', 'Tagihan dibatalkan.');
            header("Location: index.php"); exit;
        }
        $conn->rollback();
    } catch (Throwable $ex) {
        @$conn->rollback();
        if ($ex instanceof RuntimeException) flash_set('error', $ex->getMessage());
        else { error_log('Pembayaran gagal: ' . $ex->getMessage()); flash_set('error', 'Terjadi kesalahan pada server.'); }
    }
    header("Location: detail.php?id=" . $id); exit;
}

$tertunda = resep_tertunda($conn, (int)$pb['pendaftaran_id'], ['dibuat', 'diproses']);

$pageTitle = 'Proses Pembayaran';
$pageSubtitle = 'Periksa rincian lalu terima pembayaran';
require "../../includes/layout_start.php";
render_flash();
render_invoice($conn, $id);
?>
<?php if ($pb['status'] === 'belum_bayar'): ?>
<div class="dashboard-card" style="margin-top:18px;">
    <?php if ($tertunda): ?>
        <div class="alert alert-error">Resep pasien belum diserahkan apoteker, sehingga total tagihan belum final. Pembayaran dapat diproses setelah obat diserahkan.</div>
    <?php endif; ?>
    <form method="POST" class="filter-bar">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <div class="field"><label>Metode</label>
            <select name="metode" id="metode">
                <option value="tunai">Tunai</option><option value="transfer">Transfer</option>
                <option value="debit">Debit</option><option value="lainnya">Lainnya</option></select></div>
        <div class="field" id="boxUang"><label>Uang diterima (Rp)</label><input name="uang_diterima" inputmode="decimal"></div>
        <button class="btn" name="aksi" value="bayar" <?= $tertunda ? 'disabled' : '' ?>>Terima Pembayaran</button>
        <button class="btn btn-danger" name="aksi" value="batal" onclick="return confirm('Batalkan tagihan ini?')">Batalkan Tagihan</button>
        <a class="btn btn-secondary" href="index.php">Kembali</a>
    </form>
</div>
<script>
const m = document.getElementById('metode'), b = document.getElementById('boxUang');
function t(){ b.style.display = m.value === 'tunai' ? '' : 'none'; } m.addEventListener('change', t); t();
</script>
<?php else: ?>
    <p style="margin-top:14px;"><a class="btn" href="struk.php?id=<?= $id ?>">Lihat Struk</a>
    <a class="btn btn-secondary" href="index.php">Kembali</a></p>
<?php endif; ?>
<?php require "../../includes/layout_end.php"; ?>
