<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/pendaftaran_service.php";

require_role('resepsionis');

$hariNama = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
             5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

$error = '';

$pasienId = filter_input(INPUT_POST, 'pasien_id', FILTER_VALIDATE_INT)
         ?: filter_input(INPUT_GET, 'pasien_id', FILTER_VALIDATE_INT)
         ?: 0;
$dokterId = filter_input(INPUT_POST, 'dokter_id', FILTER_VALIDATE_INT) ?: 0;
$tanggal  = $_POST['tanggal_kunjungan'] ?? date('Y-m-d');
$keluhan  = trim($_POST['keluhan_awal'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_require();

    try {
        $nomor = buat_pendaftaran($conn, $pasienId, $dokterId, (string)$tanggal, $keluhan, (int)$_SESSION['user']['id']);
        log_aktivitas($conn, 'Pendaftaran kunjungan', 'pendaftaran', null, "pasien $pasienId, dokter $dokterId, antrean $nomor");
        flash_set('success', 'Pendaftaran berhasil. Nomor antrean: ' . $nomor);
        header("Location: ../antrean/index.php?tanggal=" . urlencode($tanggal));
        exit;
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}

$daftarPasien = $conn->query("
    SELECT id, nomor_rm, nama_lengkap FROM pasien ORDER BY nama_lengkap ASC
");

$daftarDokter = $conn->query("
    SELECT d.id, d.nama_lengkap, d.spesialisasi,
           GROUP_CONCAT(DISTINCT j.hari ORDER BY j.hari) AS hari_praktik
    FROM dokter d
    LEFT JOIN jadwal_dokter j ON j.dokter_id = d.id AND j.aktif = 1
    WHERE d.aktif = 1
    GROUP BY d.id
    ORDER BY d.nama_lengkap
");

// Jadwal aktif per dokter dan hari, dipakai skrip di bawah untuk menampilkan jadwal sesuai tanggal
$jadwalJs = [];
$qj = $conn->query("SELECT dokter_id, hari, jam_mulai, jam_selesai, kuota_pasien FROM jadwal_dokter WHERE aktif = 1");
while ($j = $qj->fetch_assoc()) {
    $jadwalJs[(int)$j['dokter_id']][(int)$j['hari']] = substr($j['jam_mulai'], 0, 5) . ' - ' . substr($j['jam_selesai'], 0, 5)
        . ' (kuota ' . (int)$j['kuota_pasien'] . ' pasien)';
}

$pageTitle    = 'Pendaftaran Kunjungan';
$pageSubtitle = 'Daftarkan pasien ke dokter dan ambil nomor antrean';
require "../../includes/layout_start.php";
?>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="dashboard-card">
    <h3>Formulir Pendaftaran</h3>

    <form method="POST" style="margin-top:16px;">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="field full">
                <label for="pasien_id">Pasien</label>
                <select name="pasien_id" id="pasien_id" required>
                    <option value="">-- Pilih pasien --</option>
                    <?php while ($p = $daftarPasien->fetch_assoc()): ?>
                        <option value="<?= (int)$p['id'] ?>"
                            <?= $pasienId === (int)$p['id'] ? 'selected' : '' ?>>
                            <?= e($p['nama_lengkap']) ?> (<?= e($p['nomor_rm']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
                <div class="hint">
                    Pasien belum ada? <a href="../pasien/tambah.php">Tambah pasien baru</a>.
                </div>
            </div>

            <div class="field">
                <label for="dokter_id">Dokter</label>
                <select name="dokter_id" id="dokter_id" required>
                    <option value="">-- Pilih dokter --</option>
                    <?php while ($d = $daftarDokter->fetch_assoc()): ?>
                        <?php
                            $hariTxt = '';
                            if (!empty($d['hari_praktik'])) {
                                $hariTxt = implode(', ', array_map(
                                    fn($h) => $hariNama[(int)$h] ?? '',
                                    explode(',', $d['hari_praktik'])
                                ));
                            }
                        ?>
                        <option value="<?= (int)$d['id'] ?>"
                            <?= $dokterId === (int)$d['id'] ? 'selected' : '' ?>>
                            <?= e($d['nama_lengkap']) ?> - <?= e($d['spesialisasi']) ?>
                            <?= $hariTxt ? '(' . e($hariTxt) . ')' : '(belum ada jadwal)' ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="field">
                <label for="tanggal_kunjungan">Tanggal Kunjungan</label>
                <input type="date" name="tanggal_kunjungan" id="tanggal_kunjungan"
                       value="<?= e($tanggal) ?>" min="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="field full">
                <label for="jadwal_info">Jadwal Praktik</label>
                <input type="text" id="jadwal_info" readonly placeholder="Pilih dokter dan tanggal untuk melihat jadwal praktik">
                <div class="hint">Jadwal dipilih otomatis sesuai hari pada tanggal kunjungan.</div>
            </div>

            <div class="field full">
                <label for="keluhan_awal">Keluhan Awal</label>
                <textarea name="keluhan_awal" id="keluhan_awal" rows="3"><?= e($keluhan) ?></textarea>
            </div>
        </div>

        <div style="margin-top:18px; display:flex; gap:10px;">
            <button type="submit" class="btn">Daftarkan &amp; Ambil Antrean</button>
            <a href="../antrean/index.php" class="btn btn-secondary">Lihat Antrean</a>
        </div>
    </form>
</div>

<script>
    // Menampilkan jadwal praktik dokter pada hari dari tanggal kunjungan yang dipilih
    (function () {
        const jadwal = <?= json_encode($jadwalJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const nama   = <?= json_encode(array_values(NAMA_HARI)) ?>; // indeks 0 = Senin ... 6 = Minggu
        const dokter = document.getElementById('dokter_id');
        const tgl    = document.getElementById('tanggal_kunjungan');
        const info   = document.getElementById('jadwal_info');

        function perbarui() {
            info.style.color = '';
            if (!dokter.value || !tgl.value) { info.value = ''; return; }

            const hari = (new Date(tgl.value + 'T00:00:00').getDay() + 6) % 7 + 1; // 1 = Senin ... 7 = Minggu
            const j = (jadwal[dokter.value] || {})[hari];

            if (j) {
                info.value = nama[hari - 1] + ', ' + j;
            } else {
                info.value = 'Dokter tidak praktik pada hari ' + nama[hari - 1];
                info.style.color = '#b42318';
            }
        }

        dokter.addEventListener('change', perbarui);
        tgl.addEventListener('change', perbarui);
        perbarui();
    })();
</script>

<?php require "../../includes/layout_end.php"; ?>
