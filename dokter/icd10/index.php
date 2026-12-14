<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('dokter');

$cari = trim($_GET['q'] ?? '');
$bab  = preg_match('/^\d{2}$/', $_GET['bab'] ?? '') ? $_GET['bab'] : '';

$bab_list = $conn->query("SELECT nomor_bab, nama_bab FROM icd10_chapters ORDER BY nomor_bab");

$hasil = null;
if (strlen($cari) >= 2 || $bab !== '') {
    $sql = "SELECT kode, deskripsi, nomor_bab FROM icd10_codes WHERE terminal='T'";
    $types = ''; $params = [];
    if ($bab !== '') { $sql .= " AND nomor_bab = ?"; $types .= 's'; $params[] = $bab; }
    if ($cari !== '') {
        $sql .= " AND (kode LIKE ? OR kode_tanpa_titik LIKE ? OR deskripsi LIKE ?)";
        $types .= 'sss'; $params[] = $cari . '%'; $params[] = $cari . '%'; $params[] = '%' . $cari . '%';
    }
    $sql .= " ORDER BY kode LIMIT 100";
    $stmt = $conn->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $hasil = $stmt->get_result();
}

$pageTitle = 'Diagnosis ICD-10';
$pageSubtitle = 'Telusuri kode diagnosis (maks. 100 hasil)';
require "../../includes/layout_start.php";
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Kode / nama penyakit</label><input name="q" value="<?= e($cari) ?>"></div>
        <div class="field"><label>Bab</label>
            <select name="bab"><option value="">Semua bab</option>
            <?php while ($b = $bab_list->fetch_assoc()): ?>
                <option value="<?= e($b['nomor_bab']) ?>" <?= $bab === $b['nomor_bab'] ? 'selected' : '' ?>>
                    <?= e($b['nomor_bab']) ?> - <?= e(potong($b['nama_bab'], 50)) ?></option>
            <?php endwhile; ?></select></div>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <p class="hint">Kode diagnosis ditambahkan ke pasien melalui halaman Pemeriksaan.</p>
    <div class="table-wrapper"><table class="dashboard-table">
        <thead><tr><th>Kode</th><th>Deskripsi</th><th>Bab</th></tr></thead><tbody>
        <?php if ($hasil === null): ?><tr><td colspan="3">Ketik minimal 2 huruf atau pilih bab.</td></tr>
        <?php elseif ($hasil->num_rows): while ($r = $hasil->fetch_assoc()): ?>
            <tr><td><strong><?= e($r['kode']) ?></strong></td><td><?= e($r['deskripsi']) ?></td><td><?= e($r['nomor_bab']) ?></td></tr>
        <?php endwhile; else: ?><tr><td colspan="3">Tidak ada hasil.</td></tr><?php endif; ?>
        </tbody></table></div>
</div>
<?php require "../../includes/layout_end.php"; ?>
