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
                        <div class="stat-label">Pendaftaran Hari Ini</div>
                        <div class="stat-value">
                            <?= number_format($pendaftaranHariIni) ?>
                        </div>
                        <div class="stat-description">
                            Kunjungan hari ini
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
                                    <th>Tanggal</th>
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
                                            <?= date('d-m-Y', strtotime($row['tanggal_kunjungan'])) ?>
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

                <div class="dashboard-card">
                    <h3>Dashboard <?= htmlspecialchars($roleName) ?></h3>
                    <p>
                        Selamat bekerja. Fitur operasional untuk role
                        ini akan kita bangun pada tahap berikutnya.
                    </p>
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

<script src="../assets/js/app.js"></script>

</body>
</html>