<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$dari   = tanggal_valid($_GET['dari'] ?? '', date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? '', date('Y-m-d'));
if ($dari > $sampai) { [$dari, $sampai] = [$sampai, $dari]; }

function ambil(mysqli $c, string $sql, string $types, array $p): array {
    $s = $c->prepare($sql);
    if ($types !== '') $s->bind_param($types, ...$p);
    $s->execute();
    return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Pendapatan harian (juga dipakai untuk CSV)
$harian = ambil($conn, "
    SELECT DATE(tanggal_bayar) AS tgl, COUNT(*) AS jml, SUM(total) AS total
    FROM pembayaran WHERE status='lunas' AND DATE(tanggal_bayar) BETWEEN ? AND ?
    GROUP BY DATE(tanggal_bayar) ORDER BY tgl", "ss", [$dari, $sampai]);

if (($_GET['export'] ?? '') === 'pendapatan') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pendapatan_' . $dari . '_' . $sampai . '.csv"');
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Tanggal', 'Jumlah Transaksi', 'Total Pendapatan']);
    foreach ($harian as $h) fputcsv($o, [$h['tgl'], $h['jml'], $h['total']]);
    exit;
}

$ring = ambil($conn, "
    SELECT (SELECT COUNT(*) FROM pendaftaran WHERE tanggal_kunjungan BETWEEN ? AND ? AND status <> 'batal') AS kunjungan,
           (SELECT COUNT(*) FROM pendaftaran WHERE tanggal_kunjungan BETWEEN ? AND ? AND status = 'selesai') AS selesai,
           (SELECT COUNT(*) FROM pendaftaran WHERE tanggal_kunjungan BETWEEN ? AND ? AND status = 'batal') AS batal,
           (SELECT COUNT(DISTINCT pasien_id) FROM pendaftaran WHERE tanggal_kunjungan BETWEEN ? AND ? AND status <> 'batal') AS pasien_unik,
           (SELECT COALESCE(SUM(total),0) FROM pembayaran WHERE status='lunas' AND DATE(tanggal_bayar) BETWEEN ? AND ?) AS pendapatan,
           (SELECT COUNT(*) FROM pembayaran WHERE status='belum_bayar') AS tagihan_terbuka",
    "ssssssssss", [$dari, $sampai, $dari, $sampai, $dari, $sampai, $dari, $sampai, $dari, $sampai])[0];

$perDokter = ambil($conn, "
    SELECT d.nama_lengkap, COUNT(*) AS jml, SUM(p.status='selesai') AS selesai
    FROM pendaftaran p JOIN dokter d ON d.id = p.dokter_id
    WHERE p.tanggal_kunjungan BETWEEN ? AND ? AND p.status <> 'batal'
    GROUP BY d.id ORDER BY jml DESC", "ss", [$dari, $sampai]);

$perMetode = ambil($conn, "
    SELECT COALESCE(metode,'-') AS metode, COUNT(*) AS jml, SUM(total) AS total
    FROM pembayaran WHERE status='lunas' AND DATE(tanggal_bayar) BETWEEN ? AND ?
    GROUP BY metode ORDER BY total DESC", "ss", [$dari, $sampai]);

$topDx = ambil($conn, "
    SELECT c.kode, c.deskripsi, COUNT(*) AS jml
    FROM detail_diagnosis dd
    JOIN icd10_codes c ON c.id = dd.icd10_code_id
    JOIN rekam_medis rm ON rm.id = dd.rekam_medis_id AND rm.status='final'
    JOIN pendaftaran p ON p.id = rm.pendaftaran_id
    WHERE p.tanggal_kunjungan BETWEEN ? AND ? AND dd.diagnosis_utama = 1
    GROUP BY c.id ORDER BY jml DESC, c.kode LIMIT 10", "ss", [$dari, $sampai]);

$topObat = ambil($conn, "
    SELECT o.nama_obat, o.satuan, SUM(dr.jumlah) AS qty
    FROM detail_resep dr JOIN resep r ON r.id = dr.resep_id AND r.status='diserahkan'
    JOIN obat o ON o.id = dr.obat_id
    WHERE DATE(r.dibuat_pada) BETWEEN ? AND ?
    GROUP BY o.id ORDER BY qty DESC LIMIT 10", "ss", [$dari, $sampai]);

$menipis = ambil($conn, "SELECT nama_obat, satuan, stok, stok_minimum FROM obat WHERE aktif=1 AND stok <= stok_minimum ORDER BY stok ASC LIMIT 15", "", []);
$log = ambil($conn, "SELECT l.created_at AS waktu, u.username, l.aktivitas, l.keterangan FROM log_aktivitas l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 25", "", []);
$fmt = fn($x) => rtrim(rtrim(number_format((float)$x, 2, ',', '.'), '0'), ',');

$pageTitle = 'Laporan';
$pageSubtitle = 'Ringkasan operasional ' . tgl_id($dari) . ' s.d. ' . tgl_id($sampai);
require "../../includes/layout_start.php";
?>
<div class="dashboard-card">
    <form method="GET" class="filter-bar">
        <div class="field"><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div class="field"><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <button class="btn btn-secondary">Tampilkan</button>
        <a class="btn" href="?dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>&export=pendapatan">Unduh CSV Pendapatan</a>
        <button type="button" class="btn btn-secondary" onclick="window.print()">Cetak</button>
    </form>
</div>

<div class="stats-grid" style="margin-top:18px;">
    <div class="stat-card"><div class="stat-label">Kunjungan</div><div class="stat-value"><?= (int)$ring['kunjungan'] ?></div><div class="stat-description"><?= (int)$ring['selesai'] ?> selesai, <?= (int)$ring['batal'] ?> batal</div></div>
    <div class="stat-card"><div class="stat-label">Pasien Unik</div><div class="stat-value"><?= (int)$ring['pasien_unik'] ?></div><div class="stat-description">Pada periode ini</div></div>
    <div class="stat-card"><div class="stat-label">Pendapatan</div><div class="stat-value" style="font-size:22px;"><?= e(rupiah($ring['pendapatan'])) ?></div><div class="stat-description">Tagihan lunas</div></div>
    <div class="stat-card"><div class="stat-label">Tagihan Terbuka</div><div class="stat-value"><?= (int)$ring['tagihan_terbuka'] ?></div><div class="stat-description">Belum dibayar (saat ini)</div></div>
</div>

<div class="dashboard-card" style="margin-top:18px;"><h3>Pendapatan per Hari</h3>
<div class="table-wrapper"><table class="dashboard-table"><thead><tr><th>Tanggal</th><th>Transaksi</th><th>Total</th></tr></thead><tbody>
<?php if ($harian): foreach ($harian as $h): ?><tr><td><?= e(tgl_id($h['tgl'])) ?></td><td><?= (int)$h['jml'] ?></td><td><?= e(rupiah($h['total'])) ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="3">Tidak ada pendapatan pada periode ini.</td></tr><?php endif; ?></tbody></table></div></div>

<div class="dashboard-card" style="margin-top:18px;"><h3>Pendapatan per Metode</h3>
<div class="table-wrapper"><table class="dashboard-table"><thead><tr><th>Metode</th><th>Transaksi</th><th>Total</th></tr></thead><tbody>
<?php if ($perMetode): foreach ($perMetode as $m): ?><tr><td><?= e(ucfirst($m['metode'])) ?></td><td><?= (int)$m['jml'] ?></td><td><?= e(rupiah($m['total'])) ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="3">-</td></tr><?php endif; ?></tbody></table></div></div>

<div class="dashboard-card" style="margin-top:18px;"><h3>Kunjungan per Dokter</h3>
<div class="table-wrapper"><table class="dashboard-table"><thead><tr><th>Dokter</th><th>Kunjungan</th><th>Selesai</th></tr></thead><tbody>
<?php if ($perDokter): foreach ($perDokter as $d): ?><tr><td><?= e($d['nama_lengkap']) ?></td><td><?= (int)$d['jml'] ?></td><td><?= (int)$d['selesai'] ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="3">-</td></tr><?php endif; ?></tbody></table></div></div>

<div class="dashboard-card" style="margin-top:18px;"><h3>10 Diagnosis Utama Terbanyak</h3>
<div class="table-wrapper"><table class="dashboard-table"><thead><tr><th>Kode</th><th>Diagnosis</th><th>Kasus</th></tr></thead><tbody>
<?php if ($topDx): foreach ($topDx as $d): ?><tr><td><?= e($d['kode']) ?></td><td><?= e($d['deskripsi']) ?></td><td><?= (int)$d['jml'] ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="3">-</td></tr><?php endif; ?></tbody></table></div></div>

<div class="dashboard-card" style="margin-top:18px;"><h3>10 Obat Paling Banyak Diserahkan</h3>
<div class="table-wrapper"><table class="dashboard-table"><thead><tr><th>Obat</th><th>Jumlah</th></tr></thead><tbody>
<?php if ($topObat): foreach ($topObat as $o): ?><tr><td><?= e($o['nama_obat']) ?></td><td><?= e($fmt($o['qty'])) ?> <?= e($o['satuan']) ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="2">-</td></tr><?php endif; ?></tbody></table></div></div>

<div class="dashboard-card" style="margin-top:18px;"><h3>Stok Menipis (saat ini)</h3>
<div class="table-wrapper"><table class="dashboard-table"><thead><tr><th>Obat</th><th>Stok</th><th>Minimum</th></tr></thead><tbody>
<?php if ($menipis): foreach ($menipis as $o): ?><tr><td><?= e($o['nama_obat']) ?></td><td><?= e($fmt($o['stok'])) ?> <?= e($o['satuan']) ?></td><td><?= e($fmt($o['stok_minimum'])) ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="3">Tidak ada obat yang menipis.</td></tr><?php endif; ?></tbody></table></div></div>

<div class="dashboard-card" style="margin-top:18px;"><h3>Log Aktivitas Terbaru <a class="btn btn-sm btn-secondary no-print" style="margin-left:10px;" href="../log/index.php">Lihat semua</a></h3>
<div class="table-wrapper"><table class="dashboard-table"><thead><tr><th>Waktu</th><th>User</th><th>Aktivitas</th><th>Keterangan</th></tr></thead><tbody>
<?php if ($log): foreach ($log as $g): ?><tr><td><?= e(tgl_id($g['waktu'], true)) ?></td><td><?= e($g['username'] ?: '-') ?></td><td><?= e($g['aktivitas']) ?></td><td><?= e($g['keterangan'] ?: '-') ?></td></tr>
<?php endforeach; else: ?><tr><td colspan="4">Belum ada aktivitas.</td></tr><?php endif; ?></tbody></table></div></div>
<style>@media print { .sidebar, .topbar, .filter-bar { display:none !important; } .main { margin:0 !important; } }</style>
<?php require "../../includes/layout_end.php"; ?>
