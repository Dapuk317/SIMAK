<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('resepsionis');

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$tglObj  = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$tglObj || $tglObj->format('Y-m-d') !== $tanggal) {
    $tanggal = date('Y-m-d');
}

$dokterFilter = filter_input(INPUT_GET, 'dokter_id', FILTER_VALIDATE_INT) ?: 0;

$sql = "
    SELECT p.id, p.nomor_antrean, p.status, p.keluhan_awal,
           ps.nama_lengkap AS nama_pasien, ps.nomor_rm,
           d.nama_lengkap AS nama_dokter
    FROM pendaftaran p
    JOIN pasien ps ON ps.id = p.pasien_id
    JOIN dokter d  ON d.id = p.dokter_id
    WHERE p.tanggal_kunjungan = ?
";
$types  = "s";
$params = [$tanggal];

if ($dokterFilter) {
    $sql     .= " AND p.dokter_id = ?";
    $types   .= "i";
    $params[] = $dokterFilter;
}

$sql .= " ORDER BY d.nama_lengkap ASC, p.nomor_antrean ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$antrean = $stmt->get_result();

$daftarDokter = $conn->query("SELECT id, nama_lengkap FROM dokter WHERE aktif = 1 ORDER BY nama_lengkap");
$flash = flash_get();

$labelStatus = [
    'menunggu'  => 'Menunggu',
    'dipanggil' => 'Dipanggil',
    'diperiksa' => 'Diperiksa',
    'selesai'   => 'Selesai',
    'batal'     => 'Batal',
];

$pageTitle    = 'Antrean Pasien';
$pageSubtitle = 'Daftar antrean kunjungan per tanggal';
require "../../includes/layout_start.php";
?>

<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div class="dashboard-card">

    <form method="GET" class="filter-bar">
        <div class="field">
            <label for="tanggal">Tanggal</label>
            <input type="date" name="tanggal" id="tanggal" value="<?= e($tanggal) ?>">
        </div>

        <div class="field">
            <label for="dokter_id">Dokter</label>
            <select name="dokter_id" id="dokter_id">
                <option value="0">Semua dokter</option>
                <?php while ($d = $daftarDokter->fetch_assoc()): ?>
                    <option value="<?= (int)$d['id'] ?>"
                        <?= $dokterFilter === (int)$d['id'] ? 'selected' : '' ?>>
                        <?= e($d['nama_lengkap']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-secondary">Tampilkan</button>
        <a href="../pendaftaran/tambah.php" class="btn">+ Pendaftaran Baru</a>
    </form>

    <div class="table-wrapper">
        <table class="dashboard-table">
            <thead>
                <tr>
                    <th>Antrean</th>
                    <th>Pasien</th>
                    <th>Dokter</th>
                    <th>Keluhan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($antrean->num_rows > 0): ?>
                <?php while ($row = $antrean->fetch_assoc()): ?>
                    <tr>
                        <td><strong>#<?= (int)$row['nomor_antrean'] ?></strong></td>
                        <td>
                            <?= e($row['nama_pasien']) ?><br>
                            <small><?= e($row['nomor_rm']) ?></small>
                        </td>
                        <td><?= e($row['nama_dokter']) ?></td>
                        <td><?= e($row['keluhan_awal'] ?: '-') ?></td>
                        <td>
                            <span class="status status-<?= e($row['status']) ?>">
                                <?= e($labelStatus[$row['status']] ?? $row['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($row['status'] === 'menunggu'): ?>
                                <form action="batal.php" method="POST" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Batalkan pendaftaran ini?')">
                                        Batalkan
                                    </button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6">Belum ada antrean pada tanggal ini.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require "../../includes/layout_end.php"; ?>
