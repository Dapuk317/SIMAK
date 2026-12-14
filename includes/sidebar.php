<?php
// Path menu relatif terhadap folder role, mis. 'pasien/index.php' => /resepsionis/pasien/index.php
$menus = [
    'admin' => [
        ['Dashboard', 'index.php'],
        ['Data Pengguna', 'pengguna/index.php'],
        ['Data Pasien', 'pasien/index.php'],
        ['Data Dokter', 'dokter/index.php'],
        ['Jadwal Dokter', 'jadwal/index.php'],
        ['Data Obat', 'obat/index.php'],
        ['Data Layanan', 'layanan/index.php'],
        ['Laporan', 'laporan/index.php'],
        ['Log Aktivitas', 'log/index.php']
    ],
    'resepsionis' => [
        ['Dashboard', 'index.php'],
        ['Data Pasien', 'pasien/index.php'],
        ['Pendaftaran', 'pendaftaran/tambah.php'],
        ['Antrean Pasien', 'antrean/index.php'],
        ['Jadwal Dokter', 'jadwal/index.php']
    ],
    'dokter' => [
        ['Dashboard', 'index.php'],
        ['Antrean Pasien', 'antrean/index.php'],
        ['Rekam Medis', 'rekam_medis/index.php'],
        ['Diagnosis ICD-10', 'icd10/index.php'],
        ['Resep Obat', 'resep/index.php'],
        ['Surat Sakit', 'surat_sakit/index.php']
    ],
    'apoteker' => [
        ['Dashboard', 'index.php'],
        ['Data Obat', 'obat/index.php'],
        ['Resep Masuk', 'resep/index.php'],
        ['Penyerahan Obat', 'penyerahan/index.php']
    ],
    'kasir' => [
        ['Dashboard', 'index.php'],
        ['Daftar Pembayaran', 'pembayaran/index.php'],
        ['Riwayat Transaksi', 'riwayat/index.php']
    ],
    'pasien' => [
        ['Dashboard', 'index.php'],
        ['Profil Saya', 'profil/index.php'],
        ['Daftar Kunjungan', 'daftar/index.php'],
        ['Riwayat Pendaftaran', 'pendaftaran/index.php'],
        ['Riwayat Pemeriksaan', 'pemeriksaan/index.php'],
        ['Riwayat Pembayaran', 'pembayaran/index.php']
    ]
];

$currentRole = $_SESSION['user']['role'];
$currentPath = str_replace('\\', '/', parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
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
        <?php foreach ($menus[$currentRole] ?? [] as $menu): ?>
            <?php
                $isPlaceholder = ($menu[1] === '#');
                $href   = $isPlaceholder ? '#' : BASE_URL . '/' . $currentRole . '/' . $menu[1];
                $folder = dirname($href);
                $active = !$isPlaceholder && (
                    rtrim($currentPath, '/') === $href ||
                    ($folder !== BASE_URL . '/' . $currentRole && strpos($currentPath, $folder . '/') === 0)
                );
            ?>
            <a href="<?= e($href) ?>"
               class="menu-item <?= $active ? 'active' : '' ?>">
                <span><?= e($menu[0]) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <a href="<?= e(BASE_URL) ?>/logout.php" class="menu-item logout">
            Keluar dari Sistem
        </a>
    </div>
</aside>
