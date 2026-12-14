<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('dokter');

$dokterId = current_dokter_id($conn);
$rmId = filter_input(INPUT_GET, 'rm', FILTER_VALIDATE_INT);

// Hanya rekam medis final milik dokter yang sedang login
$stmt = $conn->prepare("
    SELECT rm.id, p.tanggal_kunjungan, ps.nama_lengkap, ps.nomor_rm
    FROM rekam_medis rm
    JOIN pendaftaran p ON p.id = rm.pendaftaran_id
    JOIN pasien ps ON ps.id = p.pasien_id
    WHERE rm.id = ? AND rm.dokter_id = ? AND rm.status = 'final'");
$stmt->bind_param("ii", $rmId, $dokterId);
$stmt->execute();
$rm = $stmt->get_result()->fetch_assoc();

if (!$rmId || !$rm) {
    http_response_code(404);
    exit("Rekam medis tidak ditemukan atau belum final.");
}

$stmt = $conn->prepare("SELECT * FROM surat_sakit WHERE rekam_medis_id = ?");
$stmt->bind_param("i", $rmId);
$stmt->execute();
$surat = $stmt->get_result()->fetch_assoc() ?: null;

$mulai      = $surat['tanggal_mulai'] ?? $rm['tanggal_kunjungan'];
$lama       = (int)($surat['lama_hari'] ?? 1);
$keterangan = $surat['keterangan'] ?? '';
$error      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();

    $mulai      = tanggal_valid($_POST['tanggal_mulai'] ?? '', '');
    $lama       = (int)($_POST['lama_hari'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (!$mulai) {
        $error = 'Tanggal mulai tidak valid.';
    } elseif ($lama < 1 || $lama > 30) {
        $error = 'Lama istirahat harus antara 1 dan 30 hari.';
    } else {
        // Hari pertama dihitung sebagai hari ke-1, jadi tanggal selesai = mulai + (lama - 1) hari
        $selesai = (new DateTime($mulai))->modify('+' . ($lama - 1) . ' days')->format('Y-m-d');
        $nomor   = 'SKS-' . date('Ymd') . '-' . str_pad((string)$rmId, 5, '0', STR_PAD_LEFT);
        $ket     = $keterangan !== '' ? $keterangan : null;

        $stmt = $conn->prepare("
            INSERT INTO surat_sakit (rekam_medis_id, dokter_id, nomor_surat, tanggal_mulai, tanggal_selesai, lama_hari, keterangan)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE tanggal_mulai = VALUES(tanggal_mulai), tanggal_selesai = VALUES(tanggal_selesai),
                                    lama_hari = VALUES(lama_hari), keterangan = VALUES(keterangan)");
        $stmt->bind_param("iisssis", $rmId, $dokterId, $nomor, $mulai, $selesai, $lama, $ket);

        if ($stmt->execute()) {
            $q = $conn->prepare("SELECT id FROM surat_sakit WHERE rekam_medis_id = ?");
            $q->bind_param("i", $rmId);
            $q->execute();
            $suratId = (int)$q->get_result()->fetch_assoc()['id'];

            log_aktivitas($conn, 'Simpan surat sakit', 'surat_sakit', $suratId);
            flash_set('success', 'Surat sakit tersimpan.');
            redirect("cetak.php?id=" . $suratId);
        }

        error_log('[SIMAK] surat_sakit: ' . $stmt->error);
        $error = 'Surat gagal disimpan. Pastikan database/surat_sakit.sql sudah diimpor.';
    }
}

$pageTitle = 'Surat Sakit';
$pageSubtitle = 'Untuk ' . $rm['nama_lengkap'];
require "../../includes/layout_start.php";
?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="dashboard-card">
    <p style="font-size:13px;line-height:1.8;margin-bottom:14px;">
        Pasien: <strong><?= e($rm['nama_lengkap']) ?></strong> (<?= e($rm['nomor_rm']) ?>)<br>
        Kunjungan: <?= e(tgl_id($rm['tanggal_kunjungan'])) ?>
        <?= $surat ? '<br>Nomor surat: ' . e($surat['nomor_surat']) : '' ?>
    </p>
    <form method="POST"><?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label>Mulai istirahat *</label>
                <input type="date" name="tanggal_mulai" required value="<?= e($mulai) ?>"></div>
            <div class="field"><label>Lama istirahat (hari) *</label>
                <input type="number" name="lama_hari" min="1" max="30" required value="<?= (int)$lama ?>"></div>
            <div class="field full"><label>Keterangan (opsional)</label>
                <textarea name="keterangan" rows="2"><?= e($keterangan) ?></textarea>
                <small>Diagnosis tidak dicantumkan pada surat.</small></div>
        </div>
        <div style="margin-top:16px;display:flex;gap:10px;">
            <button class="btn">Simpan dan Cetak</button>
            <a class="btn btn-secondary" href="index.php">Batal</a>
        </div>
    </form>
</div>
<?php require "../../includes/layout_end.php"; ?>
