<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/auth.php";

require_role($roleKey);

$user = $_SESSION['user'];

// Fungsi mengambil satu angka dari query database
function ambilAngka($conn, $sql) {
    $result = $conn->query($sql);

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int) ($row['total'] ?? 0);
}

// Data khusus dashboard admin
if ($roleKey === 'admin') {

    $totalPasien = ambilAngka(
        $conn,
        "SELECT COUNT(*) AS total FROM pasien"
    );

    $totalDokter = ambilAngka(
        $conn,
        "SELECT COUNT(*) AS total FROM dokter WHERE aktif = 1"
    );

    $pendaftaranHariIni = ambilAngka(
        $conn,
        "SELECT COUNT(*) AS total
            FROM pendaftaran
            WHERE tanggal_kunjungan = CURDATE()"
    );

    $pendapatanHariIni = ambilAngka(
        $conn,
        "SELECT COALESCE(SUM(total), 0) AS total
            FROM pembayaran
            WHERE status = 'lunas' AND DATE(tanggal_bayar) = CURDATE()"
    );

    $pembayaranBelumLunas = ambilAngka(
        $conn,
        "SELECT COUNT(*) AS total
            FROM pembayaran
            WHERE status = 'belum_bayar'"
    );

    $stokMenipis = ambilAngka(
        $conn,
        "SELECT COUNT(*) AS total
            FROM obat
            WHERE aktif = 1 AND stok <= stok_minimum"
    );

    $totalPengguna = ambilAngka(
        $conn,
        "SELECT COUNT(*) AS total
            FROM users
            WHERE aktif = 1"
    );

    // Lima pendaftaran terbaru
    $pendaftaranTerbaru = $conn->query("
        SELECT
            p.nomor_antrean,
            p.tanggal_kunjungan,
            p.created_at,
            p.status,
            ps.nama_lengkap AS nama_pasien,
            d.nama_lengkap AS nama_dokter
        FROM pendaftaran p
        JOIN pasien ps ON p.pasien_id = ps.id
        JOIN dokter d ON p.dokter_id = d.id
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
}

// Statistik & aksi cepat untuk role selain admin
$statDefs = [];
$quickLinks = [];
$uid = (int)$user['id'];

if ($roleKey === 'resepsionis') {
    $statDefs = [
        ['Pendaftaran Hari Ini', "SELECT COUNT(*) AS total FROM pendaftaran WHERE tanggal_kunjungan = CURDATE() AND status <> 'batal'", 'Tidak termasuk yang dibatalkan'],
        ['Masih Menunggu', "SELECT COUNT(*) AS total FROM pendaftaran WHERE tanggal_kunjungan = CURDATE() AND status = 'menunggu'", 'Belum dipanggil dokter'],
        ['Total Pasien', "SELECT COUNT(*) AS total FROM pasien", 'Terdaftar di sistem'],
    ];
    $quickLinks = [['+ Pendaftaran Kunjungan', 'pendaftaran/tambah.php', ''], ['Lihat Antrean', 'antrean/index.php', 'btn-secondary']];
} elseif ($roleKey === 'dokter') {
    $did = current_dokter_id($conn);
    $statDefs = [
        ['Antrean Hari Ini', "SELECT COUNT(*) AS total FROM pendaftaran WHERE dokter_id = $did AND tanggal_kunjungan = CURDATE() AND status <> 'batal'", 'Seluruh pasien hari ini'],
        ['Belum Diperiksa', "SELECT COUNT(*) AS total FROM pendaftaran WHERE dokter_id = $did AND tanggal_kunjungan = CURDATE() AND status IN ('menunggu','dipanggil','diperiksa')", 'Menunggu pemeriksaan'],
        ['Selesai Hari Ini', "SELECT COUNT(*) AS total FROM pendaftaran WHERE dokter_id = $did AND tanggal_kunjungan = CURDATE() AND status = 'selesai'", 'Pemeriksaan selesai'],
        ['Rekam Medis Draft', "SELECT COUNT(*) AS total FROM rekam_medis WHERE dokter_id = $did AND status = 'draft'", 'Perlu difinalisasi'],
    ];
    $quickLinks = [['Buka Antrean', 'antrean/index.php', '']];
} elseif ($roleKey === 'apoteker') {
    $statDefs = [
        ['Resep Menunggu', "SELECT COUNT(*) AS total FROM resep r JOIN rekam_medis rm ON rm.id = r.rekam_medis_id WHERE r.status IN ('dibuat','diproses') AND rm.status = 'final'", 'Belum diserahkan'],
        ['Diserahkan Hari Ini', "SELECT COUNT(*) AS total FROM resep WHERE status = 'diserahkan' AND DATE(dibuat_pada) = CURDATE()", 'Resep dibuat hari ini'],
        ['Stok Menipis', "SELECT COUNT(*) AS total FROM obat WHERE aktif = 1 AND stok <= stok_minimum", 'Di bawah stok minimum'],
        ['Obat Kedaluwarsa', "SELECT COUNT(*) AS total FROM obat WHERE aktif = 1 AND tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa < CURDATE()", 'Perlu ditarik'],
    ];
    $quickLinks = [['Resep Masuk', 'resep/index.php', ''], ['Data Obat', 'obat/index.php', 'btn-secondary']];
} elseif ($roleKey === 'kasir') {
    $statDefs = [
        ['Belum Dibayar', "SELECT COUNT(*) AS total FROM pembayaran WHERE status = 'belum_bayar'", 'Tagihan terbuka'],
        ['Transaksi Hari Ini', "SELECT COUNT(*) AS total FROM pembayaran WHERE status = 'lunas' AND DATE(tanggal_bayar) = CURDATE()", 'Pembayaran lunas'],
        ['Pendapatan Hari Ini', "SELECT COALESCE(SUM(total),0) AS total FROM pembayaran WHERE status = 'lunas' AND DATE(tanggal_bayar) = CURDATE()", 'Dalam rupiah', true],
    ];
    $quickLinks = [['Daftar Pembayaran', 'pembayaran/index.php', ''], ['Riwayat Transaksi', 'riwayat/index.php', 'btn-secondary']];
} elseif ($roleKey === 'pasien') {
    $ps = current_pasien($conn);
    $pid = (int)($ps['id'] ?? 0);
    $statDefs = [
        ['Total Kunjungan', "SELECT COUNT(*) AS total FROM pendaftaran WHERE pasien_id = $pid AND status <> 'batal'", 'Riwayat pendaftaran'],
        ['Kunjungan Selesai', "SELECT COUNT(*) AS total FROM pendaftaran WHERE pasien_id = $pid AND status = 'selesai'", 'Sudah diperiksa'],
        ['Tagihan Belum Dibayar', "SELECT COUNT(*) AS total FROM pembayaran pb JOIN pendaftaran p ON p.id = pb.pendaftaran_id WHERE p.pasien_id = $pid AND pb.status = 'belum_bayar'", 'Silakan ke kasir'],
    ];
    $quickLinks = [['Daftar Kunjungan', 'daftar/index.php', ''], ['Riwayat Pemeriksaan', 'pemeriksaan/index.php', 'btn-secondary']];
}

$stats = [];
foreach ($statDefs as $d) {
    $nilai = ambilAngka($conn, $d[1]);
    $stats[] = [$d[0], !empty($d[3]) ? rupiah($nilai) : $nilai, $d[2]];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($roleName) ?> - SIMAK</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="layout">

    <?php require __DIR__ . "/sidebar.php"; ?>

    <main class="main">

        <?php require __DIR__ . "/header.php"; ?>

        <section class="content">

            <div class="welcome">
                <h2>
                    Selamat Datang,
                    <?= htmlspecialchars($user['nama_lengkap']) ?>!
                </h2>

                <p>
                    Berikut ringkasan aktivitas Sistem Informasi
                    Manajemen Klinik.
                </p>
            </div>

            <?php if ($roleKey === 'admin'): ?>

                <div class="stats-grid">

                    <div class="stat-card">
                        <div class="stat-label">Total Pasien</div>
                        <div class="stat-value">
                            <?= number_format($totalPasien) ?>
                        </div>
                        <div class="stat-description">
                            Pasien terdaftar
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-label">Dokter Aktif</div>
                        <div class="stat-value">
                            <?= number_format($totalDokter) ?>
                        </div>
                        <div class="stat-description">
                            Dokter tersedia dalam sistem
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-label">Kunjungan Hari Ini</div>
                        <div class="stat-value">
                            <?= number_format($pendaftaranHariIni) ?>
                        </div>
                        <div class="stat-description">
                            Pendaftaran untuk hari ini
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-label">Pendapatan Hari Ini</div>
                        <div class="stat-value">
                            <?= rupiah($pendapatanHariIni) ?>
                        </div>
                        <div class="stat-description">
                            Pembayaran lunas hari ini
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-label">Belum Lunas</div>
                        <div class="stat-value">
                            <?= number_format($pembayaranBelumLunas) ?>
                        </div>
                        <div class="stat-description">
                            Transaksi menunggu pembayaran
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-label">Stok Obat Menipis</div>
                        <div class="stat-value">
                            <?= number_format($stokMenipis) ?>
                        </div>
                        <div class="stat-description">
                            Obat mencapai batas stok minimum
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-label">Pengguna Aktif</div>
                        <div class="stat-value">
                            <?= number_format($totalPengguna) ?>
                        </div>
                        <div class="stat-description">
                            Akun aktif dalam sistem
                        </div>
                    </div>

                </div>

                <div class="dashboard-card" style="margin-top:25px;">

                    <h3>Pendaftaran Terbaru</h3>

                    <div class="table-wrapper">

                        <table class="dashboard-table">

                            <thead>
                                <tr>
                                    <th>Antrean</th>
                                    <th>Nama Pasien</th>
                                    <th>Dokter</th>
                                    <th>Waktu Daftar</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if ($pendaftaranTerbaru && $pendaftaranTerbaru->num_rows > 0): ?>

                                <?php while ($row = $pendaftaranTerbaru->fetch_assoc()): ?>

                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($row['nomor_antrean']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['nama_pasien']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['nama_dokter']) ?>
                                        </td>

                                        <td>
                                            <?= date('d-m-Y H:i', strtotime($row['created_at'])) ?>
                                        </td>

                                        <td>
                                            <span class="status">
                                                <?= htmlspecialchars(ucfirst($row['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="5">
                                        Belum ada data pendaftaran.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            <?php else: ?>

                <div class="stats-grid">
                    <?php foreach ($stats as $st): ?>
                        <div class="stat-card">
                            <div class="stat-label"><?= htmlspecialchars($st[0]) ?></div>
                            <div class="stat-value"><?= htmlspecialchars((string)$st[1]) ?></div>
                            <div class="stat-description"><?= htmlspecialchars($st[2]) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($roleKey === 'pasien' && !current_pasien($conn)): ?>
                    <div class="alert alert-error">Data pasien untuk akun ini tidak ditemukan. Hubungi resepsionis.</div>
                <?php endif; ?>

                <div class="dashboard-card">
                    <h3>Aksi Cepat</h3>
                    <p style="margin:12px 0;display:flex;gap:10px;flex-wrap:wrap;">
                        <?php foreach ($quickLinks as $ql): ?>
                            <a class="btn <?= htmlspecialchars($ql[2]) ?>" href="<?= htmlspecialchars($ql[1]) ?>"><?= htmlspecialchars($ql[0]) ?></a>
                        <?php endforeach; ?>
                    </p>
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

<script src="../assets/js/app.js"></script>

</body>
</html>