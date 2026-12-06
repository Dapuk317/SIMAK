<?php
$menus = [
    'admin' => [
        ['Dashboard', 'index.php'],
        ['Data Pengguna', '#'],
        ['Data Pasien', '#'],
        ['Data Dokter', '#'],
        ['Jadwal Dokter', '#'],
        ['Data Obat', '#'],
        ['Data Layanan', '#'],
        ['Laporan', '#']
    ],
    'resepsionis' => [
        ['Dashboard', 'index.php'],
        ['Data Pasien', 'pasien/index.php'],
        ['Pendaftaran', '#'],
        ['Antrean Pasien', '#'],
        ['Jadwal Dokter', '#']
    ],
    'dokter' => [
        ['Dashboard', 'index.php'],
        ['Antrean Pasien', '#'],
        ['Rekam Medis', '#'],
        ['Diagnosis ICD-10', '#'],
        ['Resep Obat', '#']
    ],
    'apoteker' => [
        ['Dashboard', 'index.php'],
        ['Data Obat', '#'],
        ['Resep Masuk', '#'],
        ['Penyerahan Obat', '#']
    ],
    'kasir' => [
        ['Dashboard', 'index.php'],
        ['Daftar Pembayaran', '#'],
        ['Riwayat Transaksi', '#']
    ],
    'pasien' => [
        ['Dashboard', 'index.php'],
        ['Profil Saya', '#'],
        ['Riwayat Pendaftaran', '#'],
        ['Riwayat Pemeriksaan', '#'],
        ['Riwayat Pembayaran', '#']
    ]
];

$currentRole = $_SESSION['user']['role'];
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <div class="brand-icon">S</div>
        <div>
            <h2>SIMAK</h2>
            <small>Manajemen Klinik</small>
        </div>
    </div>

    <div class="menu-label">MENU UTAMA</div>

    <nav>
        <?php foreach ($menus[$currentRole] as $menu): ?>
            <?php
                $basePath = '../';
                if (strpos($_SERVER['PHP_SELF'], '/pasien/') !== false &&
                    strpos($_SERVER['PHP_SELF'], '/resepsionis/') !== false) {
                    $basePath = '../../';
                    }
            ?>

            <a href="<?= $menu[1] === '#' ? '#' : $basePath . $menu[1] ?>"
                class="menu-item <?= $active ? 'active' : '' ?>">
                <span><?= htmlspecialchars($menu[0]) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <a href="../logout.php" class="menu-item logout">
            Keluar dari Sistem
        </a>
    </div>
</aside>