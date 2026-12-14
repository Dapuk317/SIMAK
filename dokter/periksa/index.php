<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('dokter');

$dokterId = current_dokter_id($conn);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
   ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$dokterId || !$id) { header("Location: ../antrean/index.php"); exit; }

/* ---- Muat pendaftaran milik dokter ini ---- */
$stmt = $conn->prepare("
    SELECT p.*, ps.nama_lengkap, ps.nomor_rm, ps.tanggal_lahir, ps.jenis_kelamin,
           ps.golongan_darah, d.spesialisasi
    FROM pendaftaran p
    JOIN pasien ps ON ps.id = p.pasien_id
    JOIN dokter d ON d.id = p.dokter_id
    WHERE p.id = ? AND p.dokter_id = ?
");
$stmt->bind_param("ii", $id, $dokterId);
$stmt->execute();
$pend = $stmt->get_result()->fetch_assoc();

if (!$pend) { http_response_code(404); exit("Pendaftaran tidak ditemukan."); }

if ($pend['status'] === 'batal') {
    flash_set('error', 'Pendaftaran ini sudah dibatalkan.');
    header("Location: ../antrean/index.php?tanggal=" . urlencode($pend['tanggal_kunjungan']));
    exit;
}

/* ---- Pastikan rekam medis draft ada & status 'diperiksa' ---- */
$q = $conn->prepare("SELECT * FROM rekam_medis WHERE pendaftaran_id = ?");
$q->bind_param("i", $id);
$q->execute();
$rm = $q->get_result()->fetch_assoc();

if ($rm && $rm['status'] === 'final') {
    header("Location: ../rekam_medis/lihat.php?id=" . (int)$rm['id']);
    exit;
}

if (!$rm) {
    $conn->begin_transaction();
    try {
        $ins = $conn->prepare("INSERT INTO rekam_medis (pendaftaran_id, dokter_id, keluhan_subjektif) VALUES (?, ?, ?)");
        $keluhanAwal = $pend['keluhan_awal'];
        $ins->bind_param("iis", $id, $dokterId, $keluhanAwal);
        $ins->execute();
        $up = $conn->prepare("UPDATE pendaftaran SET status='diperiksa' WHERE id=? AND status IN ('menunggu','dipanggil')");
        $up->bind_param("i", $id);
        $up->execute();
        $conn->commit();
    } catch (Throwable $ex) {
        $conn->rollback();
        error_log('Gagal membuat rekam medis: ' . $ex->getMessage());
        exit("Gagal memulai pemeriksaan. Coba lagi.");
    }
    header("Location: index.php?id=" . $id);
    exit;
}

$rmId = (int)$rm['id'];
$self = "index.php?id=" . $id;
$error = '';

/* ---- Aksi POST ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'simpan') {
            $td = trim($_POST['tekanan_darah'] ?? '');
            $suhu = angka_input($_POST['suhu_celsius'] ?? '');
            $nadi = angka_input($_POST['denyut_nadi'] ?? '');
            $napas = angka_input($_POST['frekuensi_napas'] ?? '');
            $bb = angka_input($_POST['berat_badan_kg'] ?? '');
            $tb = angka_input($_POST['tinggi_badan_cm'] ?? '');

            $rentang = function ($v, $min, $max) { return $v === null || ($v >= $min && $v <= $max); };
            if ($td !== '' && !preg_match('/^\d{2,3}\/\d{2,3}$/', $td)) throw new RuntimeException('Format tekanan darah harus seperti 120/80.');
            if (!$rentang($suhu, 25, 45)) throw new RuntimeException('Suhu harus antara 25 dan 45 °C.');
            if (!$rentang($nadi, 10, 300)) throw new RuntimeException('Denyut nadi tidak wajar.');
            if (!$rentang($napas, 1, 120)) throw new RuntimeException('Frekuensi napas tidak wajar.');
            if (!$rentang($bb, 0.3, 500)) throw new RuntimeException('Berat badan tidak wajar.');
            if (!$rentang($tb, 20, 260)) throw new RuntimeException('Tinggi badan tidak wajar.');

            $nz = fn($s) => ($s = trim($s)) === '' ? null : $s;
            $tdDb = $nz($td);
            $suhuDb = $suhu; $nadiDb = $nadi === null ? null : (int)$nadi; $napasDb = $napas === null ? null : (int)$napas;
            $subj = $nz($_POST['keluhan_subjektif'] ?? '');
            $obj  = $nz($_POST['pemeriksaan_objektif'] ?? '');
            $rnc  = $nz($_POST['rencana_tindakan'] ?? '');
            $cat  = $nz($_POST['catatan_tambahan'] ?? '');

            $u = $conn->prepare("UPDATE rekam_medis SET tekanan_darah=?, suhu_celsius=?, denyut_nadi=?,
                frekuensi_napas=?, berat_badan_kg=?, tinggi_badan_cm=?, keluhan_subjektif=?,
                pemeriksaan_objektif=?, rencana_tindakan=?, catatan_tambahan=?
                WHERE id=? AND status='draft'");
            $u->bind_param("sdiiddssssi", $tdDb, $suhuDb, $nadiDb, $napasDb, $bb, $tb, $subj, $obj, $rnc, $cat, $rmId);
            $u->execute();
            flash_set('success', 'Data pemeriksaan disimpan.');

        } elseif ($aksi === 'tambah_dx') {
            $icd = filter_input(INPUT_POST, 'icd_id', FILTER_VALIDATE_INT);
            $c = $conn->prepare("SELECT id FROM icd10_codes WHERE id=? AND terminal='T'");
            $c->bind_param("i", $icd); $c->execute();
            if (!$icd || !$c->get_result()->num_rows) throw new RuntimeException('Kode ICD-10 tidak valid.');

            $conn->begin_transaction();
            $m = $conn->prepare("SELECT COALESCE(MAX(urutan),0) AS u, COUNT(*) AS n FROM detail_diagnosis WHERE rekam_medis_id=? FOR UPDATE");
            $m->bind_param("i", $rmId); $m->execute();
            $r = $m->get_result()->fetch_assoc();
            $urutan = (int)$r['u'] + 1;
            $utama = ((int)$r['n'] === 0) ? 1 : 0;
            $i = $conn->prepare("INSERT INTO detail_diagnosis (rekam_medis_id, icd10_code_id, urutan, diagnosis_utama) VALUES (?,?,?,?)");
            $i->bind_param("iiii", $rmId, $icd, $urutan, $utama);
            if (!$i->execute()) { $conn->rollback(); throw new RuntimeException($i->errno === 1062 ? 'Diagnosis tersebut sudah ditambahkan.' : 'Gagal menambah diagnosis.'); }
            $conn->commit();
            flash_set('success', 'Diagnosis ditambahkan.');

        } elseif ($aksi === 'utama_dx' || $aksi === 'hapus_dx') {
            $dxId = filter_input(INPUT_POST, 'dx_id', FILTER_VALIDATE_INT);
            if (!$dxId) throw new RuntimeException('Diagnosis tidak valid.');
            $conn->begin_transaction();
            if ($aksi === 'utama_dx') {
                $a = $conn->prepare("UPDATE detail_diagnosis SET diagnosis_utama=0 WHERE rekam_medis_id=?");
                $a->bind_param("i", $rmId); $a->execute();
                $b = $conn->prepare("UPDATE detail_diagnosis SET diagnosis_utama=1 WHERE id=? AND rekam_medis_id=?");
                $b->bind_param("ii", $dxId, $rmId); $b->execute();
            } else {
                $a = $conn->prepare("DELETE FROM detail_diagnosis WHERE id=? AND rekam_medis_id=?");
                $a->bind_param("ii", $dxId, $rmId); $a->execute();
                // pastikan masih ada satu diagnosis utama
                $b = $conn->prepare("UPDATE detail_diagnosis SET diagnosis_utama=1
                    WHERE rekam_medis_id=? AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM detail_diagnosis WHERE rekam_medis_id=? AND diagnosis_utama=1) x)
                    ORDER BY urutan ASC LIMIT 1");
                $b->bind_param("ii", $rmId, $rmId); $b->execute();
            }
            $conn->commit();
            flash_set('success', 'Diagnosis diperbarui.');

        } elseif ($aksi === 'tambah_obat') {
            $obatId = filter_input(INPUT_POST, 'obat_id', FILTER_VALIDATE_INT);
            $jumlah = angka_input($_POST['jumlah'] ?? '');
            $aturan = trim($_POST['aturan_pakai'] ?? '');
            if (!$obatId || $jumlah === null || $jumlah <= 0) throw new RuntimeException('Pilih obat dan isi jumlah lebih dari 0.');
            if ($aturan === '') throw new RuntimeException('Aturan pakai wajib diisi.');

            $o = $conn->prepare("SELECT id, harga_jual FROM obat WHERE id=? AND aktif=1");
            $o->bind_param("i", $obatId); $o->execute();
            $obat = $o->get_result()->fetch_assoc();
            if (!$obat) throw new RuntimeException('Obat tidak ditemukan.');

            $conn->begin_transaction();
            $r = $conn->prepare("SELECT id FROM resep WHERE rekam_medis_id=? LIMIT 1 FOR UPDATE");
            $r->bind_param("i", $rmId); $r->execute();
            $resep = $r->get_result()->fetch_assoc();
            if (!$resep) {
                $ri = $conn->prepare("INSERT INTO resep (rekam_medis_id, dokter_id) VALUES (?, ?)");
                $ri->bind_param("ii", $rmId, $dokterId); $ri->execute();
                $resepId = $conn->insert_id;
            } else { $resepId = (int)$resep['id']; }

            $harga = (float)$obat['harga_jual'];
            $d = $conn->prepare("INSERT INTO detail_resep (resep_id, obat_id, jumlah, aturan_pakai, harga_satuan) VALUES (?,?,?,?,?)");
            $d->bind_param("iidsd", $resepId, $obatId, $jumlah, $aturan, $harga);
            $d->execute();
            $conn->commit();
            flash_set('success', 'Obat ditambahkan ke resep.');

        } elseif ($aksi === 'hapus_obat') {
            $dr = filter_input(INPUT_POST, 'dr_id', FILTER_VALIDATE_INT);
            $d = $conn->prepare("DELETE dr FROM detail_resep dr JOIN resep r ON r.id=dr.resep_id
                                 WHERE dr.id=? AND r.rekam_medis_id=? AND r.status='dibuat'");
            $d->bind_param("ii", $dr, $rmId); $d->execute();
            flash_set('success', 'Obat dihapus dari resep.');

        } elseif ($aksi === 'catatan_resep') {
            $cat = trim($_POST['catatan_resep'] ?? '');
            $cat = $cat === '' ? null : $cat;
            $u = $conn->prepare("UPDATE resep SET catatan=? WHERE rekam_medis_id=? AND status='dibuat'");
            $u->bind_param("si", $cat, $rmId); $u->execute();
            flash_set('success', 'Catatan resep disimpan.');

        } elseif ($aksi === 'finalisasi') {
            // validasi kelengkapan (dibaca ulang dari database)
            $cek = $conn->prepare("SELECT keluhan_subjektif FROM rekam_medis WHERE id=?");
            $cek->bind_param("i", $rmId); $cek->execute();
            $fresh = $cek->get_result()->fetch_assoc();
            if (trim((string)$fresh['keluhan_subjektif']) === '') throw new RuntimeException('Isi dan simpan keluhan (subjektif) sebelum finalisasi.');

            $n = $conn->prepare("SELECT COUNT(*) AS n, SUM(diagnosis_utama) AS u FROM detail_diagnosis WHERE rekam_medis_id=?");
            $n->bind_param("i", $rmId); $n->execute();
            $dxc = $n->get_result()->fetch_assoc();
            if ((int)$dxc['n'] < 1 || (int)$dxc['u'] < 1) throw new RuntimeException('Tambahkan minimal satu diagnosis ICD-10 dan tentukan diagnosis utama.');

            $layananIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['layanan'] ?? [])))));

            $conn->begin_transaction();

            $f = $conn->prepare("UPDATE rekam_medis SET status='final', diperiksa_pada=NOW() WHERE id=? AND status='draft'");
            $f->bind_param("i", $rmId); $f->execute();
            if ($f->affected_rows < 1) throw new RuntimeException('Rekam medis sudah difinalisasi.');

            $s = $conn->prepare("UPDATE pendaftaran SET status='selesai' WHERE id=?");
            $s->bind_param("i", $id); $s->execute();

            // Hapus resep kosong
            $conn->query("DELETE r FROM resep r LEFT JOIN detail_resep dr ON dr.resep_id=r.id
                          WHERE r.rekam_medis_id=" . (int)$rmId . " AND dr.id IS NULL");

            // Buat tagihan
            $invoice = 'INV' . date('Ymd') . '-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
            $pb = $conn->prepare("INSERT INTO pembayaran (pendaftaran_id, nomor_invoice, total) VALUES (?, ?, 0)");
            $pb->bind_param("is", $id, $invoice);
            if (!$pb->execute()) throw new RuntimeException('Gagal membuat tagihan (mungkin sudah ada).');
            $pbId = $conn->insert_id;

            $total = 0.0;
            if ($layananIds) {
                $in = implode(',', $layananIds);
                $res = $conn->query("SELECT id, nama_layanan, tarif FROM layanan WHERE aktif=1 AND id IN ($in)");
                $ins = $conn->prepare("INSERT INTO detail_pembayaran (pembayaran_id, jenis_item, layanan_id, nama_item, jumlah, harga_satuan, subtotal)
                                       VALUES (?, 'layanan', ?, ?, 1, ?, ?)");
                while ($l = $res->fetch_assoc()) {
                    $lid = (int)$l['id']; $tarif = (float)$l['tarif'];
                    $ins->bind_param("iisdd", $pbId, $lid, $l['nama_layanan'], $tarif, $tarif);
                    $ins->execute();
                    $total += $tarif;
                }
            }
            $t = $conn->prepare("UPDATE pembayaran SET total=? WHERE id=?");
            $t->bind_param("di", $total, $pbId); $t->execute();

            $conn->commit();
            log_aktivitas($conn, 'Finalisasi rekam medis', 'rekam_medis', $rmId, "Invoice $invoice");
            flash_set('success', 'Pemeriksaan selesai. Rekam medis difinalisasi dan tagihan dibuat.');
            header("Location: ../rekam_medis/lihat.php?id=" . $rmId);
            exit;
        }
    } catch (Throwable $ex) {
        @$conn->rollback();
        if ($ex instanceof RuntimeException) {
            flash_set('error', $ex->getMessage());
        } else {
            error_log('Periksa gagal: ' . $ex->getMessage());
            flash_set('error', 'Terjadi kesalahan pada server. Coba lagi.');
        }
    }
    header("Location: " . $self);
    exit;
}

/* ---- Data untuk tampilan ---- */
$q = $conn->prepare("SELECT * FROM rekam_medis WHERE id=?");
$q->bind_param("i", $rmId); $q->execute();
$rm = $q->get_result()->fetch_assoc();

$dxList = $conn->prepare("SELECT dd.id, dd.diagnosis_utama, c.kode, c.deskripsi
    FROM detail_diagnosis dd JOIN icd10_codes c ON c.id=dd.icd10_code_id
    WHERE dd.rekam_medis_id=? ORDER BY dd.urutan");
$dxList->bind_param("i", $rmId); $dxList->execute();
$dxList = $dxList->get_result();

$cari = trim($_GET['dx'] ?? '');
$hasilIcd = null;
if (strlen($cari) >= 2) {
    $like = '%' . $cari . '%';
    $s = $conn->prepare("SELECT id, kode, deskripsi FROM icd10_codes
        WHERE terminal='T' AND (kode LIKE ? OR kode_tanpa_titik LIKE ? OR deskripsi LIKE ?)
        ORDER BY (kode LIKE ?) DESC, kode ASC LIMIT 15");
    $prefix = $cari . '%';
    $s->bind_param("ssss", $prefix, $prefix, $like, $prefix);
    $s->execute();
    $hasilIcd = $s->get_result();
}

$rs = $conn->prepare("SELECT * FROM resep WHERE rekam_medis_id=? LIMIT 1");
$rs->bind_param("i", $rmId); $rs->execute();
$resep = $rs->get_result()->fetch_assoc();
$itemResep = null;
if ($resep) {
    $it = $conn->prepare("SELECT dr.id, o.nama_obat, o.satuan, o.stok, dr.jumlah, dr.aturan_pakai
        FROM detail_resep dr JOIN obat o ON o.id=dr.obat_id WHERE dr.resep_id=?");
    $it->bind_param("i", $resep['id']); $it->execute();
    $itemResep = $it->get_result();
}

$obatList = $conn->query("SELECT id, nama_obat, satuan, stok FROM obat WHERE aktif=1 ORDER BY nama_obat");
$layananList = $conn->query("SELECT id, kode_layanan, nama_layanan, tarif FROM layanan WHERE aktif=1 ORDER BY nama_layanan");
$defaultKode = ($pend['spesialisasi'] === 'Dokter Anak') ? 'LYN002' : 'LYN001';

$umur = $pend['tanggal_lahir'] ? (new DateTime($pend['tanggal_lahir']))->diff(new DateTime())->y . ' tahun' : '-';
$fmt = fn($x) => rtrim(rtrim(number_format((float)$x, 2, '.', ''), '0'), '.');

$pageTitle    = 'Pemeriksaan Pasien';
$pageSubtitle = 'Antrean #' . (int)$pend['nomor_antrean'] . ' - ' . tgl_id($pend['tanggal_kunjungan']);
require "../../includes/layout_start.php";
render_flash();
?>

<div class="dashboard-card">
    <h3><?= e($pend['nama_lengkap']) ?> <small style="color:#8492a6;">(<?= e($pend['nomor_rm']) ?>)</small></h3>
    <p style="font-size:13px;margin-top:8px;line-height:1.7;">
        <?= $pend['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($pend['jenis_kelamin'] === 'P' ? 'Perempuan' : '-') ?>
        &middot; <?= e($umur) ?> &middot; Gol. darah: <?= e($pend['golongan_darah'] ?: '-') ?><br>
        Keluhan awal (resepsionis): <?= e($pend['keluhan_awal'] ?: '-') ?>
    </p>
</div>

<div class="dashboard-card" style="margin-top:18px;">
    <h3>1. Pemeriksaan (SOAP)</h3>
    <form method="POST" style="margin-top:14px;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="aksi" value="simpan">
        <div class="form-grid">
            <div class="field"><label>Tekanan darah (mmHg)</label>
                <input name="tekanan_darah" placeholder="120/80" value="<?= e($rm['tekanan_darah']) ?>"></div>
            <div class="field"><label>Suhu (&deg;C)</label>
                <input name="suhu_celsius" inputmode="decimal" value="<?= e($rm['suhu_celsius']) ?>"></div>
            <div class="field"><label>Denyut nadi (x/menit)</label>
                <input name="denyut_nadi" inputmode="numeric" value="<?= e($rm['denyut_nadi']) ?>"></div>
            <div class="field"><label>Frekuensi napas (x/menit)</label>
                <input name="frekuensi_napas" inputmode="numeric" value="<?= e($rm['frekuensi_napas']) ?>"></div>
            <div class="field"><label>Berat badan (kg)</label>
                <input name="berat_badan_kg" inputmode="decimal" value="<?= e($rm['berat_badan_kg']) ?>"></div>
            <div class="field"><label>Tinggi badan (cm)</label>
                <input name="tinggi_badan_cm" inputmode="decimal" value="<?= e($rm['tinggi_badan_cm']) ?>"></div>
            <div class="field full"><label>Keluhan (Subjektif) *</label>
                <textarea name="keluhan_subjektif" rows="3"><?= e($rm['keluhan_subjektif']) ?></textarea></div>
            <div class="field full"><label>Pemeriksaan (Objektif)</label>
                <textarea name="pemeriksaan_objektif" rows="3"><?= e($rm['pemeriksaan_objektif']) ?></textarea></div>
            <div class="field full"><label>Rencana Tindakan</label>
                <textarea name="rencana_tindakan" rows="2"><?= e($rm['rencana_tindakan']) ?></textarea></div>
            <div class="field full"><label>Catatan Tambahan</label>
                <textarea name="catatan_tambahan" rows="2"><?= e($rm['catatan_tambahan']) ?></textarea></div>
        </div>
        <button class="btn" style="margin-top:14px;">Simpan Pemeriksaan</button>
    </form>
</div>

<div class="dashboard-card" style="margin-top:18px;">
    <h3>2. Diagnosis (ICD-10)</h3>

    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Kode</th><th>Diagnosis</th><th>Utama</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if ($dxList->num_rows): while ($d = $dxList->fetch_assoc()): ?>
            <tr>
                <td><strong><?= e($d['kode']) ?></strong></td>
                <td><?= e($d['deskripsi']) ?></td>
                <td><?= $d['diagnosis_utama'] ? badge('Utama', 'selesai') : '-' ?></td>
                <td style="white-space:nowrap;">
                    <?php if (!$d['diagnosis_utama']): ?>
                    <form method="POST" style="display:inline;"><?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="dx_id" value="<?= (int)$d['id'] ?>">
                        <button class="btn btn-sm btn-secondary" name="aksi" value="utama_dx">Jadikan utama</button></form>
                    <?php endif; ?>
                    <form method="POST" style="display:inline;"><?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="dx_id" value="<?= (int)$d['id'] ?>">
                        <button class="btn btn-sm btn-danger" name="aksi" value="hapus_dx" onclick="return confirm('Hapus diagnosis ini?')">Hapus</button></form>
                </td>
            </tr>
        <?php endwhile; else: ?><tr><td colspan="4">Belum ada diagnosis.</td></tr><?php endif; ?>
        </tbody></table></div>

    <form method="GET" class="filter-bar" style="margin-top:16px;">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="field"><label>Cari kode / nama penyakit</label>
            <input name="dx" value="<?= e($cari) ?>" placeholder="mis. J00 atau demam"></div>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <?php if ($hasilIcd !== null): ?>
        <div class="table-wrapper"><table class="dashboard-table"><tbody>
        <?php if ($hasilIcd->num_rows): while ($h = $hasilIcd->fetch_assoc()): ?>
            <tr><td><strong><?= e($h['kode']) ?></strong></td><td><?= e($h['deskripsi']) ?></td>
                <td><form method="POST"><?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="icd_id" value="<?= (int)$h['id'] ?>">
                    <button class="btn btn-sm" name="aksi" value="tambah_dx">+ Tambah</button></form></td></tr>
        <?php endwhile; else: ?><tr><td>Tidak ada hasil.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php endif; ?>
</div>

<div class="dashboard-card" style="margin-top:18px;">
    <h3>3. Resep Obat</h3>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Obat</th><th>Jumlah</th><th>Aturan Pakai</th><th>Stok</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if ($itemResep && $itemResep->num_rows): while ($i = $itemResep->fetch_assoc()): ?>
            <tr><td><?= e($i['nama_obat']) ?></td>
                <td><?= e($fmt($i['jumlah'])) ?> <?= e($i['satuan']) ?></td>
                <td><?= e($i['aturan_pakai']) ?></td>
                <td><?= (float)$i['stok'] < (float)$i['jumlah'] ? badge('Stok kurang', 'batal') : e($fmt($i['stok'])) ?></td>
                <td><form method="POST"><?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="dr_id" value="<?= (int)$i['id'] ?>">
                    <button class="btn btn-sm btn-danger" name="aksi" value="hapus_obat">Hapus</button></form></td></tr>
        <?php endwhile; else: ?><tr><td colspan="5">Belum ada obat pada resep.</td></tr><?php endif; ?>
        </tbody></table></div>

    <form method="POST" style="margin-top:16px;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="tambah_obat">
        <div class="form-grid">
            <div class="field"><label>Obat</label>
                <select name="obat_id" required><option value="">-- Pilih obat --</option>
                <?php while ($o = $obatList->fetch_assoc()): ?>
                    <option value="<?= (int)$o['id'] ?>"><?= e($o['nama_obat']) ?> (stok <?= e($fmt($o['stok'])) ?> <?= e($o['satuan']) ?>)</option>
                <?php endwhile; ?></select></div>
            <div class="field"><label>Jumlah</label><input name="jumlah" inputmode="decimal" required></div>
            <div class="field full"><label>Aturan pakai</label><input name="aturan_pakai" placeholder="3 x 1 sesudah makan" required></div>
        </div>
        <button class="btn" style="margin-top:12px;">+ Tambah ke Resep</button>
    </form>

    <?php if ($resep): ?>
    <form method="POST" style="margin-top:16px;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="catatan_resep">
        <div class="field"><label>Catatan resep (opsional)</label><input name="catatan_resep" value="<?= e($resep['catatan']) ?>"></div>
        <button class="btn btn-secondary btn-sm" style="margin-top:8px;">Simpan Catatan</button>
    </form>
    <?php endif; ?>
</div>

<div class="dashboard-card" style="margin-top:18px;">
    <h3>4. Selesaikan Pemeriksaan</h3>
    <p class="hint" style="margin:8px 0 12px;">Setelah difinalisasi, rekam medis tidak dapat diubah dan tagihan dibuat otomatis. Pastikan semua data di atas sudah disimpan.</p>
    <form method="POST" onsubmit="return confirm('Finalisasi pemeriksaan? Data tidak dapat diubah lagi.')">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="finalisasi">
        <label style="font-size:13px;display:block;margin-bottom:6px;">Layanan / tindakan yang ditagihkan:</label>
        <?php while ($l = $layananList->fetch_assoc()): ?>
            <label style="display:block;font-size:13px;margin:4px 0;">
                <input type="checkbox" name="layanan[]" value="<?= (int)$l['id'] ?>" <?= $l['kode_layanan'] === $defaultKode ? 'checked' : '' ?>>
                <?= e($l['nama_layanan']) ?> - <?= e(rupiah($l['tarif'])) ?>
            </label>
        <?php endwhile; ?>
        <button class="btn" style="margin-top:14px;">Finalisasi &amp; Buat Tagihan</button>
        <a class="btn btn-secondary" style="margin-top:14px;" href="../antrean/index.php?tanggal=<?= e($pend['tanggal_kunjungan']) ?>">Kembali ke Antrean</a>
    </form>
</div>

<?php require "../../includes/layout_end.php"; ?>
