<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/pendaftaran_service.php";

require_role('pasien');

$ps = current_pasien($conn);
$error = '';
$dokterId = filter_input(INPUT_POST, 'dokter_id', FILTER_VALIDATE_INT) ?: 0;
$tanggal  = $_POST['tanggal_kunjungan'] ?? date('Y-m-d');
$keluhan  = trim($_POST['keluhan_awal'] ?? '');
$maks     = date('Y-m-d', strtotime('+14 days'));

if ($ps && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    try {
        if ($tanggal > $maks) throw new RuntimeException('Pendaftaran mandiri hanya untuk 14 hari ke depan.');
        // batasi pendaftaran aktif ke depan agar slot antrean tidak dihabiskan
        $q = $conn->prepare("SELECT COUNT(*) n FROM pendaftaran WHERE pasien_id = ? AND tanggal_kunjungan >= CURDATE()
                             AND status IN ('menunggu','dipanggil','diperiksa')");
        $pid = (int)$ps['id']; $q->bind_param("i", $pid); $q->execute();
        if ((int)$q->get_result()->fetch_assoc()['n'] >= 3) {
            throw new RuntimeException('Anda sudah memiliki 3 pendaftaran aktif. Batalkan atau selesaikan salah satunya dulu.');
        }
        $nomor = buat_pendaftaran($conn, $pid, $dokterId, (string)$tanggal, $keluhan, (int)$_SESSION['user']['id']);
        log_aktivitas($conn, 'Pendaftaran mandiri pasien', 'pendaftaran', null, "dokter $dokterId, antrean $nomor");
        flash_set('success', 'Pendaftaran berhasil. Nomor antrean Anda: ' . $nomor . '. Tunjukkan nomor ini di resepsionis.');
        header("Location: ../pendaftaran/index.php");
        exit;
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}

$dokter = $conn->query("
    SELECT d.id, d.nama_lengkap, d.spesialisasi, GROUP_CONCAT(DISTINCT j.hari ORDER BY j.hari) AS hari_praktik
    FROM dokter d LEFT JOIN jadwal_dokter j ON j.dokter_id = d.id AND j.aktif = 1
    WHERE d.aktif = 1 GROUP BY d.id ORDER BY d.nama_lengkap");

$pageTitle = 'Daftar Kunjungan';
$pageSubtitle = 'Ambil nomor antrean tanpa antre di loket';
require "../../includes/layout_start.php";
if (!$ps): ?>
    <div class="alert alert-error">Data pasien untuk akun ini tidak ditemukan. Hubungi resepsionis.</div>
<?php else: if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="dashboard-card">
    <form method="POST"><?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label>Dokter *</label><select name="dokter_id" required>
                <option value="">-- Pilih dokter --</option>
                <?php while ($d = $dokter->fetch_assoc()):
                    $hr = $d['hari_praktik'] ? implode(', ', array_map(fn($h) => NAMA_HARI[(int)$h] ?? '', explode(',', $d['hari_praktik']))) : ''; ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $dokterId === (int)$d['id'] ? 'selected' : '' ?>>
                        <?= e($d['nama_lengkap']) ?> - <?= e($d['spesialisasi']) ?> <?= $hr ? '(' . e($hr) . ')' : '(belum ada jadwal)' ?></option>
                <?php endwhile; ?></select></div>
            <div class="field"><label>Tanggal kunjungan *</label>
                <input type="date" name="tanggal_kunjungan" required value="<?= e($tanggal) ?>" min="<?= date('Y-m-d') ?>" max="<?= e($maks) ?>"></div>
            <div class="field full"><label>Keluhan</label><textarea name="keluhan_awal" rows="3"><?= e($keluhan) ?></textarea></div>
        </div>
        <p class="hint" style="margin-top:8px;">Pilih tanggal yang sesuai hari praktik dokter. Maksimal 3 pendaftaran aktif sekaligus.</p>
        <button class="btn" style="margin-top:14px;">Ambil Nomor Antrean</button>
    </form>
</div>
<?php endif; require "../../includes/layout_end.php"; ?>
